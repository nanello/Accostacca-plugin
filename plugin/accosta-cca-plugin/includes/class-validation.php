<?php
if (!defined('ABSPATH')) exit;
require_once __DIR__ . '/class-hours.php';

/** Shared business rules. Never trust the price or code submitted by a browser. */
class GP_Validation {
    const RATES = [
        'moto' => ['hour' => 2, 'cap' => 10, 'day' => 15],
        'piccola' => ['hour' => 3, 'cap' => 20, 'day' => 25],
        'grande' => ['hour' => 4, 'cap' => 25, 'day' => 30],
        'lusso' => ['hour' => 5, 'cap' => 40, 'day' => 50],
    ];

    public static function text($input, $key, $max, $required = false) {
        if (isset($input[$key]) && !is_scalar($input[$key])) {
            throw new InvalidArgumentException('Campo non valido: ' . $key);
        }
        $value = sanitize_text_field(wp_unslash((string)($input[$key] ?? '')));
        $length = function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
        if (($required && $value === '') || $length > $max) {
            throw new InvalidArgumentException('Campo mancante o troppo lungo: ' . $key);
        }
        return $value;
    }

    public static function date($value) {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('Europe/Rome'));
        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('Data non valida.');
        }
        return $date;
    }

    public static function time($value) {
        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::00)?$/D', $value)) {
            throw new InvalidArgumentException('Orario non valido.');
        }
        return substr($value, 0, 5);
    }

    public static function contact($input, $phone_required = false, $email_required = true) {
        $email = self::text($input, 'email', 150, $email_required);
        if (($email_required || $email !== '') && !is_email($email)) throw new InvalidArgumentException('Email non valida.');
        $data = [
            'name' => self::text($input, 'name', 100, true),
            'email' => sanitize_email($email),
            'phone' => self::text($input, 'phone', 30, $phone_required),
        ];
        if (($email_required || $data['email'] !== '') && !is_email($data['email'])) throw new InvalidArgumentException('Email non valida.');
        if ($data['phone'] !== '' && !preg_match('/^[+\d\s().\/-]{3,30}$/D', $data['phone'])) {
            throw new InvalidArgumentException('Telefono non valido.');
        }
        if (!in_array(self::text($input, 'privacy', 5), ['1', 'on', 'true'], true)) {
            throw new InvalidArgumentException('Conferma la lettura della Privacy Policy.');
        }
        return $data;
    }

    /** Read only persisted metadata; never pass request fields directly to this helper. */
    public static function stored_daily_rate($booking) {
        $rate = $booking['catalog_nightly_rate'] ?? null;
        if ($rate === null || $rate === '') return null;
        if (!is_numeric($rate) || !is_finite((float)$rate) || (float)$rate < 0 || (float)$rate > 9999.99) throw new InvalidArgumentException('Tariffa salvata non valida.');
        return (float)$rate;
    }

    public static function booking($input, $admin = false, $email_required = true, $allow_custom = false, $daily_rate = null) {
        $custom = $allow_custom && self::text($input, 'vehicle_type', 20) === 'personalizzato';
        $data = self::contact($input, !$custom, $email_required);
        foreach (['plate' => 30, 'model' => 50, 'vehicle_type' => 20, 'parking_type' => 20,
                  'date_in' => 10, 'date_out' => 10, 'time_in' => 8, 'time_out' => 8, 'note' => 2000] as $key => $max) {
            $data[$key] = self::text($input, $key, $max, !in_array($key, ['model', 'note'], true));
        }
        if ((!$custom && !isset(self::RATES[$data['vehicle_type']])) || !in_array($data['parking_type'], ['hourly', 'daily'], true)) {
            throw new InvalidArgumentException('Categoria veicolo o tariffa non valida.');
        }
        $in = self::date($data['date_in']);
        $out = self::date($data['date_out']);
        $data['time_in'] = self::time($data['time_in']);
        $data['time_out'] = self::time($data['time_out']);
        $start = $in->setTime(...array_map('intval', explode(':', $data['time_in'])));
        $end = $out->setTime(...array_map('intval', explode(':', $data['time_out'])));
        if ($start->format('H:i') !== $data['time_in'] || $end->format('H:i') !== $data['time_out']) throw new InvalidArgumentException('Orario inesistente durante il cambio di ora.');
        $now = new DateTimeImmutable('now', new DateTimeZone('Europe/Rome'));
        if (!$admin && $start < $now) {
            throw new InvalidArgumentException('L’orario di arrivo è già trascorso. Scegli una data e un orario futuri.');
        }
        if ($end <= $start || $in->diff($out)->days > 366) {
            throw new InvalidArgumentException('Periodo non valido: controlla arrivo e partenza.');
        }
        $days = (int)$in->diff($out)->days;
        if ($custom) {
            $data['model'] = self::text($input, 'model', 50, true);
            $price = self::text($input, 'price', 11, true);
            if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $price) || (float)$price > 99999999.99) throw new InvalidArgumentException('Prezzo personalizzato non valido.');
            $data['price'] = number_format((float)$price, 2, '.', '');
            $data['price_details'] = 'Importo fisso concordato';
            $data['language'] = ($input['lang'] ?? 'it') === 'en' ? 'en' : 'it';
            return $data;
        }
        $minutes_in = (int)substr($data['time_in'], 0, 2) * 60 + (int)substr($data['time_in'], 3, 2);
        $minutes_out = (int)substr($data['time_out'], 0, 2) * 60 + (int)substr($data['time_out'], 3, 2);
        $rate = self::RATES[$data['vehicle_type']];
        if ($daily_rate !== null) {
            if (!is_numeric($daily_rate) || !is_finite((float)$daily_rate) || $daily_rate < 0 || $daily_rate > 9999.99) throw new InvalidArgumentException('Tariffa non valida.');
            $rate['day'] = (float)$daily_rate;
        }
        if ($data['parking_type'] === 'hourly') {
            $minutes = $days * 1440 + $minutes_out - $minutes_in;
            if ($minutes <= 0 || $minutes > 1440) throw new InvalidArgumentException('La tariffa oraria copre al massimo 24 ore.');
            $hours = (int)ceil($minutes / 60);
            $data['price'] = min($hours * $rate['hour'], $rate['cap']);
            $data['price_details'] = $hours . 'h × €' . $rate['hour'] . '/h (max €' . $rate['cap'] . ')';
        } else {
            if ($days < 1) throw new InvalidArgumentException('La tariffa giornaliera richiede almeno un giorno.');
            // Existing published conditions: morning check-in has free checkout until 11:00;
            // an 11:00 arrival has one hour of grace. Afternoon arrivals have one hour of grace.
            $free_until = $minutes_in < 660 ? 660 : $minutes_in + 60;
            $minutes = max(0, $minutes_out - $free_until);
            // Only the Sunday/holiday afternoon closure is excluded from daily excess.
            // Grace belongs to the original arrival time, never to the reopening time.
            $rules = GP_Hours::config();
            if (GP_Hours::reason($data['date_out'], '15:00') === 'holiday_break') {
                $minutes -= max(0, min($minutes_out, $rules['break_end']) - max($free_until, $rules['break_start']));
            }
            $hours = (int)ceil($minutes / 60);
            $extra = min($hours * 2, 10);
            $data['price'] = $days * $rate['day'] + $extra;
            $data['price_details'] = $days . 'gg × €' . $rate['day'] . '/gg' . ($hours ? ' + ' . $hours . 'h extra × €2/h (max €10): €' . $extra : '');
        }
        if ($data['model'] === '') $data['model'] = ['moto'=>'Motoveicolo','piccola'=>'Auto compatte','grande'=>'Auto medie e grandi','lusso'=>'Veicoli extra-large'][$data['vehicle_type']];
        $data['language'] = ($input['lang'] ?? 'it') === 'en' ? 'en' : 'it';
        return $data;
    }

    public static function rate_limit($scope, $limit = 5, $window = 600) {
        // REMOTE_ADDR is authoritative; only explicitly configured proxies may supply a client IP.
        $ip = apply_filters('gp_client_ip', $_SERVER['REMOTE_ADDR'] ?? 'unknown');
        global $wpdb;
        $key = 'gp_limit_' . md5($scope . '|' . $ip . '|' . (int)floor(time() / $window));
        // Fixed-window counters use an atomic SQL increment across PHP workers.
        // The standard transient timeout lets WordPress remove expired counters.
        add_option('_transient_timeout_' . $key, time() + 2 * $window, '', false);
        if (add_option('_transient_' . $key, 1, '', false)) return true;
        return $wpdb->query($wpdb->prepare(
            "UPDATE {$wpdb->options} SET option_value=CAST(option_value AS UNSIGNED)+1 WHERE option_name=%s AND CAST(option_value AS UNSIGNED)<%d",
            '_transient_' . $key, $limit
        )) === 1;
    }
}
