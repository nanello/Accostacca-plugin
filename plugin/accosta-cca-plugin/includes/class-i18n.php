<?php
/**
 * Traduzioni per email e pagina verifica
 * Lingue: IT, EN
 */

if (!defined('ABSPATH')) exit;

class GP_i18n {

    /** Translate server-side form errors without exposing raw field names. */
    public static function form_error($message, $lang = 'it') {
        if ($lang !== 'en') return $message;
        $messages = [
            'Data non valida.'=>'Invalid date.',
            'Orario non valido.'=>'Invalid time.',
            'Email non valida.'=>'Invalid email address.',
            'Telefono non valido.'=>'Invalid phone number.',
            'Conferma la lettura della Privacy Policy.'=>'Please confirm that you have read the Privacy Policy.',
            'Gruppo veicolo non valido.'=>'Invalid vehicle group.',
            'Periodo non valido.'=>'Invalid dates. Choose an arrival date from today onwards and a later departure date, within 366 days.',
            'Servizi non validi.'=>'Invalid services selected.',
            'Servizio non valido.'=>'Invalid service selected.',
            'Seleziona un solo esonero.'=>'Please select only one liability waiver.',
            'Oggetto non valido.'=>'Invalid subject.',
            'Troppe richieste. Attendi qualche minuto.'=>'Too many requests. Please wait a few minutes.',
            'Impossibile registrare la richiesta. Riprova.'=>'Unable to save your request. Please try again.',
            'Richiesta salvata. Notifiche momentaneamente non disponibili: contattaci su WhatsApp.'=>'Your request has been saved. Notifications are temporarily unavailable: please contact us on WhatsApp.',
        ];
        if (isset($messages[$message])) return $messages[$message];
        $fields = ['name'=>'name','email'=>'email','phone'=>'phone number','subject'=>'subject','other_subject'=>'other subject','message'=>'message','notes'=>'notes','date_in'=>'arrival date','date_out'=>'departure date','vehicle_group'=>'vehicle group','country_code'=>'country code','custom_country_code'=>'custom country code','privacy'=>'Privacy Policy confirmation'];
        foreach (['Campo non valido: ', 'Campo mancante o troppo lungo: '] as $prefix) {
            if (strpos($message, $prefix) === 0) return 'Please check the following field: '.($fields[substr($message, strlen($prefix))] ?? 'request details').'.';
        }
        return 'Please check your details and try again.';
    }

    /**
     * Restituisce tutte le traduzioni per una lingua
     */
    public static function get($lang = 'it') {
        $translations = array(
            'it' => array(
                // Email
                'email_subject'       => 'Conferma prenotazione - {{accosta_name}}',
                'email_subtitle'      => 'Riepilogo conferma prenotazione',
                'email_note_label'    => 'Note',
                'email_greeting'      => 'Grazie per aver prenotato con {{accosta_name}}.',
                'email_code_label'    => 'Codice prenotazione',
                'email_parking_label' => 'Tipologia parcheggio',
                'email_vehicle_label' => 'Veicolo',
                'email_dates_label'   => 'Date',
                'email_customer_label'=> 'Cliente',
                'email_customer'      => 'CLIENTE',
                'email_phone_label'   => 'Telefono',
                'email_email_label'   => 'Email',
                'email_plate_label'   => 'Targa',
                'email_plate_and_model' => 'Modello e Targa',
                'email_model_label'   => 'Modello',
                'email_dates'         => 'DATA IN/OUT',
                'email_total_label'   => 'Totale',
                'email_notes_label'   => 'Note',
                'email_qr_label'      => 'Mostra il codice a barre al personale del Garage:',
                'footer_other_services' => 'Scopri gli altri servizi che ti offriamo:',
                'footer_linktree'       => 'VISITA IL NOSTRO LINKTREE',
                'email_verify_link'   => 'Puoi verificare la tua prenotazione qui:',
                'email_verify_button' => 'Verifica Prenotazione',
                'email_cancel_text'   => 'Per modificare o annullare la prenotazione inviare un',

                // Footer
                'footer_location'     => 'Dove trovarci',
                'footer_maps'         => 'APRI SU GOOGLE MAPS',
                'footer_phone'        => 'Fisso',

                // Pagina verifica
                'verify_title'        => 'Verifica Prenotazione',
                'verify_subtitle'     => 'Inserisci il tuo codice prenotazione o scansiona il QR code',
                'verify_placeholder'  => 'es. GP-2025-XXXXXXXXXX',
                'verify_btn'          => 'Cerca',
                'verify_info'         => 'Il codice lo trovi nell\'email di conferma',
                'verify_loading'      => 'Ricerca in corso...',
                'verify_error'        => 'Prenotazione non trovata',
                'verify_error_sub'    => 'Verifica il codice e riprova',
                'verify_status_label' => 'Stato prenotazione:',
                'verify_qr_sub'       => 'Presenta questo codice a barre in garage',

                // Stati prenotazione
                'status_confirmed'    => 'Confermata',
                'status_cancelled'    => 'Cancellata',
                'status_pending'      => 'In attesa',
                'status_checkin'      => 'Check-in',
                'status_pagato'       => 'Pagato',
                // Azioni
                'action_checkin'      => 'Check-in',
                'action_pagato'       => 'Pagato',
                'action_uncheckin'    => 'Togli Check-in',
                'action_delete'       => 'Elimina',
                'action_back'         => 'Torna',
                'admin_actions'       => 'Azioni Reception',
                'no_actions'          => 'Questa prenotazione è chiusa.',
                'success_updated'     => 'Stato aggiornato con successo.',
                'error_update'        => 'Errore aggiornamento. Riprova.',

                // Tipi parcheggio
                'parking_hourly'      => 'Orario',
                'parking_daily'       => 'Giornaliero',

                // Tipi veicolo
                'vehicle_moto'        => 'Moto e scooter',
                'vehicle_auto'        => 'Autoveicolo',
                'vehicle_large'       => 'Veicolo grande (>5m)',
            ),
            'en' => array(
                'email_subject'       => 'Booking Confirmation - {{accosta_name}}',
                'email_subtitle'      => 'Booking confirmation summary',
                'email_note_label'    => 'Notes',
                'email_greeting'      => 'Thank you for booking with {{accosta_name}}.',
                'email_code_label'    => 'Booking Code',
                'email_parking_label' => 'Parking Type',
                'email_vehicle_label' => 'Vehicle',
                'email_dates_label'   => 'Dates',
                'email_customer_label'=> 'Customer',
                'email_customer'      => 'CUSTOMER',
                'email_phone_label'   => 'Phone',
                'email_email_label'   => 'Email',
                'email_plate_label'   => 'License Plate',
                'email_plate_and_model' => 'Model and License Plate',
                'email_model_label'   => 'Model',
                'email_dates'         => 'DATES IN/OUT',
                'email_total_label'   => 'Total',
                'email_notes_label'   => 'Notes',
                'email_qr_label'      => 'Show the barcode to the Garage Staff:',
                'footer_other_services' => 'Discover other services we offer:',
                'footer_linktree'       => 'VISIT OUR LINKTREE',
                'email_verify_link'   => 'You can verify your booking here:',
                'email_verify_button' => 'Verify Booking',
                'email_cancel_text'   => 'To modify or cancel your booking send a',

                // Footer
                'footer_location'     => 'Where to find us',
                'footer_maps'         => 'OPEN ON GOOGLE MAPS',
                'footer_phone'        => 'Landline',

                'verify_title'        => 'Booking Verification',
                'verify_subtitle'     => 'Enter your booking code or scan the QR code',
                'verify_placeholder'  => 'e.g. GP-2025-XXXXXXXXXX',
                'verify_btn'          => 'Search',
                'verify_info'         => 'You can find the code in the confirmation email',
                'verify_loading'      => 'Searching...',
                'verify_error'        => 'Booking not found',
                'verify_error_sub'    => 'Check the code and try again',
                'verify_status_label' => 'Booking status:',
                'verify_qr_sub'       => 'Present this barcode at the garage',

                'status_confirmed'    => 'Confirmed',
                'status_cancelled'    => 'Cancelled',
                'status_pending'      => 'Pending',
                'status_checkin'      => 'Checked In',
                'status_pagato'       => 'Paid',
                'action_checkin'      => 'Check-in',
                'action_pagato'       => 'Paid',
                'action_uncheckin'    => 'Remove Check-in',
                'action_delete'       => 'Delete',
                'action_back'         => 'Back',
                'admin_actions'       => 'Reception Actions',
                'no_actions'          => 'This booking is closed.',
                'success_updated'     => 'Status updated successfully.',
                'error_update'        => 'Update error. Try again.',

                'parking_hourly'      => 'Hourly',
                'parking_daily'       => 'Daily',

                'vehicle_moto'        => 'Motorcycles and scooters',
                'vehicle_auto'        => 'Car',
                'vehicle_large'       => 'Large vehicle (>5m)',
            )
        );

        return array_map(static function($value){return AC_Brand::render($value,false);},$translations[$lang] ?? $translations['it']);
    }

    /**
     * Traduzione singola
     */
    public static function t($key, $lang = 'it') {
        $vehicles = [
            'vehicle_moto'=>['Moto e scooter','Motorcycles and scooters'],
            'vehicle_piccola'=>['Auto compatte','Compact cars'],
            'vehicle_grande'=>['Auto medie e grandi','Medium and large cars'],
            'vehicle_lusso'=>['Veicoli extra-large','Extra-large vehicles'],
        ];
        if (isset($vehicles[$key])) return $vehicles[$key][$lang === 'en' ? 1 : 0];
        if ($key === 'vehicle_personalizzato') return $lang === 'en' ? 'Custom' : 'Personalizzato';
        $translations = self::get($lang);
        return $translations[$key] ?? $key;
    }
}
