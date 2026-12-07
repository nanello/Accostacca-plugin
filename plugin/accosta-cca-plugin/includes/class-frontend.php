<?php
if (!defined('ABSPATH')) exit;

class GP_Frontend {
    public static function generate_booking_code() {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $suffix = '';
        for ($i = 0; $i < 10; $i++) {
            $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return 'GP-' . wp_date('Y') . '-' . $suffix;
    }

    public function __construct() {
        add_action('wp_ajax_gp_save_booking', [$this, 'handle_save_booking']);
        add_action('wp_ajax_nopriv_gp_save_booking', [$this, 'handle_save_booking']);
        add_action('wp_ajax_gp_verify_booking', [$this, 'handle_verify_booking']);
        add_action('wp_ajax_nopriv_gp_verify_booking', [$this, 'handle_verify_booking']);
        add_action('template_redirect', [$this, 'handle_gp_prenotazione_page'], 0);
    }

    public function handle_gp_prenotazione_page() {
        $uri = wp_parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $base = rtrim(wp_parse_url(home_url('/'), PHP_URL_PATH) ?: '', '/');
        if (rtrim($uri, '/') !== $base . '/prenotazione') return;
        global $wp_query;
        $wp_query->is_404 = false;
        status_header(200);
        nocache_headers();
        header('X-Robots-Tag: noindex, nofollow, noarchive');
        header('Referrer-Policy: no-referrer');
        get_header();
        echo do_shortcode('[verifica_prenotazione]');
        get_footer();
        exit;
    }

    public function handle_save_booking() {
        try {
            $nonce = GP_Validation::text($_POST, '_gp_nonce', 64, true);
            if (!wp_verify_nonce($nonce, 'gp_booking_nonce')) wp_send_json_error('Errore di sicurezza. Ricarica la pagina.', 403);
            $key = GP_Validation::text($_POST, 'request_key', 64, true);
            if (!preg_match('/^[a-zA-Z0-9-]{20,64}$/D', $key)) throw new InvalidArgumentException('Identificativo richiesta non valido.');
            $existing = GP_DB::find_request($key);
            $public_input = GP_Vehicle_Catalog::booking_input($_POST);
            $tariff = $public_input['_catalog_tariff'];
            $data = GP_Validation::booking($public_input, (bool)$existing, true, false, $tariff['day']);
            if ($data['parking_type'] === 'daily') {
                $data['catalog_tariff_key'] = $tariff['key'];
                $data['catalog_nightly_rate'] = number_format($tariff['day'], 2, '.', '');
            }
            $hash = hash('sha256', wp_json_encode($data));
            if ($existing && !hash_equals((string)$existing['request_hash'], $hash)) {
                wp_send_json_error('Il tentativo precedente contiene dati diversi. Avvia una nuova prenotazione.', 409);
            }
            if (!$existing) {
                if (!GP_Validation::rate_limit('booking', 3, 60)) wp_send_json_error('Troppo veloce. Attendi un minuto.', 429);
                $data['code'] = self::generate_booking_code();
                $data['request_key'] = $key;
                $data['request_hash'] = $hash;
                $id = GP_DB::save_booking($data);
                if (!$id) {
                    // A concurrent retry may have inserted the same unique request key.
                    $existing = GP_DB::find_request($key);
                    if (!$existing || !hash_equals((string)$existing['request_hash'], $hash)) wp_send_json_error('Impossibile salvare la prenotazione. Riprova.', 500);
                }
            }
            $booking = $existing ?: $data;
            // Enqueue is fast and deduplicated. The booking survives any notification failure.
            GP_Email::booking_confirmed(['code'=>$booking['code']]);
            wp_send_json_success(['code'=>$booking['code'], 'price'=>(float)$booking['price'], 'price_details'=>$booking['price_details'], 'hours_warning'=>GP_Hours::evaluate($booking)]);
        } catch (InvalidArgumentException $e) {
            wp_send_json_error($e->getMessage(), 400);
        }
    }

    public function handle_verify_booking() {
        nocache_headers();
        if (!GP_Validation::rate_limit('verify', 10, 60)) wp_send_json_error('Troppe richieste. Attendi un minuto.', 429);
        $admin = current_user_can('manage_options');
        if ($admin && !wp_verify_nonce(GP_Validation::text($_POST, '_gp_nonce', 64), 'gp_admin_nonce')) wp_send_json_error('Errore di sicurezza.', 403);
        try { $code = GP_Validation::text($_POST, 'gp_code', 50, true); }
        catch (InvalidArgumentException $e) { wp_send_json_error('Codice non valido.', 400); }
        if (!preg_match('/^GP-[0-9]{4}-[A-Z0-9]{10,32}$/D', $code)) wp_send_json_error('Prenotazione non trovata.', 404);
        global $wpdb;
        $fields = 'code,name,plate,model,vehicle_type,parking_type,date_in,time_in,date_out,time_out,price,price_details,status,language';
        if ($admin) $fields .= ',id,email,phone,note';
        $booking = $wpdb->get_row($wpdb->prepare("SELECT $fields FROM {$wpdb->prefix}prenotazioni_parcheggio WHERE code = %s", $code), ARRAY_A);
        if (!$booking) wp_send_json_error('Prenotazione non trovata.', 404);
        $booking['hours_warning'] = GP_Hours::evaluate($booking);
        wp_send_json_success($booking);
    }
}
