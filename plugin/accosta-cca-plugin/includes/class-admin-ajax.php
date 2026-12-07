<?php
/**
 * Handler AJAX per il pannello Admin Prenotazioni
 * Endpoint: lista, calendario, modifica, polling, check-in
 */

if (!defined('ABSPATH')) exit;

// Helper logging sicuro (senza dati personali)
function gp_debug_log($message) {
    if (defined('GP_DEBUG_LOG') && GP_DEBUG_LOG) {
        error_log('GP: ' . $message);
    }
}

class GP_Admin_AJAX {

    public function __construct() {
        // Solo amministratori possono accedere
        add_action('wp_ajax_gp_get_bookings', [$this, 'get_bookings']);
        add_action('wp_ajax_gp_get_calendar_events', [$this, 'get_calendar_events']);
        add_action('wp_ajax_gp_update_booking', [$this, 'update_booking']);
        add_action('wp_ajax_gp_check_in_booking', [$this, 'check_in_booking']);
        add_action('wp_ajax_gp_delete_booking', [$this, 'delete_booking']);
        add_action('wp_ajax_gp_poll_new_bookings', [$this, 'poll_new_bookings']);
        add_action('wp_ajax_gp_action_booking', [$this, 'action_booking']);
        add_action('wp_ajax_gp_get_incassi', [$this, 'get_incassi']);
        add_action('wp_ajax_gp_delete_incassi', [$this, 'delete_incassi']);
        add_action('wp_ajax_gp_logout_incassi', [$this, 'logout_incassi']);
        add_action('wp_ajax_gp_send_contact_form', [$this, 'send_contact_form']);
        add_action('wp_ajax_nopriv_gp_send_contact_form', [$this, 'send_contact_form']);
        add_action('wp_ajax_gp_send_contact_form_en', [$this, 'send_contact_form']);
        add_action('wp_ajax_nopriv_gp_send_contact_form_en', [$this, 'send_contact_form']);
    }

    /**
     * Verifica nonce e permessi
     */
    private function verify_admin_nonce() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Accesso non autorizzato.');
        }
        if (!isset($_POST['nonce']) || !is_string($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field($_POST['nonce']), 'gp_admin_nonce')) {
            wp_send_json_error('Errore di sicurezza. Ricarica la pagina.');
        }
        return true;
    }

    /**
     * REST: Prenotazioni per lista e calendario
     */
    public function get_bookings() {
        $this->verify_admin_nonce();

        $month = intval($_POST['month'] ?? date('n'));
        $year  = intval($_POST['year'] ?? date('Y'));

        $start_date = sprintf('%04d-%02d-01', $year, $month);
        $end_date    = date('Y-m-t', strtotime($start_date));

        global $wpdb;
        $table = $wpdb->prefix . 'prenotazioni_parcheggio';

        // Mostra prenotazioni che SOVRAVVIVONO al mese: entrano prima della fine E escono dopo l'inizio
        // Esclude le prenotazioni chiuse (pagato)
        $bookings = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table} 
             WHERE date_in <= %s AND date_out >= %s AND status != 'pagato'
             ORDER BY date_in ASC, time_in ASC",
            $end_date, $start_date
        ), ARRAY_A);

        foreach ($bookings as &$booking) $booking['hours_warning'] = GP_Hours::evaluate($booking);
        unset($booking);
        wp_send_json(['success' => true, 'data' => $bookings, 'timestamp'=>current_time('mysql')]);
    }

    /**
     * REST: Eventi FullCalendar
     */
    public function get_calendar_events() {
        $this->verify_admin_nonce();

        $month = intval($_POST['month'] ?? date('n'));
        $year  = intval($_POST['year'] ?? date('Y'));

        $start_date = sprintf('%04d-%02d-01', $year, $month);
        $end_date    = date('Y-m-t', strtotime($start_date));

        global $wpdb;
        $table = $wpdb->prefix . 'prenotazioni_parcheggio';

        // Mostra prenotazioni che SOVRAVVIVONO al mese: entrano prima della fine E escono dopo l'inizio
        // Esclude le prenotazioni chiuse (pagato)
        $bookings = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table} 
             WHERE date_in <= %s AND date_out >= %s AND status != 'pagato'
             ORDER BY date_in ASC",
            $end_date, $start_date
        ), ARRAY_A);

        $events = [];
        foreach ($bookings as $b) {
            $is_daily = ($b['parking_type'] === 'daily');
            $color    = $is_daily ? '#0066cc' : '#ff9800'; // Blu = Giornaliero, Arancio = Orario
            
            $plate_display = !empty($b['plate']) ? $b['plate'] : 'N/D';
            $model_display  = !empty($b['model']) ? $b['model'] : 'N/D';
            
            $events[] = [
                'id'         => $b['id'],
                'code'       => $b['code'],
                'title'      => $plate_display . ' - ' . $model_display,
                'start'      => $b['date_in'],
                'end'        => $b['date_out'],
                'backgroundColor' => $color,
                'borderColor'     => $color,
                'extendedProps'  => [
                    'name'       => $b['name'],
                    'plate'      => $b['plate'],
                    'model'      => $b['model'],
                    'price'      => $b['price'],
                    'status'     => $b['status'],
                    'time_in'    => $b['time_in'],
                    'time_out'   => $b['time_out'],
                    'note'       => $b['note'],
                    'parking_type' => $b['parking_type'],
                ]
            ];
        }

        wp_send_json(['success' => true, 'data' => $events]);
    }

    /**
     * REST: Aggiorna prenotazione
     */
    public function update_booking() {
        if (!wp_verify_nonce(sanitize_text_field($_POST['nonce'] ?? ''), 'gp_admin_nonce')) {
            gp_debug_log('GP_UPDATE: NONCE INVALID');
            wp_send_json_error('Errore di sicurezza. Ricarica la pagina.');
            return;
        }
        
        if (!current_user_can('manage_options')) {
            gp_debug_log('GP_UPDATE: NO PERMS');
            wp_send_json_error('Accesso non autorizzato.');
            return;
        }

        $id         = intval($_POST['booking_id']);
        $status     = sanitize_text_field($_POST['status']);
        $date_in    = sanitize_text_field($_POST['date_in']);
        $time_in    = sanitize_text_field($_POST['time_in']);
        $date_out   = sanitize_text_field($_POST['date_out']);
        $time_out   = sanitize_text_field($_POST['time_out']);
        $price      = floatval($_POST['price']);
        $notes      = sanitize_textarea_field($_POST['notes']);
        $name       = sanitize_text_field($_POST['name']);
        $email      = sanitize_email($_POST['email']);
        $phone      = sanitize_text_field($_POST['phone']);
        $plate      = sanitize_text_field($_POST['plate']);
        $model      = sanitize_text_field($_POST['model']);

        global $wpdb;
        $table = $wpdb->prefix . 'prenotazioni_parcheggio';

        $current_booking = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d", $id), ARRAY_A);
        if (!$current_booking) wp_send_json_error('Prenotazione non trovata.', 404);
        try {
            if (!in_array($status, ['confermata','checkin','pagato','cancellata'], true)) throw new InvalidArgumentException('Stato non valido.');
            if ($current_booking['status'] === 'pagato' && $status !== 'pagato') throw new InvalidArgumentException('Un pagamento registrato non può essere annullato con il cambio stato.');
            $checked = GP_Validation::booking(array_merge($_POST, ['vehicle_type'=>$current_booking['vehicle_type'], 'parking_type'=>$current_booking['parking_type'], 'privacy'=>'1', 'note'=>$_POST['notes'] ?? '', 'lang'=>$current_booking['language']]), true, false, true, GP_Validation::stored_daily_rate($current_booking));
            $date_in=$checked['date_in']; $date_out=$checked['date_out']; $time_in=$checked['time_in']; $time_out=$checked['time_out'];
            $name=$checked['name']; $email=$checked['email']; $phone=$checked['phone']; $plate=$checked['plate']; $model=$checked['model']; $notes=$checked['note'];
            if (!is_numeric($_POST['price'] ?? null) || !is_finite($price) || $price < 0 || $price > 99999999.99) throw new InvalidArgumentException('Prezzo non valido.');
            $period_changed = $date_in !== $current_booking['date_in'] || $date_out !== $current_booking['date_out'] ||
                $time_in !== substr((string)$current_booking['time_in'], 0, 5) || $time_out !== substr((string)$current_booking['time_out'], 0, 5);
            $price_details = $current_booking['price_details'];
            if ($period_changed && $current_booking['vehicle_type'] !== 'personalizzato') {
                $price = $checked['price'];
                $price_details = $checked['price_details'];
            } elseif ($price != (float)$current_booking['price']) {
                $price_details = 'Importo impostato dal personale';
            }
        } catch (InvalidArgumentException $e) { wp_send_json_error($e->getMessage(), 400); }
        $paid_at = $status === 'pagato' ? ($current_booking['paid_at'] ?: ($current_booking['status'] !== 'pagato' ? current_time('mysql') : null)) : null;

        $rows = $wpdb->update(
            $table,
            [
                'paid_at'   => $paid_at,
                'status'    => $status,
                'date_in'   => $date_in,
                'time_in'   => $time_in,
                'date_out'  => $date_out,
                'time_out'  => $time_out,
                'price'     => $price,
                'price_details' => $price_details,
                'note'      => $notes,
                'name'      => $name,
                'email'     => $email,
                'phone'     => $phone,
                'plate'     => $plate,
                'model'     => $model
            ],
            ['id' => $id],
            ['%s','%s','%s','%s','%s','%s','%f','%s','%s','%s','%s','%s','%s','%s'],
            ['%d']
        );

        gp_debug_log('GP_UPDATE result: ' . ($rows !== false ? $rows . ' rows' : 'FAILED') . ' | ID: ' . $id);
        
        if ($rows === false) {
            if (defined('GP_DEBUG_LOG') && GP_DEBUG_LOG) {
                error_log('WP DB Error: ' . $wpdb->last_error);
            }
            wp_send_json_error('Errore database durante il salvataggio.');
        }

        if ($status === 'pagato' && $current_booking['status'] !== 'pagato' && $rows > 0) {
            GP_Email::booking_closed(array_merge($current_booking, ['status'=>'pagato','name'=>$name,'email'=>$email,'language'=>$checked['language']]));
        }
        wp_send_json_success('Prenotazione aggiornata con successo.');
    }

    /**
     * REST: Cancella prenotazione (DELETE fisico)
     */
    public function delete_booking() {
        $this->verify_admin_nonce();

        $id = intval($_POST['booking_id']);
        global $wpdb;
        $table = $wpdb->prefix . 'prenotazioni_parcheggio';

        $rows = $wpdb->delete($table, ['id' => $id], ['%d']);

        if ($rows === false || $rows === 0) {
            wp_send_json_error('Errore nella cancellazione del database.');
        }

        wp_send_json_success('Prenotazione eliminata con successo.');
    }

    /**
     * REST: Toggle Check-in rapido
     */
    public function check_in_booking() {
        if (!current_user_can('manage_options')) {
            gp_debug_log('GP_CHECKIN: NO PERMS');
            wp_send_json_error('Accesso non autorizzato.');
            return;
        }
        
        if (!isset($_POST['nonce']) || !is_string($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field($_POST['nonce']), 'gp_admin_nonce')) {
            gp_debug_log('GP_CHECKIN: NONCE INVALID');
            wp_send_json_error('Errore di sicurezza.');
            return;
        }

        $id = intval($_POST['booking_id']);
        global $wpdb;
        $table = $wpdb->prefix . 'prenotazioni_parcheggio';

        $current = $wpdb->get_var($wpdb->prepare("SELECT status FROM {$table} WHERE id = %d", $id));
        if (!in_array($current, ['checkin','confermata'], true)) wp_send_json_error('Cambio stato non consentito.', 409);
        $new_status = ($current === 'checkin') ? 'confermata' : 'checkin';

        $rows = $wpdb->update($table, ['status' => $new_status], ['id' => $id, 'status' => $current]);
        gp_debug_log('GP_CHECKIN result: ' . ($rows !== false ? $rows . ' rows' : 'FAILED'));
        wp_send_json_success('Stato aggiornato a: ' . $new_status);
    }

    /**
     * REST: Azione booking da verify page (checkin / pagato / uncheckin)
     */
    public function action_booking() {
        if (!current_user_can('manage_options')) {
            gp_debug_log('GP_ACTION: NO PERMS');
            wp_send_json_error('Accesso non autorizzato.');
            return;
        }

        if (!isset($_POST['nonce']) || !is_string($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field($_POST['nonce']), 'gp_admin_nonce')) {
            gp_debug_log('GP_ACTION: NONCE INVALID');
            wp_send_json_error('Errore di sicurezza. Ricarica la pagina.');
            return;
        }

        $id    = intval($_POST['booking_id']);
        $action = sanitize_text_field($_POST['gp_action']);

        if (!in_array($action, ['checkin', 'pagato', 'uncheckin'])) {
            gp_debug_log('GP_ACTION: invalid action=' . $action);
            wp_send_json_error('Azione non valida.');
            return;
        }

        global $wpdb;
        $table = $wpdb->prefix . 'prenotazioni_parcheggio';

        $new_status = '';
        $current = $wpdb->get_var($wpdb->prepare("SELECT status FROM {$table} WHERE id = %d", $id));

        if ($action === 'pagato') {
            try {
                $closed = GP_Reception::advance($id, 'checkin');
            } catch (InvalidArgumentException $e) { wp_send_json_error($e->getMessage(), 409); }
            catch (Throwable $e) { wp_send_json_error('Chiusura non completata. Aggiorna la prenotazione prima di riprovare.', 500); }
            wp_send_json(['success'=>true, 'status'=>$closed['status']]);
            return;
        }

        switch ($action) {
            case 'checkin':
                if ($current !== 'confermata') {
                    gp_debug_log('GP_ACTION: already checkin');
                            wp_send_json_error('È già in check-in.');
                    return;
                }
                $new_status = 'checkin';
                break;
            case 'uncheckin':
                if ($current !== 'checkin') {
                    gp_debug_log('GP_ACTION: not checkin, current=' . $current);
                            wp_send_json_error('Non è in check-in.');
                    return;
                }
                $new_status = 'confermata';
                break;
            case 'pagato':
                if ($current !== 'checkin') {
                    gp_debug_log('GP_ACTION: not checkin for pagato, current=' . $current);
                            wp_send_json_error('Deve essere in check-in prima di pagare.');
                    return;
                }
                $new_status = 'pagato';
                break;
        }

        $changes = ['status'=>$new_status];
        if ($new_status === 'pagato') $changes['paid_at'] = current_time('mysql');
        $result = $wpdb->update($table, $changes, ['id'=>$id, 'status'=>$current]);

        if ($result === false || $result === 0) {
            gp_debug_log('GP_ACTION: DB ERROR: ' . $wpdb->last_error);
            wp_send_json_error('Errore database durante il cambio stato.');
            return;
        }

        gp_debug_log('GP_ACTION: SUCCESS status=' . $new_status);
        wp_send_json(['success' => true, 'status' => $new_status]);
    }

    /**
     * REST: Polling real-time (60s)
     */
    public function poll_new_bookings() {
        $this->verify_admin_nonce();

        $since = sanitize_text_field($_POST['since'] ?? '1970-01-01 00:00:00');
        global $wpdb;
        $table = $wpdb->prefix . 'prenotazioni_parcheggio';

        $bookings = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table} WHERE created_at >= %s ORDER BY created_at DESC",
            $since
        ), ARRAY_A);

        foreach ($bookings as &$booking) $booking['hours_warning'] = GP_Hours::evaluate($booking);
        unset($booking);
        wp_send_json(['success' => true, 'data' => $bookings, 'timestamp' => current_time('mysql')]);
    }

    /**
     * REST: Dashboard Incassi (mese)
     */
    public function get_incassi() {
        $this->verify_admin_nonce();
        if (!GP_Access::allowed()) wp_send_json_error('Sblocca prima la dashboard Incassi.', 403);
        try {
            $day = GP_Validation::text($_POST, 'gp_date', 10);
            if ($day !== '') {
                $start = GP_Validation::date($day)->format('Y-m-d');
                $end = $start;
            } else {
                $month = (int)($_POST['gp_month'] ?? wp_date('n'));
                $year = (int)($_POST['gp_year'] ?? wp_date('Y'));
                if ($month < 1 || $month > 12 || $year < 2000 || $year > 2100) throw new InvalidArgumentException('Periodo non valido.');
                $start = sprintf('%04d-%02d-01', $year, $month);
                $end = GP_Validation::date($start)->format('Y-m-t');
            }
        } catch (InvalidArgumentException $e) { wp_send_json_error($e->getMessage(), 400); }
        global $wpdb;
        $table = $wpdb->prefix . 'prenotazioni_parcheggio';
        $bookings = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table WHERE (status='checkin' AND date_in <= %s AND date_out >= %s)
            OR (status='pagato' AND paid_at >= %s AND paid_at <= %s) ORDER BY COALESCE(paid_at,created_at) ASC",
            $end, $start, $start . ' 00:00:00', $end . ' 23:59:59'), ARRAY_A);
        $total = 0;
        foreach ($bookings as $b) if ($b['status'] === 'pagato') $total += (float)$b['price'];
        $unknown = (int)$wpdb->get_var("SELECT COUNT(*) FROM $table WHERE status='pagato' AND paid_at IS NULL");
        wp_send_json(['success'=>true, 'data'=>$bookings, 'total'=>$total, 'historical_unknown'=>$unknown]);
    }

    /**
     * REST: Cancellazione fisica prenotazione incassi
     */
    public function delete_incassi() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Accesso non autorizzato.');
            return;
        }

        if (!isset($_POST['nonce']) || !is_string($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field($_POST['nonce']), 'gp_admin_nonce')) {
            wp_send_json_error('Errore di sicurezza.');
            return;
        }

        if (!GP_Access::allowed()) wp_send_json_error('Sblocca prima la dashboard Incassi.', 403);
        $id = intval($_POST['booking_id']);
        global $wpdb;
        $table = $wpdb->prefix . 'prenotazioni_parcheggio';

        // Controlla che sia pagato
        $current = $wpdb->get_var($wpdb->prepare("SELECT status FROM {$table} WHERE id = %d", $id));
        if ($current !== 'pagato') {
            wp_send_json_error('Solo le prenotazioni pagate possono essere cancellate.');
            return;
        }

        $rows = $wpdb->delete($table, ['id' => $id], ['%d']);
        if ($rows === false || $rows === 0) {
            wp_send_json_error('Errore cancellazione DB.');
        }

        wp_send_json_success('Prenotazione eliminata.');
    }

    /**
     * Logout dalla dashboard incassi
     */
    public function logout_incassi() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Accesso non autorizzato.');
            return;
        }
        $this->verify_admin_nonce();
        GP_Access::logout();
        wp_send_json_success('Logout effettuato.');
    }

    /**
     * Handler AJAX unificato per i form contatti (IT/EN).
     * Rileva la lingua dall'action name: gp_send_contact_form o gp_send_contact_form_en
     */
    public function send_contact_form() {
        // Determina lingua dall'action
        $action = $_REQUEST['action'] ?? '';
        $is_en = strpos($action, '_en') !== false;

        // Verifica nonce
        if (!isset($_POST['_gp_nonce']) || !is_string($_POST['_gp_nonce']) || !wp_verify_nonce(sanitize_text_field($_POST['_gp_nonce']), 'gp_contact_nonce')) {
            wp_send_json_error($is_en ? 'Security error.' : 'Errore di sicurezza.');
            return;
        }

        GP_Contact_Antispam::verify($_POST, $is_en ? 'en' : 'it');

        try {
            $validated = GP_Validation::contact($_POST);
            $valid_subject = GP_Validation::text($_POST, 'subject', 30, true);
            if (!in_array($valid_subject, ['informazioni','riparazione','altro'], true)) throw new InvalidArgumentException('Oggetto non valido.');
            GP_Validation::text($_POST, 'other_subject', 150, $valid_subject === 'altro');
            GP_Validation::text($_POST, 'message', 5000, true);
            GP_Validation::text($_POST, 'country_code', 10);
            GP_Validation::text($_POST, 'custom_country_code', 10);
            if (!GP_Validation::rate_limit('contact', 5, 600)) wp_send_json_error(GP_i18n::form_error('Troppe richieste. Attendi qualche minuto.', $is_en ? 'en' : 'it'), 429);
        } catch (InvalidArgumentException $e) { wp_send_json_error(GP_i18n::form_error($e->getMessage(), $is_en ? 'en' : 'it'), 400); }

        // Raccoglie i dati
        $name       = sanitize_text_field($_POST['name'] ?? '');
        $email      = sanitize_email($_POST['email'] ?? '');
        $subject    = sanitize_text_field($_POST['subject'] ?? '');
        $other_subj = sanitize_text_field($_POST['other_subject'] ?? '');
        $message    = sanitize_textarea_field($_POST['message'] ?? '');

        // Traduci valori dropdown in inglese per email admin/client
        $subject_map = array(
            'informazioni' => 'Richiesta informazioni',
            'riparazione'  => 'Richiesta riparazione',
            'altro'        => 'Altro',
        );
        $subject_display = isset($subject_map[$subject]) ? $subject_map[$subject] : $subject;
        if ($is_en && isset($subject_map[$subject])) {
            $subject_display = ($subject === 'informazioni') ? 'Information request' : ($subject === 'riparazione' ? 'Repair request' : 'Other');
        }
        $final_subject = $subject === 'altro' && $other_subj ? sanitize_text_field($other_subj) : $subject_display;
        $country_code = sanitize_text_field($_POST['country_code'] ?? '+39');
        $custom_code = sanitize_text_field($_POST['custom_country_code'] ?? '');
        if ($country_code === 'custom' && $custom_code) {
            $country_code = $custom_code;
        }
        $phone = sanitize_text_field($_POST['phone'] ?? '');

        // Validazione
        $required_msg = $is_en ? 'Please fill in all required fields.' : 'Compila tutti i campi obbligatori.';
        if (!$name || !$email || !$subject || !$message) {
            wp_send_json_error($required_msg);
            return;
        }
        $email_msg = $is_en ? 'Invalid email.' : 'Email non valida.';
        if (!is_email($email) || strlen($email) > 150) {
            wp_send_json_error($email_msg);
            return;
        }

        $to = AC_Brand::get('notification_email');
        $spam_claim = GP_Contact_Antispam::claim($validated['email'], $final_subject, $message, $is_en ? 'en' : 'it');
        $request_id = GP_Mail::archive_request('contact', ['contact'=>$validated, 'subject'=>$final_subject, 'message'=>$message, 'phone'=>$country_code . $phone, 'language'=>$is_en ? 'en' : 'it']);
        if (!$request_id) {
            GP_Contact_Antispam::release($spam_claim);
            wp_send_json_error(GP_i18n::form_error('Impossibile registrare la richiesta. Riprova.', $is_en ? 'en' : 'it'), 500);
        }

        // Admin email (HTML)
        $admin_subject = $is_en ? '[{{accosta_name}}] New website contact' : '[{{accosta_name}}] Nuovo contatto dal sito';
        $admin_message = '<table width="100%" cellpadding="0" cellspacing="0" align="center"><tr><td align="center">';
        $admin_message .= '<table width="100%" cellpadding="0" cellspacing="0" style="max-width:500px;background:#ffffff;border-radius:8px;border:1px solid #e5e7eb;">';
        $admin_message .= '<tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#1F2B3A;line-height:1.6;background:#1F2B3A;padding:18px 24px;text-align:center;">';
        $admin_message .= '<p style="margin:0;color:#ffffff;font-size:22px;font-weight:700;">{{accosta_name}}</p>';
        $admin_message .= '</td></tr>';
        $admin_message .= '<tr><td style="padding:20px 24px;font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#1F2B3A;line-height:1.6;">';
        $admin_message .= '<p style="margin:0 0 16px;font-size:15px;">' . ($is_en ? 'New contact from website' : 'Nuovo contatto dal sito') . '</p>';
        $admin_message .= '<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#1F2B3A;line-height:1.6;">';
        $admin_message .= '<table cellpadding="0" cellspacing="0" width="100%" style="border:1px solid #e5e7eb;border-radius:6px;">';
        $admin_message .= '<tr><td style="padding:10px 14px;background:#fdf9f3;font-weight:700;color:#667085;font-size:13px;">' . ($is_en ? 'Name:' : 'Nome:') . '</td><td style="padding:10px 14px;font-size:14px;">' . esc_html($name) . '</td></tr>';
        $admin_message .= '<tr><td style="padding:10px 14px;background:#ffffff;font-weight:700;color:#667085;font-size:13px;">' . ($is_en ? 'Email:' : 'Email:') . '</td><td style="padding:10px 14px;font-size:14px;">' . esc_html($email) . '</td></tr>';
        if ($phone) {
            $admin_message .= '<tr><td style="padding:10px 14px;background:#fdf9f3;font-weight:700;color:#667085;font-size:13px;">' . ($is_en ? 'Phone:' : 'Telefono:') . '</td><td style="padding:10px 14px;font-size:14px;">' . esc_html($country_code . $phone) . '</td></tr>';
        }
        $admin_message .= '<tr><td style="padding:10px 14px;background:#ffffff;font-weight:700;color:#667085;font-size:13px;">' . ($is_en ? 'Subject:' : 'Oggetto:') . '</td><td style="padding:10px 14px;font-size:14px;">' . esc_html($final_subject) . '</td></tr>';
        if ($message) {
            $admin_message .= '<tr><td style="padding:10px 14px;background:#fdf9f3;font-weight:700;color:#667085;font-size:13px;vertical-align:top;">' . ($is_en ? 'Message:' : 'Messaggio:') . '</td><td style="padding:10px 14px;font-size:14px;">' . nl2br(esc_html($message)) . '</td></tr>';
        }
        $admin_message .= '</table>';
        $admin_message .= '</div>';
        $admin_message .= '</table></td></tr></table>';

        $headers = array('Content-Type: text/html; charset=UTF-8');
        $queued_admin = GP_Mail::enqueue($to, $admin_subject . ' #' . $request_id, $admin_message, $headers);

        // Customer confirmation email (HTML)
        $client_subject = $is_en ? '[{{accosta_name}}] Contact form confirmation' : '[{{accosta_name}}] Conferma invio messaggio';
        $client_message = '<table width="100%" cellpadding="0" cellspacing="0" align="center"><tr><td align="center">';
        $client_message .= '<table width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:8px;border:1px solid #e5e7eb;">';
        $client_message .= '<tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#1F2B3A;line-height:1.6;background:#1F2B3A;padding:18px 24px;text-align:center;">';
        $client_message .= '<p style="margin:0;color:#ffffff;font-size:22px;font-weight:700;">{{accosta_name}}</p>';
        $client_message .= '</td></tr>';
        $client_message .= '<tr><td style="padding:20px 24px;font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#1F2B3A;line-height:1.6;">';
        $client_message .= '<p style="margin:0 0 12px;font-size:15px;">' . sprintf(esc_html($is_en ? 'Hi %s,' : 'Ciao %s,'), esc_html($name)) . '</p>';
        $client_message .= '<p style="margin:0 0 16px;font-size:14px;">' . esc_html($is_en ? 'We have received your message. We will get back to you as soon as possible.' : 'Abbiamo ricevuto il tuo messaggio. Ti risponderemo al più presto.') . '</p>';
        $client_message .= '<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#1F2B3A;line-height:1.6;">';
        $client_message .= '<table cellpadding="0" cellspacing="0" width="100%" style="border:1px solid #e5e7eb;border-radius:6px;">';
        $client_message .= '<tr><td style="padding:10px 14px;background:#fdf9f3;font-weight:700;color:#667085;font-size:13px;">' . ($is_en ? 'Subject:' : 'Oggetto:') . '</td><td style="padding:10px 14px;font-size:14px;">' . esc_html($final_subject) . '</td></tr>';
        if ($message) {
            $client_message .= '<tr><td style="padding:10px 14px;background:#ffffff;font-weight:700;color:#667085;font-size:13px;vertical-align:top;">' . ($is_en ? 'Your message:' : 'Il tuo messaggio:') . '</td><td style="padding:10px 14px;font-size:14px;">' . nl2br(esc_html($message)) . '</td></tr>';
        }
        $client_message .= '</table>';

        // WhatsApp link
        $wa_text = urlencode($is_en ? 'Hello, I sent a contact form message and would like more information.' : 'Ciao, ho inviato un messaggio tramite il form di contatto e vorrei maggiori informazioni.');
        $wa_url = AC_Brand::contact_url(rawurldecode($wa_text));
        $client_message .= '<p style="margin:16px 0 0;font-size:14px;">' . esc_html($is_en ? 'For any other info we are available via' : 'Per qualsiasi altra info siamo disponibili tramite') . ' <a href="' . esc_url($wa_url) . '" target="_blank" style="color:#AA574E;font-weight:700;">WhatsApp al {{accosta_phone}}</a></p>';

        // Linktree + Location + Contacts footer
        $client_message .= '<table width="100%" cellpadding="0" cellspacing="0" style="margin-top:20px;border-top:2px solid #E4BE86;padding-top:16px;">';
        $client_message .= '<tr><td style="text-align:center;">';
        $client_message .= '<table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:14px;">';
        $client_message .= '<tr><td style="background:#f9f4ef;padding:14px 16px;border-radius:8px;text-align:center;border:1px solid #E4BE86;">';
        $client_message .= '<p style="margin:0 0 10px;color:#1F2B3A;font-size:13px;font-weight:600;">' . ($is_en ? 'Discover other services we offer:' : 'Scopri gli altri servizi che ti offriamo:') . '</p>';
        $client_message .= '<a href="{{accosta_services_url}}" target="_blank" style="display:inline-block;padding:10px 24px;background:#AA574E;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:700;font-size:14px;">' . ($is_en ? 'VISIT OUR LINKTREE' : 'VISITA IL NOSTRO LINKTREE') . '</a>';
        $client_message .= '</td></tr></table>';
        $client_message .= '<table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:14px;">';
        $client_message .= '<tr><td style="background:linear-gradient(135deg,#f9f4ef 0%,#fdf9f3 100%);padding:16px;border-radius:8px;text-align:center;border:1px solid #E4BE86;">';
        $client_message .= '<p style="margin:0 0 8px;font-size:28px;">📍</p>';
        $client_message .= '<p style="margin:0 0 4px;color:#1F2B3A;font-size:15px;font-weight:600;">{{accosta_name}}</p>';
        $client_message .= '<p style="margin:0 0 10px;color:#475569;font-size:13px;">{{accosta_address}}</p>';
        $client_message .= '<a href="{{accosta_maps_url}}" target="_blank" style="display:inline-block;padding:10px 24px;background:#1F2B3A;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:700;font-size:14px;">' . ($is_en ? 'OPEN ON GOOGLE MAPS' : 'APRI SU GOOGLE MAPS') . '</a>';
        $client_message .= '</td></tr></table>';
        $client_message .= '<table width="100%" cellpadding="0" cellspacing="0">';
        $client_message .= '<tr><td style="text-align:center;padding:8px 0 4px;"><p style="margin:0;color:#9ca3af;font-size:11px;">{{accosta_name}} | {{accosta_contact_email}}</p></td></tr>';
        $client_message .= '</table>';
        $client_message .= '</td></tr></table>';
        $client_message .= '</table>';
        $client_message .= '</div>';
        $client_message .= '</table></td></tr></table>';

        $queued_customer = GP_Mail::enqueue($email, $client_subject . ' #' . $request_id, $client_message, $headers);
        if (!$queued_admin || !$queued_customer) wp_send_json_error(GP_i18n::form_error('Richiesta salvata. Notifiche momentaneamente non disponibili: contattaci su WhatsApp.', $is_en ? 'en' : 'it'), 503);

        $success_msg = $is_en ? 'Message sent successfully.' : 'Messaggio inviato con successo.';
        wp_send_json_success($success_msg);
    }
}

