<?php

/**

 * Gestione Email automatiche per prenotazioni

 * Template dinamico con traduzioni (IT/EN)

 */

if (!defined('ABSPATH')) exit;

class GP_Email {

    const REVIEW_URL = '';

    public static function checkout_note($lang = 'it') {

        return $lang === 'en'

            ? 'On your departure day, checkout by 11:00 a.m. is always included at no extra charge.'

            : 'Il giorno della partenza, il checkout entro le ore 11:00 è sempre incluso, senza costi aggiuntivi.';

    }

    public static function whatsapp_url($booking) {

        $phone = trim((string)($booking['phone'] ?? ''));

        $number = preg_replace('/\D/', '', $phone);

        if (strpos($number, '00') === 0) $number = substr($number, 2);

        elseif (strpos($phone, '+') !== 0 && preg_match('/^[03]\d{8,10}$/D', $number)) $number = '39'.$number;

        if (!preg_match('/^[1-9]\d{6,14}$/D', $number)) return '';

        $en = ($booking['language'] ?? 'it') === 'en';

        $date = static function ($value) { return GP_Validation::date($value)->format('d/m/Y'); };

        $in = $date($booking['date_in']).' '.substr($booking['time_in'],0,5);

        $out = $date($booking['date_out']).' '.substr($booking['time_out'],0,5);

        $warning = GP_Hours::evaluate($booking);

        $message = ($en ? 'Hello ' : 'Ciao ').$booking['name'].",\n\n";

        $message .= ($en ? "this is " : "siamo ").AC_Brand::get("name")."!\n\n";

        $message .= ($en ? 'Your booking ' : 'La tua prenotazione ').$booking['code'];

        $message .= $warning ? ($en ? " has been registered. Access outside opening hours must be arranged with us.\n" : " è registrata. L’accesso fuori orario va concordato con noi.\n") : ($en ? " is confirmed.\n\n" : " è confermata.\n\n");

        $message .= ($en ? 'Arrival: ' : 'Arrivo: ').$in."\n".($en ? 'Departure: ' : 'Partenza: ').$out."\n";

        $message .= ($en ? 'Vehicle: ' : 'Veicolo: ').($booking['model'] ?? '').' — '.($booking['plate'] ?? '')."\n";

        $message .= ($en ? 'Expected total: € ' : 'Totale previsto: € ').number_format((float)$booking['price'],2,',','.')."\n";

        if (AC_Brand::get("address")) $message .= AC_Brand::get("address")."\n\n";

        $message .= $en ? "On arrival, show the booking barcode to our staff:\n" : "All’arrivo mostra al personale il codice a barre della prenotazione:\n";

        $message .= home_url('/prenotazione/?code='.rawurlencode($booking['code']).'&lang='.($en?'en':'it'))."\n";

        $time = substr((string)$booking['time_in'],0,5);

        if (($booking['parking_type'] ?? '') === 'daily' && $time >= '00:00' && $time <= '10:00') $message .= "\n".self::checkout_note($en?'en':'it')."\n";

        if (AC_Brand::get("services_url")) $message .= "\n".($en ? 'All our services: ' : 'Tutti i nostri servizi: ').AC_Brand::get("services_url")."\n\n";

        $message .= $en ? 'If you need anything, reply to this message. See you soon!' : 'Per qualsiasi necessità puoi rispondere a questo messaggio. Ti aspettiamo!';

        return 'https://wa.me/'.$number.'?text='.rawurlencode($message);

    }

    /** Called only for a real transition to paid. Queue failures never undo a payment. */

    public static function booking_closed($booking) {

        if (($booking['status'] ?? '') !== 'pagato' || empty($booking['email']) || !is_email($booking['email'])) return false;

        $url = esc_url_raw(AC_Brand::get('review_url'), ['https']);

        $en = ($booking['language'] ?? 'it') === 'en';

        $subject = $en ? 'Thank you for visiting! €5 off your next stay' : 'Grazie della visita! 5 € per la tua prossima sosta';

        $body = self::closure_email_html($booking, $url);

        try {

            $ok = GP_Mail::enqueue($booking['email'], $subject, $body, ['Content-Type: text/html; charset=UTF-8'], 'booking-feedback|'.$booking['code']);

            if (!$ok) error_log('GP: richiesta recensione non accodata; pagamento conservato.');

            if ($ok) {

                global $wpdb;

                $id = (int)$wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}gp_messages WHERE message_key=%s", hash('sha256','booking-feedback|'.$booking['code'])));

                if ($id) GP_Mail::process([$id]);

            }

            return $ok;

        } catch (Throwable $e) {

            error_log('GP: richiesta recensione non accodata; pagamento conservato.');

            return false;

        }

    }

    /** A manual voucher, independent of whether the customer leaves a review. */

    public static function closure_email_html($booking, $review_url = self::REVIEW_URL) {

        $en = ($booking['language'] ?? 'it') === 'en';

        $coupon = 'TORNA5-'.strtoupper(substr(hash('sha256', (string)$booking['code']), 0, 10));

        $text = static function ($it, $english) use ($en) { return esc_html($en ? $english : $it); };

        ob_start(); ?>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;line-height:1.6;color:#1f2937;padding:16px 0;overflow-wrap:anywhere;word-break:break-word"><tr><td align="center">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;max-width:580px;table-layout:fixed;background:#ffffff;border:1px solid #e5e7eb">

<tr><td style="background:#1F2B3A;padding:24px 18px;text-align:center"><h1 style="margin:0;font-size:22px;color:#ffffff">{{accosta_name}}</h1><p style="margin:6px 0 0;color:#E4BE86"><?php echo $text('Alla prossima avventura!', 'See you on your next adventure!'); ?></p></td></tr>

<tr><td style="padding:22px 18px"><h2 style="font-size:21px;margin:0 0 12px"><?php echo esc_html(($en ? 'Hi ' : 'Ciao ').$booking['name']); ?>!</h2><p><?php echo $text('Grazie per averci affidato la tua vettura! Ti aspettiamo alla prossima visita.', 'Thank you for trusting us with your vehicle! We look forward to welcoming you back.'); ?></p>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="table-layout:fixed"><tr><td style="padding:20px 16px;background:#fff7ed;border:2px dashed #AA574E;border-radius:8px;text-align:center"><p style="margin:0;font-weight:bold"><?php echo $text('Un piccolo regalo per quando torni', 'A little gift for your next visit'); ?></p><p style="font-size:36px;font-weight:bold;color:#AA574E;margin:8px 0">5 €</p><p style="margin:0 0 10px"><?php echo $text('di sconto sulla prossima sosta giornaliera di almeno due notti', 'off your next daily parking stay of at least two nights'); ?></p><strong style="font-size:18px;letter-spacing:1px"><?php echo esc_html($coupon); ?></strong><p style="margin:12px 0 0"><?php echo $text('Conserva questo coupon per la prossima volta che passi a trovarci, mostralo al personale che applicherà lo sconto sul totale del prossimo parcheggio', 'Keep this coupon for your next visit and show it to our staff, who will apply the discount to the total cost of your next parking stay.'); ?></p></td></tr></table>

<?php if ($review_url) : ?><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:18px;table-layout:fixed"><tr><td style="background:#f3f4f6;padding:20px 16px;border-radius:8px;text-align:center"><h2 style="font-size:19px;margin:0 0 10px"><?php echo $text('Come ti sei trovato con noi?', 'How was your stay with us?'); ?></h2><p><?php echo $text('Se ti va, raccontalo su Google: la tua opinione ci aiuta a migliorare e aiuta altri viaggiatori a conoscerci. Grazie di cuore!', 'If you would like to, share your experience on Google. Your feedback helps us improve and helps other travellers find us. Thank you!'); ?></p><a href="<?php echo esc_url($review_url); ?>" style="display:inline-block;max-width:100%;box-sizing:border-box;background:#AA574E;color:#ffffff;padding:12px 18px;border-radius:6px;text-decoration:none;font-weight:bold"><?php echo $text('Lascia una recensione su Google', 'Leave a Google review'); ?></a></td></tr></table><?php endif; ?>

<p style="font-size:13px;color:#6b7280;margin:20px 0 0"><?php echo $text('La tua prenotazione: ', 'Your booking: ').esc_html($booking['code']); ?></p></td></tr>

<tr><td style="border-top:2px solid #AA574E;padding:18px;text-align:center;font-size:13px">{{accosta_address}}<br>{{accosta_phone}}<br><a href="{{accosta_services_url}}" style="color:#AA574E"><?php echo $text('Tutti i nostri servizi', 'All our services'); ?></a></td></tr>

</table></td></tr></table>

<?php return AC_Brand::render(ob_get_clean());

    }

    /**

     * Costruttore: forza l'indirizzo FROM e MIME su phpMailer

     */

    public function __construct() {

        add_action('phpmailer_init', array($this, 'force_from_address'));

        add_action('wp_mail_failed', array($this, 'log_wp_mail_error'));

    }

    /**

     * Forza l'indirizzo FROM e MIME su phpMailer

     */

    public function force_from_address($phpmailer) {
        $own=false;
        foreach ($phpmailer->getCustomHeaders() as $header) if (strcasecmp($header[0],'X-Accosta-Plugin')===0) $own=true;
        if (!$own) return;
        $sender=AC_Brand::get('sender_email');
        if ($sender && is_email($sender)) {$phpmailer->From=$sender;$phpmailer->Sender=$sender;}
        $phpmailer->FromName=AC_Brand::get('name');$phpmailer->CharSet='UTF-8';$phpmailer->isHTML(true);
        GP_Barcode::embed($phpmailer);
    }

    /**

     * Log errori wp_mail

     */

    public static function log_wp_mail_error($error) {

        error_log('GP_Email: Errore wp_mail - ' . $error->get_error_message());

    }

    /**

     * Configura le email in base al tipo di prenotazione

     * Chiamato dopo un salvataggio riuscito nel database

     */

    public static function booking_confirmed($data, $copy_to_staff = true, $dedupe_key = null) {

        global $wpdb;

        $booking = $wpdb->get_row($wpdb->prepare(

            "SELECT * FROM {$wpdb->prefix}prenotazioni_parcheggio WHERE code = %s",

            $data['code']

        ), ARRAY_A);

        if (!$booking) {

            error_log('GP_Email: Prenotazione non trovata per codice ' . esc_html($data['code']));

            return false;

        }

        // INVIA SOLO al cliente (email inserita nel form)

        return self::send_to_customer($booking, $copy_to_staff, $dedupe_key);

    }

    /**

     * Invia email di conferma al cliente

     */

    private static function send_to_customer($booking, $copy_to_staff = true, $dedupe_key = null) {

        $to = $booking['email'];

        if (empty($to) || !is_email($to)) {

            error_log('GP_Email: Email cliente non valida: ' . esc_html($to));

            return false;

        }

        $lang = $booking['language'] ?? 'it';

        $t = GP_i18n::get($lang);

        $subject = GP_Hours::evaluate($booking) ? GP_Hours::text($lang)['subject'] : $t['email_subject'];

        $message = self::get_client_email_html($booking, $t, $lang);

        $headers = array();

        $result = GP_Mail::enqueue($to, $subject, $message, $headers, $dedupe_key);

        if (!$result) {

            error_log('GP_Email: Errore invio email a ' . esc_html($to));

        }

        // Invia copia riepilogo al garage

        if ($copy_to_staff) self::send_to_staff($booking);

        return $result;

    }

    /**

     * Invia email riepilogo al garage ({{accosta_contact_email}})

     */

    private static function send_to_staff($booking) {

        $staff_email = AC_Brand::get('notification_email');

        $parking_type = GP_i18n::t('parking_' . $booking['parking_type'], 'it');

        $vehicle_type = GP_i18n::t('vehicle_' . $booking['vehicle_type'], 'it');

        $date_in = !empty($booking['date_in']) && $booking['date_in'] !== '0000-00-00' ? date('d/m/Y', strtotime($booking['date_in'])) : 'N/D';

        $time_in = !empty($booking['time_in']) ? substr($booking['time_in'], 0, 5) : 'N/D';

        $date_out = !empty($booking['date_out']) && $booking['date_out'] !== '0000-00-00' ? date('d/m/Y', strtotime($booking['date_out'])) : 'N/D';

        $time_out = !empty($booking['time_out']) ? substr($booking['time_out'], 0, 5) : 'N/D';

        $dates = $date_in . ' ' . $time_in . ' → ' . $date_out . ' ' . $time_out;

        $total = '€ ' . number_format((float)$booking['price'], 2, ',', '.');

        $plate = !empty($booking['plate']) ? esc_html($booking['plate']) : 'N/D';

        $model = !empty($booking['model']) ? esc_html($booking['model']) : 'N/D';

        $name = !empty($booking['name']) ? esc_html($booking['name']) : 'N/D';

        $email = !empty($booking['email']) ? esc_html($booking['email']) : 'N/D';

        $phone = !empty($booking['phone']) ? esc_html($booking['phone']) : 'N/D';

        $whatsapp = self::whatsapp_url($booking);

        // Fixed wa.me URL constructed above: esc_url() strips encoded newlines from its message.

        if ($whatsapp) $phone = '<a href="'.esc_attr($whatsapp).'">'.$phone.' — WhatsApp</a>';

        $note = !empty($booking['note']) ? esc_html($booking['note']) : '-';

        $subject = (GP_Hours::evaluate($booking) ? '[Prenotazione fuori orario da concordare] ' : '[Prenotazione] ') . $booking['code'];

        $message = '<table align="center" width="600" cellpadding="0" cellspacing="0" bgcolor="#ffffff" style="max-width:600px;width:100%;border:1px solid #e5e7eb;font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#1F2B3A;line-height:1.8;">';

        $message .= '<tr><td style="background:#1F2B3A;padding:12px 16px;text-align:center;">';

        $message .= '<p style="margin:0;color:#ffffff;font-size:16px;font-weight:700;">NUOVA PRENOTAZIONE</p>';

        $message .= '</td></tr>';

        $message .= '<tr><td style="padding:16px;">';

        $message .= '<table cellpadding="0" cellspacing="0" width="100%">';

        $verify_url = home_url('/prenotazione') . '?code=' . urlencode($booking['code']);

        $message .= '<tr><td style="padding:4px 0;font-weight:700;color:#667085;">Codice:</td><td style="padding:4px 0;"><a href="' . esc_url($verify_url) . '" style="color:#AA574E;font-weight:600;text-decoration:underline;">' . esc_html($booking['code']) . '</a></td></tr>';

        $message .= '<tr><td style="padding:4px 0;font-weight:700;color:#667085;">Cliente:</td><td style="padding:4px 0;">' . $name . '</td></tr>';

        $message .= '<tr><td style="padding:4px 0;font-weight:700;color:#667085;">Email:</td><td style="padding:4px 0;">' . $email . '</td></tr>';

        $message .= '<tr><td style="padding:4px 0;font-weight:700;color:#667085;">Telefono:</td><td style="padding:4px 0;">' . $phone . '</td></tr>';

        $message .= '<tr><td style="padding:4px 0;font-weight:700;color:#667085;">Veicolo:</td><td style="padding:4px 0;">' . $model . ' - ' . $plate . '</td></tr>';

        $message .= '<tr><td style="padding:4px 0;font-weight:700;color:#667085;">Tipo:</td><td style="padding:4px 0;">' . $vehicle_type . ' / ' . $parking_type . '</td></tr>';

        $message .= '<tr><td style="padding:4px 0;font-weight:700;color:#667085;">Date:</td><td style="padding:4px 0;">' . $dates . '</td></tr>';

        $message .= '<tr><td style="padding:4px 0;font-weight:700;color:#667085;">Prezzo:</td><td style="padding:4px 0;color:#AA574E;font-weight:700;">' . $total . '</td></tr>';

        $message .= '<tr><td colspan="2">' . GP_Hours::html($booking, 'it') . '</td></tr>';

        $message .= '<tr><td style="padding:4px 0;font-weight:700;color:#667085;">Stato:</td><td style="padding:4px 0;">' . esc_html($booking['status']) . '</td></tr>';

        if ($note !== '-') {

            $message .= '<tr><td style="padding:4px 0;font-weight:700;color:#667085;">Note:</td><td style="padding:4px 0;">' . nl2br($note) . '</td></tr>';

        }

        $message .= '</table>';

        $message .= '</td></tr></table>';

        $headers = array('Content-Type: text/html; charset=UTF-8');

        $result = GP_Mail::enqueue($staff_email, $subject, $message, $headers);

        if (!$result) {

            error_log('GP_Email: Errore invio riepilogo a ' . $staff_email);

        }

    }

    /**

     * Template HTML email cliente (dinamico per lingua)

     */

    private static function get_client_email_html($booking, $t, $lang) {

        if (GP_Hours::evaluate($booking)) $t['email_subtitle'] = GP_Hours::text($lang)['received'];

        $parking_type = GP_i18n::t('parking_' . $booking['parking_type'], $lang);

        $vehicle_type = GP_i18n::t('vehicle_' . $booking['vehicle_type'], $lang);

        // Formatta le date correttamente

        $date_in = $booking['date_in'] && $booking['date_in'] !== '0000-00-00' 

            ? date('d/m/Y', strtotime($booking['date_in'])) 

            : 'N/D';

        $time_in = $booking['time_in']

            ? substr($booking['time_in'], 0, 5) 

            : 'N/D';

        $date_out = $booking['date_out'] && $booking['date_out'] !== '0000-00-00' 

            ? date('d/m/Y', strtotime($booking['date_out'])) 

            : 'N/D';

        $time_out = $booking['time_out']

            ? substr($booking['time_out'], 0, 5) 

            : 'N/D';

        $dates_str = esc_html($date_in) . ' ' . esc_html($time_in) . ' &rarr; ' . esc_html($date_out) . ' ' . esc_html($time_out);

        // Versione compatta per email (senza anno)

        $date_in_short = substr($date_in, 0, 5); // dd/mm

        $date_out_short = substr($date_out, 0, 5); // dd/mm

        $dates_short = $date_in_short . ' ' . $time_in . ' → ' . $date_out_short . ' ' . $time_out;

        

        $total_str = '€ ' . number_format((float)$booking['price'], 2, ',', '.');

        $price_details = !empty($booking['price_details']) ? $booking['price_details'] : '';

        if ($lang === 'en') $price_details = str_replace(['/gg', 'gg'], ['/day', ' days'], $price_details);

        $price_details_str = esc_html($price_details);

        $verify_url = home_url('/prenotazione/') . '?code=' . urlencode($booking['code']) . '&lang=' . urlencode($lang);

        $qr_code_url = 'cid:gp-booking-qr';

        $model_label = !empty($booking['model']) ? esc_html($booking['model']) : 'N/D';

        ob_start();

        ?>

<!-- Email HTML - table-based for maximum client compatibility -->

<table width="100%" cellpadding="0" cellspacing="0" role="presentation" bgcolor="#f3f4f6" style="width:100%;background:#f3f4f6;padding:12px 0;font-family:Arial,Helvetica,sans-serif;line-height:1.5;overflow-wrap:anywhere;word-break:break-word;">

<tr><td align="center">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#ffffff" style="width:100%;background:#ffffff;max-width:580px;border:1px solid #e5e7eb;table-layout:fixed;">

    <!-- HEADER -->

    <tr>

        <td style="background:#1F2B3A;padding:20px 20px 16px;text-align:center;">

            <h1 style="margin:0;color:#ffffff;font-size:22px;line-height:1.3;font-weight:700;letter-spacing:1px;">{{accosta_name}}</h1>

            <p style="margin:4px 0 0;color:#E4BE86;font-size:13px;font-weight:500;"><?php echo esc_html($t['email_subtitle']); ?></p>

        </td>

    </tr>

    <!-- BODY -->

    <tr>

        <td style="padding:18px 20px 16px;">

            <?php echo GP_Hours::html($booking, $lang); ?>

            <!-- CODICE + QR -->

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;table-layout:fixed;">

                <tr>

                    <td align="center" style="padding-bottom:12px;">

                        <div style="background:#AA574E;border-radius:6px;padding:12px;text-align:center;">

                            <p style="margin:0;font-size:20px;font-weight:700;color:#ffffff;letter-spacing:1px;word-break:break-all;"><?php echo esc_html($booking['code']); ?></p>

                        </div>

                        <p style="margin:8px 0 0;color:#1F2B3A;font-size:13px;font-weight:500;text-align:center;"><?php echo esc_html($t['email_qr_label']); ?></p>

                        <img src="cid:gp-booking-qr" data-gp-barcode="<?php echo esc_attr($booking['code']); ?>" alt="<?php echo esc_attr($booking['code']); ?>" width="520" height="100" align="center" border="0" style="display:block;width:100%;max-width:520px;height:auto;border:8px solid #ffffff;background:#ffffff;margin:12px auto 0;" />

                    </td>

                </tr>

                <!-- Single-column details remain readable without responsive CSS. -->

                <tr><td style="padding:14px 10px;background:#f3f4f6;color:#1f2937;overflow-wrap:anywhere;word-break:break-word;">

                    <p style="margin:0 0 4px;font-size:12px;font-weight:600;"><?php echo esc_html($t['email_customer']); ?></p>

                    <p style="margin:0;font-size:16px;line-height:1.5;"><?php echo esc_html($booking['name']); ?></p>

                </td></tr>

                <tr><td style="padding:14px 10px;background:#f3f4f6;color:#1f2937;border-top:1px solid #d1d5db;">

                    <p style="margin:0 0 6px;font-size:12px;font-weight:600;"><?php echo esc_html($t['email_dates']); ?></p>

                    <p style="margin:0;font-size:15px;line-height:1.7;"><?php echo $lang === 'en' ? 'Arrival' : 'Arrivo'; ?>: <?php echo esc_html($date_in_short . ' ' . $time_in); ?><br /><?php echo $lang === 'en' ? 'Departure' : 'Partenza'; ?>: <?php echo esc_html($date_out_short . ' ' . $time_out); ?></p>

                </td></tr>

                <!-- RIGA 2 - BIANCA: Modello e Targa -->

                <tr>

                    <td style="padding-bottom:6px;">

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;table-layout:fixed;">

                            <tr>

                                <td style="background:#f3f4f6;padding:12px 10px;border-radius:5px;vertical-align:top;">

                                    <p style="margin:0 0 4px;color:#1F2B3A;font-size:11px;font-weight:600;text-transform:uppercase;"><?php echo esc_html($t['email_plate_and_model']); ?></p>

                                    <p style="margin:0;font-size:15px;color:#1e293b;font-weight:600;"><?php echo esc_html($model_label); ?> — <?php echo esc_html($booking['plate']); ?></p>

                                </td>

                            </tr>

                        </table>

                    </td>

                </tr>

                <?php if (!empty($booking['note'])): ?>

                <!-- RIGA 2.5 - Note -->

                <tr>

                    <td style="padding-bottom:6px;">

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;table-layout:fixed;">

                            <tr>

                                <td style="background:#f3f4f6;padding:12px 10px;border-radius:5px;vertical-align:top;">

                                    <p style="margin:0 0 4px;color:#1F2B3A;font-size:11px;font-weight:600;text-transform:uppercase;"><?php echo esc_html($t['email_note_label']); ?></p>

                                    <p style="margin:0;font-size:14px;color:#1e293b;"><?php echo nl2br(esc_html($booking['note'])); ?></p>

                                </td>

                            </tr>

                        </table>

                    </td>

                </tr>

                <?php endif; ?>

                <!-- RIGA 3 - AZZURRA: Costo -->

                <tr>

                    <td style="padding-bottom:16px;">

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;table-layout:fixed;">

                            <tr>

                                <td style="background:#f3f4f6;padding:14px 10px;text-align:center;border-radius:5px;border:1px solid #AA574E;">

                                    <p style="margin:0 0 4px;color:#1F2B3A;font-size:11px;font-weight:600;text-transform:uppercase;"><?php echo esc_html($t['email_total_label']); ?></p>

                                    <p style="margin:0;font-size:22px;color:#AA574E;font-weight:800;"><?php echo $total_str; ?></p>

                                    <?php if ($price_details_str): ?>

                                    <p style="margin:6px 0 0;color:#555;font-size:12px;"><?php echo $price_details_str; ?></p>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        </table>

                    </td>

                </tr>

                <!-- VERIFICA -->

                <tr>

                    <td style="padding-bottom:12px;text-align:center;">

                        <p style="margin:0 0 8px;color:#1F2B3A;font-size:14px;font-weight:600;"><?php echo esc_html($t['email_verify_link']); ?></p>

                        <a href="<?php echo esc_url($verify_url); ?>" style="display:inline-block;padding:12px 18px;max-width:100%;box-sizing:border-box;background:#AA574E;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:700;font-size:15px;"><?php echo esc_html($t['email_verify_button']); ?></a>

                    </td>

                </tr>

                <!-- CANCELLO -->

                <tr>

                    <td style="padding:0;">

                        <?php

                        $cancel_wa_url = '';

                        if ($lang === 'en') {

                            $cancel_wa_url = AC_Brand::contact_url('Hello, I would like to modify or cancel my booking. Code: ' . $booking['code']);

                        } else {

                            $cancel_wa_url = AC_Brand::contact_url('Ciao, vorrei modificare o annullare la prenotazione. Codice: ' . $booking['code']);

                        }

                        ?>

                        <p style="margin:0;color:#1F2B3A;font-size:14px;font-weight:600;text-align:center;line-height:1.8;">

<?php

                        $cancel_wa_link_text = $lang === 'en' ? 'Contact us' : 'Contattaci';

                        ?>

                            <?php echo esc_html($t['email_cancel_text']); ?> <a href="<?php echo esc_url($cancel_wa_url); ?>" target="_blank" style="color:#AA574E;text-decoration:underline;font-weight:700;"><?php echo esc_html($cancel_wa_link_text); ?></a>

                        </p>

                    </td>

                </tr>

            </table>

        </td>

    </tr>

    <!-- MAPPA + FOOTER -->

    <tr>

        <td style="background:#ffffff;padding:16px 20px 20px;text-align:center;border-top:2px solid #AA574E;">

            <!-- MAPPA STILIZZATA -->

            <p style="margin:0 0 12px;color:#1F2B3A;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;"><?php echo esc_html($t['footer_location']); ?></p>

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;table-layout:fixed;margin-bottom:14px;">

                <tr>

                    <td align="center" width="100%" style="background:#f3f4f6;padding:18px 16px;border-radius:8px;text-align:center;border:1px solid #AA574E;">

                        <p style="margin:0 0 12px;text-align:center;font-size:32px;line-height:1.3;">📍</p>

                        <p style="margin:0 0 6px;text-align:center;color:#1F2B3A;font-size:15px;font-weight:600;">{{accosta_name}}</p>

                        <p style="margin:0 0 16px;text-align:center;color:#475569;font-size:13px;">{{accosta_address}}</p>

                        <a href="{{accosta_maps_url}}" target="_blank" style="display:inline-block;padding:12px 16px;max-width:100%;box-sizing:border-box;background:#1F2B3A;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:700;font-size:14px;text-align:center;"><?php echo esc_html($t['footer_maps']); ?></a>

                    </td>

                </tr>

            </table>

            <!-- SERVIZI ALTRI -->

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;table-layout:fixed;margin-bottom:14px;">

                <tr>

                    <td style="background:#f3f4f6;padding:14px 16px;border-radius:8px;text-align:center;border:1px solid #AA574E;">

                        <p style="margin:0 0 10px;color:#1F2B3A;font-size:13px;font-weight:600;"><?php echo esc_html($t['footer_other_services']); ?></p>

                        <a href="{{accosta_services_url}}" target="_blank" style="display:inline-block;padding:12px 16px;max-width:100%;box-sizing:border-box;background:#AA574E;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:700;font-size:14px;"><?php echo esc_html($t['footer_linktree']); ?></a>

                    </td>

                </tr>

            </table>

            <!-- FOOTER FINALE -->

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;table-layout:fixed;">

                <tr>

                    <td style="text-align:center;padding:8px 0 4px;">

                        <p style="margin:0;color:#64748b;font-size:11px;">{{accosta_name}} | {{accosta_contact_email}}</p>

                    </td>

                </tr>

            </table>

        </td>

    </tr>

</table>

</td></tr>

</table>

        <?php

        return AC_Brand::render(ob_get_clean());

    }

}

// Inizializza la classe (registra hook phpmailer_init)

