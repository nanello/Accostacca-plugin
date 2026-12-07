<?php
if (!defined('ABSPATH')) exit;

class GP_DB {
    const VERSION = '3.2.0';
    private static $checked = false;

    public static function run_migrations() {
        if (self::$checked) return;
        self::$checked = true;
        if (get_option('gp_db_version') !== self::VERSION) self::install();
    }

    public static function install() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset = $wpdb->get_charset_collate();
        $bookings = $wpdb->prefix . 'prenotazioni_parcheggio';
        dbDelta("CREATE TABLE $bookings (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            code varchar(50) NOT NULL,
            request_key varchar(64) DEFAULT NULL,
            request_hash varchar(64) DEFAULT NULL,
            name varchar(100) DEFAULT '',
            email varchar(150) DEFAULT '',
            phone varchar(30) DEFAULT '',
            plate varchar(30) DEFAULT '',
            model varchar(50) DEFAULT '',
            vehicle_type varchar(20) DEFAULT '',
            parking_type varchar(20) DEFAULT '',
            catalog_tariff_key varchar(32) DEFAULT NULL,
            catalog_nightly_rate decimal(10,2) DEFAULT NULL,
            date_in date DEFAULT NULL,
            time_in time DEFAULT NULL,
            date_out date DEFAULT NULL,
            time_out time DEFAULT NULL,
            note text,
            price decimal(10,2) DEFAULT 0.00,
            price_details text,
            status varchar(20) DEFAULT 'confermata',
            language varchar(5) DEFAULT 'it',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            paid_at datetime DEFAULT NULL,
            payment_recorded_at datetime DEFAULT NULL,
            scheduled_date_out date DEFAULT NULL,
            scheduled_time_out time DEFAULT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY code (code),
            UNIQUE KEY request_key (request_key),
            KEY paid_at (paid_at),
            KEY date_in (date_in)
        ) $charset;");
        $messages = $wpdb->prefix . 'gp_messages';
        dbDelta("CREATE TABLE $messages (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            message_key varchar(64) NOT NULL,
            recipient varchar(150) NOT NULL,
            subject varchar(255) NOT NULL,
            body longtext NOT NULL,
            headers text,
            status varchar(20) NOT NULL DEFAULT 'pending',
            attempts int unsigned NOT NULL DEFAULT 0,
            available_at datetime NOT NULL,
            created_at datetime NOT NULL,
            sent_at datetime DEFAULT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY message_key (message_key),
            KEY pending (status,available_at)
        ) $charset;");
        $requests = $wpdb->prefix . 'gp_requests';
        dbDelta("CREATE TABLE $requests (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            request_key varchar(64) NOT NULL,
            type varchar(20) NOT NULL,
            payload longtext NOT NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY request_key (request_key)
        ) $charset;");
        $columns = $wpdb->get_col("SHOW COLUMNS FROM $bookings", 0);
        $message_columns = $wpdb->get_col("SHOW COLUMNS FROM $messages", 0);
        $request_columns = $wpdb->get_col("SHOW COLUMNS FROM $requests", 0);
        $indexes = $wpdb->get_results("SHOW INDEX FROM $bookings WHERE Key_name = 'request_key'");
        $ok = count(array_intersect(['request_key','request_hash','language','price_details','paid_at','catalog_tariff_key','catalog_nightly_rate','payment_recorded_at','scheduled_date_out','scheduled_time_out'], $columns)) === 10
            && count(array_intersect(['message_key','recipient','subject','body','headers','status','attempts','available_at','created_at','sent_at'], $message_columns)) === 10
            && count(array_intersect(['request_key','type','payload','created_at'], $request_columns)) === 4
            && !empty($indexes) && self::table_exists('gp_messages') && self::table_exists('gp_requests') && !$wpdb->last_error;
        if ($ok) update_option('gp_db_version', self::VERSION);
        else error_log('GP: aggiornamento schema incompleto; verrà ritentato.');
        return $ok;
    }

    public static function table_exists($suffix = 'prenotazioni_parcheggio') {
        global $wpdb;
        return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($wpdb->prefix . $suffix))) === $wpdb->prefix . $suffix;
    }

    public static function find_request($key) {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}prenotazioni_parcheggio WHERE request_key = %s", $key), ARRAY_A);
    }

    public static function save_booking($data) {
        global $wpdb;
        $data['created_at'] = current_time('mysql');
        $data['status'] = 'confermata';
        $result = $wpdb->insert($wpdb->prefix . 'prenotazioni_parcheggio', $data);
        return $result === false ? false : (int)$wpdb->insert_id;
    }
}
