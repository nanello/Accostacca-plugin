<?php
if (!defined('ABSPATH')) exit;

/** Durable outbox; all queue timestamps are UTC. */
class GP_Mail {
    public static function init() {
        add_filter('cron_schedules', static function ($schedules) {
            $schedules['gp_five_minutes'] = ['interval'=>300, 'display'=>'Garage: ogni cinque minuti'];
            return $schedules;
        });
        add_action('gp_process_mail', [__CLASS__, 'process']);
        add_action('gp_mail_sweep', [__CLASS__, 'process']);
        add_action('shutdown', [__CLASS__, 'kick']);
        add_action('admin_post_gp_retry_mail', [__CLASS__, 'retry']);
        add_action('gp_retention_cleanup', [__CLASS__, 'cleanup']);
        add_action('admin_menu', [__CLASS__, 'menu']);
        if (!wp_next_scheduled('gp_retention_cleanup')) wp_schedule_event(time() + DAY_IN_SECONDS, 'daily', 'gp_retention_cleanup');
        if (!wp_next_scheduled('gp_mail_sweep')) wp_schedule_event(time() + 300, 'gp_five_minutes', 'gp_mail_sweep');
    }

    public static function kick() {
        if (defined('DISABLE_WP_CRON') && DISABLE_WP_CRON) return;
        $next = wp_next_scheduled('gp_process_mail');
        if ($next && $next <= time()) spawn_cron();
    }

    public static function enqueue($to, $subject, $body, $headers = [], $dedupe_key = null) {
        $subject=AC_Brand::render($subject,false);$body=AC_Brand::render($body);
        $headers=(array)$headers;$headers[]='X-Accosta-Plugin: booking';
        global $wpdb;
        $key = hash('sha256', $dedupe_key === null ? $to . '|' . $subject . '|' . $body : $dedupe_key);
        $table = $wpdb->prefix . 'gp_messages';
        if ($wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE message_key = %s", $key))) return true;
        $ok = $wpdb->insert($table, ['message_key'=>$key, 'recipient'=>$to, 'subject'=>$subject,
            'body'=>$body, 'headers'=>wp_json_encode($headers), 'status'=>'pending',
            'available_at'=>gmdate('Y-m-d H:i:s'), 'created_at'=>gmdate('Y-m-d H:i:s')]) !== false;
        if ($ok && !wp_next_scheduled('gp_process_mail')) wp_schedule_single_event(time(), 'gp_process_mail');
        if (!$ok) error_log('GP: impossibile registrare una notifica; richiesta conservata.');
        return $ok;
    }

    public static function archive_request($type, $payload) {
        global $wpdb;
        $key = hash('sha256', $type . '|' . wp_json_encode($payload) . '|' . wp_generate_uuid4());
        if ($wpdb->insert($wpdb->prefix . 'gp_requests', ['request_key'=>$key, 'type'=>$type,
            'payload'=>wp_json_encode($payload), 'created_at'=>gmdate('Y-m-d H:i:s')]) === false) return false;
        return (int)$wpdb->insert_id;
    }

    public static function process($only_ids = []) {
        global $wpdb;
        $table = $wpdb->prefix . 'gp_messages';
        $wpdb->query($wpdb->prepare("UPDATE $table SET status='pending' WHERE status='sending' AND available_at < %s", gmdate('Y-m-d H:i:s', time()-600)));
        $scope = is_array($only_ids) && $only_ids ? ' AND id IN (' . implode(',', array_map('absint', $only_ids)) . ')' : '';
        $rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM $table WHERE status='pending' $scope AND available_at <= %s ORDER BY id LIMIT 10", gmdate('Y-m-d H:i:s')));
        foreach ($rows as $row) {
            if ($wpdb->query($wpdb->prepare("UPDATE $table SET status='sending', available_at=%s WHERE id=%d AND status='pending'", gmdate('Y-m-d H:i:s'), $row->id)) !== 1) continue;
            try { $sent = wp_mail($row->recipient, $row->subject, $row->body, json_decode($row->headers, true) ?: []); }
            catch (Throwable $e) { $sent = false; }
            $attempts = (int)$row->attempts + 1;
            $wpdb->update($table, ['status'=>$sent ? 'sent' : ($attempts >= 5 ? 'failed' : 'pending'),
                'attempts'=>$attempts, 'sent_at'=>$sent ? gmdate('Y-m-d H:i:s') : null,
                'available_at'=>gmdate('Y-m-d H:i:s', time()+min(3600, 60 * (2 ** $attempts)))], ['id'=>$row->id]);
        }
        if ($wpdb->get_var("SELECT id FROM $table WHERE status='pending' LIMIT 1") && !wp_next_scheduled('gp_process_mail')) wp_schedule_single_event(time()+120, 'gp_process_mail');
    }

    public static function menu() {
        add_submenu_page('gp-prenotazioni', 'Richieste e notifiche', 'Richieste e notifiche', 'manage_options', 'gp-notifiche', [__CLASS__, 'render']);
    }

    public static function render() {
        if (!current_user_can('manage_options')) return;
        global $wpdb;
        $rows = $wpdb->get_results("SELECT id,recipient,subject,status,attempts,created_at FROM {$wpdb->prefix}gp_messages ORDER BY id DESC LIMIT 100");
        echo '<div class="wrap"><h1>Richieste e notifiche</h1><p>Le richieste sono conservate anche se l’email non parte. “sent” indica accettazione del trasporto, non consegna nella casella del destinatario.</p>';
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="gp_retry_mail">';
        wp_nonce_field('gp_retry_mail');
        echo '<button class="button">Riprova le notifiche fallite</button></form><table class="widefat"><thead><tr><th>Data UTC</th><th>Destinatario</th><th>Oggetto</th><th>Stato</th><th>Tentativi</th></tr></thead><tbody>';
        foreach ($rows as $row) echo '<tr><td>'.esc_html($row->created_at).'</td><td>'.esc_html($row->recipient).'</td><td>'.esc_html($row->subject).'</td><td>'.esc_html($row->status).'</td><td>'.(int)$row->attempts.'</td></tr>';
        echo '</tbody></table><h2>Ultime richieste ricevute</h2>';
        $requests = $wpdb->get_results("SELECT id,type,payload,created_at FROM {$wpdb->prefix}gp_requests ORDER BY id DESC LIMIT 50");
        foreach ($requests as $request) echo '<details><summary>#'.(int)$request->id.' — '.esc_html($request->type).' — '.esc_html($request->created_at).' UTC</summary><pre style="white-space:pre-wrap">'.esc_html(wp_json_encode(json_decode($request->payload, true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)).'</pre></details>';
        echo '</div>';
    }

    public static function retry() {
        if (!current_user_can('manage_options')) wp_die('Accesso negato.', '', ['response'=>403]);
        check_admin_referer('gp_retry_mail');
        global $wpdb;
        $wpdb->query($wpdb->prepare("UPDATE {$wpdb->prefix}gp_messages SET status='pending',attempts=0,available_at=%s WHERE status='failed'", gmdate('Y-m-d H:i:s')));
        if (!wp_next_scheduled('gp_process_mail')) wp_schedule_single_event(time()+1, 'gp_process_mail');
        wp_safe_redirect(admin_url('admin.php?page=gp-notifiche'));
        exit;
    }

    public static function cleanup() {
        global $wpdb;
        $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->prefix}gp_requests WHERE created_at < %s", gmdate('Y-m-d H:i:s', strtotime('-24 months'))));
        $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->prefix}gp_messages WHERE status='sent' AND sent_at < %s", gmdate('Y-m-d H:i:s', time()-30*DAY_IN_SECONDS)));
        $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->prefix}gp_messages WHERE created_at < %s", gmdate('Y-m-d H:i:s', strtotime('-24 months'))));
        // Historical payments are never deleted automatically: review their legal retention first.
    }
}
