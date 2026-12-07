<?php
if (!defined('ABSPATH')) exit;

/** Called only by the authenticated root desktop bridge. */
class GP_Reception {
    const EDITABLE = ['name','email','phone','plate','model','note','date_in','time_in','date_out','time_out','price','language'];

    public static function quote($input, $tariff = null) {
        // Existing bookings use their saved nightly rate, never a rate supplied by the desktop.
        $daily_rate=$tariff['day'] ?? null;
        if (isset($input['booking_id'])) {
            $id=filter_var($input['booking_id'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if (!$id) throw new InvalidArgumentException('Identificativo prenotazione non valido.');
            global $wpdb;
            $booking=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}prenotazioni_parcheggio WHERE id=%d",$id),ARRAY_A);
            if (!$booking) throw new InvalidArgumentException('Prenotazione non trovata.');
            $input['vehicle_type']=$booking['vehicle_type'];
            $input['parking_type']=$booking['parking_type'];
            if ($booking['vehicle_type']==='personalizzato' && !isset($input['price'])) $input['price']=$booking['price'];
            $daily_rate=GP_Validation::stored_daily_rate($booking);
        }
        // Authenticated preview only: validate the period without storing a booking or sending mail.
        $checked = GP_Validation::booking(array_merge($input, ['name'=>'Anteprima','email'=>'','phone'=>'000',
            'plate'=>'PREVIEW','model'=>'Anteprima','privacy'=>'1','note'=>'']), true, false, true, $daily_rate);
        return ['price'=>number_format((float)$checked['price'],2,'.',''),'price_details'=>$checked['price_details']];
    }

    public static function create($input, $tariff = null) {
        global $wpdb;
        $key = GP_Validation::text($input, 'request_key', 64, true);
        if (!preg_match('/^[a-zA-Z0-9-]{20,64}$/D', $key)) throw new InvalidArgumentException('Identificativo richiesta non valido.');
        $data = GP_Validation::booking(array_merge($input, ['privacy'=>'1']), true, false, true, $tariff['day'] ?? null);
        if ($tariff !== null && $data['parking_type'] === 'daily' && $data['vehicle_type'] !== 'personalizzato') {
            $data['catalog_tariff_key'] = $tariff['key'];
            $data['catalog_nightly_rate'] = number_format($tariff['day'], 2, '.', '');
        }
        if (($data['vehicle_type'] !== 'personalizzato' || $data['phone'] !== '') && strlen(preg_replace('/\D/', '', $data['phone'])) < 3) throw new InvalidArgumentException('Telefono non valido.');
        $hash = hash('sha256', wp_json_encode($data));
        $existing = GP_DB::find_request($key);
        if ($existing) {
            if (!hash_equals((string)$existing['request_hash'], $hash)) throw new InvalidArgumentException('Richiesta già usata con dati diversi.');
            return self::creation_result($existing);
        }
        $data['code'] = GP_Frontend::generate_booking_code();
        $data['request_key'] = $key;
        $data['request_hash'] = $hash;
        $id = GP_DB::save_booking($data);
        if (!$id) {
            $existing = GP_DB::find_request($key);
            if (!$existing || !hash_equals((string)$existing['request_hash'], $hash)) throw new RuntimeException('Creazione non riuscita.');
            return self::creation_result($existing);
        }
        return self::creation_result($wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}prenotazioni_parcheggio WHERE id=%d", $id), ARRAY_A));
    }

    private static function creation_result($booking) {
        global $wpdb;
        $booking['_email_status'] = 'not_requested';
        if (empty($booking['email'])) return $booking;
        $booking['_email_status'] = 'queue_error';
        try {
            $dedupe_key = 'desktop-booking-confirmation|' . $booking['code'];
            GP_Email::booking_confirmed(['code'=>$booking['code']], false, $dedupe_key);
            $table = $wpdb->prefix . 'gp_messages';
            $id = (int)$wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE message_key=%s", hash('sha256',$dedupe_key)));
            if (!$id) return $booking;
            $booking['_email_status'] = 'pending';
            GP_Mail::process([$id]);
            $status = $wpdb->get_var($wpdb->prepare("SELECT status FROM $table WHERE id=%d",$id));
            $booking['_email_status'] = in_array($status,['sent','failed'],true) ? $status : 'pending';
        } catch (Throwable $e) {
            // The booking remains saved even if the transport or outbox fails.
            error_log('GP reception: conferma email non completata; prenotazione conservata.');
        }
        return $booking;
    }

    public static function edit($id, $changes, $expected) {
        global $wpdb;
        $table = $wpdb->prefix . 'prenotazioni_parcheggio';
        if (!is_array($changes) || !$changes || array_diff(array_keys($changes), self::EDITABLE) || !is_array($expected)) throw new InvalidArgumentException('Campi di modifica non validi.');
        $wpdb->query('START TRANSACTION');
        try {
            $current = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d FOR UPDATE", $id), ARRAY_A);
            if (!$current) throw new InvalidArgumentException('Prenotazione non trovata.');
            foreach (array_merge(self::EDITABLE, ['status']) as $field) {
                if (!array_key_exists($field, $expected) || (!is_scalar($expected[$field]) && $expected[$field] !== null) || (string)$expected[$field] !== (string)($current[$field] ?? '')) {
                    throw new InvalidArgumentException('La prenotazione è cambiata. Riapri la modifica per aggiornare i dati.');
                }
            }
            $merged = array_merge($current, $changes);
            $custom = $current['vehicle_type'] === 'personalizzato';
            $contact = GP_Validation::contact(array_merge($merged, ['privacy'=>'1']), !$custom, false);
            if ((!$custom || $contact['phone'] !== '') && strlen(preg_replace('/\D/', '', $contact['phone'])) < 3) throw new InvalidArgumentException('Telefono non valido.');
            $validated = $contact;
            foreach (['plate'=>30,'model'=>50,'note'=>2000] as $field=>$length) $validated[$field] = GP_Validation::text($merged, $field, $length, $field === 'plate' || ($custom && $field === 'model'));
            foreach (['in','out'] as $suffix) {
                $validated['date_'.$suffix] = GP_Validation::date((string)$merged['date_'.$suffix])->format('Y-m-d');
                $validated['time_'.$suffix] = GP_Validation::time((string)$merged['time_'.$suffix]);
            }
            $zone = new DateTimeZone('Europe/Rome');
            $start = new DateTimeImmutable($validated['date_in'].' '.$validated['time_in'], $zone);
            $end = new DateTimeImmutable($validated['date_out'].' '.$validated['time_out'], $zone);
            if ($start->format('H:i') !== $validated['time_in'] || $end->format('H:i') !== $validated['time_out']) throw new InvalidArgumentException('Orario inesistente durante il cambio di ora.');
            if ($end <= $start) throw new InvalidArgumentException('La partenza deve essere successiva all’arrivo.');
            if ((isset($changes['date_in']) || isset($changes['time_in'])) && $start > new DateTimeImmutable('now', $zone)) throw new InvalidArgumentException('L’arrivo modificato non può essere nel futuro.');
            $price = (string)$merged['price'];
            if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $price) || (float)$price > 99999999.99) throw new InvalidArgumentException('Prezzo non valido.');
            $validated['price'] = number_format((float)$price, 2, '.', '');
            if (!in_array($merged['language'] ?? '', ['it','en'], true)) throw new InvalidArgumentException('Lingua non valida.');
            $validated['language'] = $merged['language'];
            $updates = array_intersect_key($validated, $changes);
            if (isset($changes['price']) && (float)$changes['price'] !== (float)$current['price']) $updates['price_details'] = 'Importo impostato dal personale';
            if (!$custom && array_intersect(array_keys($changes), ['date_in','time_in','date_out','time_out'])) {
                $checked = GP_Validation::booking(array_merge($merged, $validated, ['privacy'=>'1','lang'=>$validated['language']]), true, false, false, GP_Validation::stored_daily_rate($current));
                $updates['price'] = $checked['price'];
                $updates['price_details'] = $checked['price_details'];
            }
            if ($wpdb->update($table, $updates, ['id'=>$id]) === false) throw new RuntimeException('Salvataggio non riuscito.');
            $updated = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d", $id), ARRAY_A);
            $wpdb->query('COMMIT');
            return $updated;
        } catch (Throwable $e) { $wpdb->query('ROLLBACK'); throw $e; }
    }

    private static function checkout_stamp($value = null) {
        $zone=new DateTimeZone('Europe/Rome');
        if($value===null || $value==='') return new DateTimeImmutable('now',$zone);
        if(!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(?::\d{2})?$/D',$value)) throw new InvalidArgumentException('Data e ora di uscita non valide.');
        $format=strlen($value)===16?'Y-m-d\TH:i':'Y-m-d\TH:i:s';
        $time=DateTimeImmutable::createFromFormat('!'.$format,$value,$zone);
        if(!$time || $time->format($format)!==$value) throw new InvalidArgumentException('Data o ora di uscita inesistente.');
        if($time>new DateTimeImmutable('now',$zone)) throw new InvalidArgumentException('L’uscita/pagamento non può essere nel futuro.');
        return $time;
    }

    public static function checkout_preview($id, $effective_at = null) {
        global $wpdb;
        $booking=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}prenotazioni_parcheggio WHERE id=%d",$id),ARRAY_A);
        if(!$booking || $booking['status']!=='checkin') throw new InvalidArgumentException('La prenotazione non è più in sosta. Cerca nuovamente il codice.');
        $time=self::checkout_stamp($effective_at);
        $input=array_merge($booking,['date_out'=>$time->format('Y-m-d'),'time_out'=>$time->format('H:i'),'privacy'=>'1','lang'=>$booking['language']??'it']);
        $quote=GP_Validation::booking($input,true,false,true,GP_Validation::stored_daily_rate($booking));
        $planned=null;
        try {$planned=GP_Validation::booking(array_merge($booking,['privacy'=>'1','lang'=>$booking['language']??'it']),true,false,true,GP_Validation::stored_daily_rate($booking));}catch(InvalidArgumentException $e){}
        return ['booking'=>$booking,'effective_at'=>$time->format('Y-m-d\TH:i:s'),'price'=>number_format((float)$quote['price'],2,'.',''),'price_details'=>$quote['price_details'],
            'planned_price'=>$planned?number_format((float)$planned['price'],2,'.',''):null,'signature'=>hash('sha256',wp_json_encode($booking))];
    }

    public static function checkout($id, $input) {
        $time=self::checkout_stamp($input['effective_at']??null);
        if(empty($input['signature']) || !is_string($input['signature']) || !preg_match('/^[a-f0-9]{64}$/D',$input['signature']) || !isset($input['price']) || !is_scalar($input['price']) || !preg_match('/^\d{1,8}\.\d{2}$/D',(string)$input['price'])) throw new InvalidArgumentException('Conferma di chiusura non valida. Ricalcola il totale.');
        return self::advance($id,'checkin',$time,$input);
    }

    public static function advance($id, $expected, $now = null, $confirmation = null) {
        global $wpdb;
        $table = $wpdb->prefix . 'prenotazioni_parcheggio';
        if (!in_array($expected, ['confermata', 'checkin'], true)) throw new InvalidArgumentException('Stato non valido.');
        $now = $now ?: new DateTimeImmutable('now', new DateTimeZone('Europe/Rome'));
        $now = $now->setTimezone(new DateTimeZone('Europe/Rome'));
        $wpdb->query('START TRANSACTION');
        try {
            $b = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d FOR UPDATE", $id), ARRAY_A);
            if (!$b) throw new InvalidArgumentException('Prenotazione non trovata.');
            if ($b['status'] !== $expected) throw new InvalidArgumentException('Stato già cambiato: aggiorna la prenotazione prima di riprovare.');
            if($confirmation!==null && !hash_equals(hash('sha256',wp_json_encode($b)),$confirmation['signature'])) throw new InvalidArgumentException('Prenotazione modificata da un altro operatore: ricalcola il totale prima di chiudere.');
            if ($expected === 'confermata') {
                $changes = ['status'=>'checkin', 'date_in'=>$now->format('Y-m-d'), 'time_in'=>$now->format('H:i:00')];
            } else {
                $input = array_merge($b, ['date_out'=>$now->format('Y-m-d'), 'time_out'=>$now->format('H:i'), 'privacy'=>'1', 'lang'=>$b['language'] ?? 'it']);
                // Use precisely the site's current published tariff and validation rules.
                $checked = GP_Validation::booking($input, true, false, true, GP_Validation::stored_daily_rate($b));
                if($confirmation!==null && number_format((float)$checked['price'],2,'.','')!==(string)$confirmation['price']) throw new InvalidArgumentException('Il totale è cambiato: ricalcola prima di confermare.');
                $changes = ['status'=>'pagato', 'date_out'=>$checked['date_out'], 'time_out'=>$checked['time_out'],
                    'paid_at'=>$now->format('Y-m-d H:i:s'), 'payment_recorded_at'=>current_time('mysql'),
                    'scheduled_date_out'=>($b['scheduled_date_out']??null)?:$b['date_out'],'scheduled_time_out'=>($b['scheduled_time_out']??null)?:$b['time_out'], 'price'=>$checked['price'], 'price_details'=>$checked['price_details']];
            }
            if ($wpdb->update($table, $changes, ['id'=>$id, 'status'=>$expected]) !== 1) throw new RuntimeException('Aggiornamento non riuscito.');
            $updated = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d", $id), ARRAY_A);
            $wpdb->query('COMMIT');
            if ($expected === 'checkin') {
                $updated['_closure_email_status']='not_requested';
                if(!empty($updated['email']) && is_email($updated['email'])) {
                    $updated['_closure_email_status']='queue_error';
                    if(GP_Email::booking_closed($updated)) {
                        $mail_status=$wpdb->get_var($wpdb->prepare("SELECT status FROM {$wpdb->prefix}gp_messages WHERE message_key=%s",hash('sha256','booking-feedback|'.$updated['code'])));
                        $updated['_closure_email_status']=in_array($mail_status,['sent','pending','failed'],true)?$mail_status:'pending';
                    }
                }
            }
            return $updated;
        } catch (Throwable $e) { $wpdb->query('ROLLBACK'); throw $e; }
    }

    public static function handle() {
        global $wpdb;
        $table = $wpdb->prefix . 'prenotazioni_parcheggio';
        $id = absint($_GET['id'] ?? 0);
        try {
            if ($_SERVER['REQUEST_METHOD'] === 'GET') {
                if (isset($_GET['codice'])) $result = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE code=%s LIMIT 1", sanitize_text_field($_GET['codice'])), ARRAY_A);
                elseif ($id) $result = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d", $id), ARRAY_A);
                else $result = $wpdb->get_results("SELECT * FROM $table ORDER BY id DESC", ARRAY_A);
            } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                if (!is_array($data)) throw new InvalidArgumentException('Richiesta non valida.');
                if (($data['action'] ?? '') === 'checkout_preview' && $id) {
                    $result=self::checkout_preview($id,$data['effective_at']??null);
                } elseif (($data['action'] ?? '') === 'checkout' && $id) {
                    $result=self::checkout($id,$data);
                } elseif (($data['action'] ?? '') === 'quote') {
                    $result = self::quote($data);
                } elseif (($data['action'] ?? '') === 'create') {
                    $result = self::create($data);
                } elseif (($data['action'] ?? '') === 'update' && $id && isset($data['changes'])) {
                    $result = self::edit($id, $data['changes'], $data['expected'] ?? null);
                } elseif (($data['action'] ?? '') === 'advance' && $id) {
                    $result = self::advance($id, $data['expected_status'] ?? '');
                } elseif (($data['action'] ?? '') === 'update' && $id && ($data['status'] ?? '') === 'confermata' && count($data) === 2) {
                    $changed = $wpdb->update($table, ['status'=>'confermata', 'paid_at'=>null], ['id'=>$id, 'status'=>'checkin']);
                    if ($changed !== 1) throw new InvalidArgumentException('Puoi annullare soltanto un check-in.');
                    $result = ['modificate'=>1];
                } else {
                    throw new InvalidArgumentException('Azione non supportata dalla reception: usa il pannello WordPress per modifiche manuali.');
                }
            } else { http_response_code(405); throw new InvalidArgumentException('Metodo non consentito.'); }
            echo wp_json_encode($result);
        } catch (InvalidArgumentException $e) { http_response_code(409); echo wp_json_encode(['errore'=>$e->getMessage()]); }
        catch (Throwable $e) { http_response_code(500); echo wp_json_encode(['errore'=>'Errore durante il salvataggio.']); }
    }
}
