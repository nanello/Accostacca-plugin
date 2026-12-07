<?php
if (!defined('ABSPATH')) exit;

/** Administrator-only entry, sharing the authenticated reception validation/outbox. */
class GP_Manual_Bookings {
    public function __construct() {
        add_action('admin_menu', [$this, 'menu']);
        add_action('wp_ajax_gp_manual_quote', [$this, 'quote']);
    }

    public function menu() {
        add_submenu_page('gp-prenotazioni', 'Nuova prenotazione', 'Nuova prenotazione', 'manage_options', 'gp-nuova-prenotazione', [$this, 'render']);
        add_submenu_page('gp-prenotazioni', 'Impostazioni prenotazioni', 'Impostazioni prenotazioni', 'manage_options', 'gp-impostazioni-prenotazioni', [$this, 'settings']);
    }

    public function quote() {
        if (!current_user_can('manage_options')) wp_send_json_error('Accesso negato.', 403);
        check_ajax_referer('gp_manual_booking', 'nonce');
        try {
            [$input,$tariff] = self::manual_input($_POST);
            wp_send_json_success(GP_Reception::quote($input, $tariff));
        }
        catch (InvalidArgumentException $e) { wp_send_json_error($e->getMessage(), 400); }
    }

    /** Staff choose a tariff explicitly; brand/model never select it here. */
    public static function manual_input($input) {
        $key = GP_Validation::text($input,'manual_tariff_key',32);
        if ($key === '') return [$input,null]; // Older authenticated admin forms remain compatible.
        if ($key === 'personalizzato') { $input['vehicle_type']='personalizzato'; return [$input,null]; }
        $rates = GP_Vehicle_Catalog::tariffs();
        if (!isset($rates[$key])) throw new InvalidArgumentException('Tariffa non valida.');
        $input['vehicle_type'] = $rates[$key]['vehicle_type'];
        return [$input,array_merge($rates[$key],['key'=>$key])];
    }

    public function settings() {
        if (!current_user_can('manage_options')) return;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            check_admin_referer('gp_booking_settings');
            $url = esc_url_raw(wp_unslash($_POST['review_url'] ?? ''), ['https']);
            if (!empty($_POST['review_url']) && !$url) {
                echo '<div class="notice notice-error"><p>Inserisci un link HTTPS valido.</p></div>';
            } else {
                update_option('gp_review_url', $url, false);
                echo '<div class="notice notice-success"><p>Impostazioni salvate.</p></div>';
            }
        }
        echo '<div class="wrap"><h1>Impostazioni prenotazioni</h1><form method="post">';
        wp_nonce_field('gp_booking_settings');
        echo '<p><label for="gp-review-url">Link per lasciare una recensione Google</label></p><input id="gp-review-url" type="url" name="review_url" class="large-text" value="'.esc_attr(get_option('gp_review_url', GP_Email::REVIEW_URL)).'">';
        echo '<p>Dal profilo Google dell’attività copia il link di “Chiedi recensioni”. Se vuoto, la mail di chiusura conserva il buono da 5 € ma non mostra la richiesta di recensione. La richiesta parte una sola volta quando la prenotazione passa a Pagato, se il cliente ha un’email.</p>';
        submit_button('Salva impostazioni');
        echo '</form></div>';
    }

    public function render() {
        if (!current_user_can('manage_options')) return;
        $values = $_SERVER['REQUEST_METHOD'] === 'POST' ? wp_unslash($_POST) : [];
        $saved = false;
        echo '<div class="wrap"><h1>Nuova prenotazione</h1>';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            check_admin_referer('gp_manual_booking');
            try {
                // Pass the original request: validation performs unslashing exactly once.
                [$input,$tariff] = self::manual_input($_POST);
                $booking = GP_Reception::create($input, $tariff);
                $saved = true;
                echo '<div class="notice notice-success"><p>Prenotazione salvata: <strong>'.esc_html($booking['code']).'</strong> — € '.esc_html(number_format((float)$booking['price'], 2, ',', '.')).'.</p>';
                $status = $booking['_email_status'];
                echo '<p>'.esc_html($status === 'not_requested' ? 'Email non richiesta.' : ($status === 'sent' ? 'Conferma inviata al cliente.' : 'Prenotazione conservata. Stato conferma email: '.$status.'. Controlla Richieste e notifiche.')).'</p>';
                echo '<p><a href="'.esc_url(home_url('/prenotazione/?code='.rawurlencode($booking['code']))).'">Apri il codice della prenotazione</a> · <a href="'.esc_url(admin_url('admin.php?page=gp-nuova-prenotazione')).'">Inserisci un’altra prenotazione</a></p></div>';
            } catch (InvalidArgumentException $e) {
                echo '<div class="notice notice-error"><p>'.esc_html($e->getMessage()).'</p></div>';
            } catch (Throwable $e) {
                echo '<div class="notice notice-error"><p>Salvataggio non completato. Riprova senza cambiare i dati: una richiesta ripetuta non crea duplicati.</p></div>';
            }
        }
        if ($saved) { echo '</div>'; return; }
        $defaults = ['request_key'=>wp_generate_uuid4(), 'vehicle_type'=>'piccola', 'manual_tariff_key'=>'auto_a', 'date_in'=>wp_date('Y-m-d'), 'date_out'=>wp_date('Y-m-d', strtotime('+1 day')), 'time_in'=>'10:00', 'time_out'=>'10:00', 'lang'=>'it'];
        $values = array_merge($defaults, $values);
        echo '<p>Email facoltativa: se presente, la conferma viene inviata solo al cliente. Il totale delle categorie standard viene calcolato automaticamente.</p>';
        echo '<form method="post" id="gp-manual-booking" style="max-width:900px">';
        wp_nonce_field('gp_manual_booking');
        echo '<input type="hidden" name="request_key" value="'.esc_attr($values['request_key']).'"><input type="hidden" name="parking_type" value="daily">';
        echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:20px">';
        $fields = ['name'=>['Nome cliente','text',true], 'phone'=>['Cellulare','tel',true], 'email'=>['Email (facoltativa)','email',false], 'plate'=>['Targa','text',true], 'model'=>['Modello','text',false], 'date_in'=>['Data arrivo','date',true], 'time_in'=>['Ora arrivo','time',true], 'date_out'=>['Data partenza','date',true], 'time_out'=>['Ora partenza','time',true]];
        foreach ($fields as $key=>$field) {
            echo '<label>'.esc_html($field[0]).'<input style="display:block;width:100%;font-size:18px;min-height:44px" type="'.esc_attr($field[1]).'" name="'.esc_attr($key).'" value="'.esc_attr($values[$key] ?? '').'"'.($field[2] ? ' required' : '').'></label>';
        }
        echo '<input type="hidden" name="vehicle_type" value="'.esc_attr($values['vehicle_type']).'"><label>Tariffa scelta dal personale<select name="manual_tariff_key" style="display:block;width:100%;min-height:44px;font-size:18px">';
        foreach (GP_Vehicle_Catalog::tariffs() as $key=>$rate) echo '<option value="'.esc_attr($key).'"'.selected($values['manual_tariff_key'],$key,false).'>'.esc_html($rate['label'].' — € '.number_format($rate['day'],2,',','.').'/notte').'</option>';
        echo '<option value="personalizzato"'.selected($values['manual_tariff_key'],'personalizzato',false).'>Personalizzato — importo fisso</option>';
        echo '</select></label><label>Lingua conferma<select name="lang" style="display:block;width:100%;min-height:44px"><option value="it"'.selected($values['lang'],'it',false).'>Italiano</option><option value="en"'.selected($values['lang'],'en',false).'>English</option></select></label>';
        echo '<label id="gp-fixed-price">Importo fisso (€)<input type="number" min="0" max="99999999.99" step="0.01" name="price" value="'.esc_attr($values['price'] ?? '').'" style="display:block;width:100%;min-height:44px"></label></div>';
        echo '<p><label>Note<textarea name="note" rows="3" class="large-text">'.esc_textarea($values['note'] ?? '').'</textarea></label></p>';
        echo '<p id="gp-manual-total" role="status" aria-live="polite" style="font-size:23px;font-weight:bold">Completa date e orari per vedere il totale.</p>';
        submit_button('Conferma prenotazione');
        echo '</form></div>';
        wp_enqueue_script('gp-manual-booking', GP_PLUGIN_URL.'assets/admin/manual-booking.js', [], filemtime(GP_PLUGIN_DIR.'assets/admin/manual-booking.js'), true);
        wp_localize_script('gp-manual-booking', 'GP_MANUAL', ['url'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('gp_manual_booking'),'tariffs'=>GP_Vehicle_Catalog::tariffs()]);
    }
}
