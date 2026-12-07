<?php
if (!defined('ABSPATH')) exit;

/** Additional income-dashboard protection, enforced by both pages and AJAX. */
class GP_Access {
    public static function init() {
        add_action('admin_menu', function () {
            add_submenu_page('gp-prenotazioni', 'Impostazioni Incassi', 'Impostazioni Incassi', 'manage_options', 'gp-incassi-settings', [__CLASS__, 'settings']);
        });
        add_action('admin_post_gp_incassi_password', [__CLASS__, 'save']);
        add_action('admin_post_gp_reconcile_payment', [__CLASS__, 'reconcile']);
        add_action('wp_logout', [__CLASS__, 'logout']);
    }

    public static function configured() { return (bool)get_option('gp_incassi_password'); }
    private static function key() { return 'gp_incassi_' . hash('sha256', get_current_user_id() . '|' . wp_get_session_token() . '|' . (string)get_option('gp_incassi_password')); }
    public static function allowed() { return current_user_can('manage_options') && get_transient(self::key()) === 'yes'; }
    public static function logout() { delete_transient(self::key()); }
    public static function login($password) {
        if (!current_user_can('manage_options') || !is_string($password) || strlen($password) > 256 || !GP_Validation::rate_limit('incassi_login', 5, 600)) return false;
        $stored = get_option('gp_incassi_password');
        if (!$stored) return false;
        $hashed = substr($stored, 0, 1) === '$';
        $valid = $hashed ? wp_check_password($password, $stored) : hash_equals($stored, $password);
        if (!$valid) return false;
        if (!$hashed) update_option('gp_incassi_password', wp_hash_password($password), false);
        set_transient(self::key(), 'yes', HOUR_IN_SECONDS);
        return true;
    }

    public static function settings() {
        if (!current_user_can('manage_options')) return;
        echo '<div class="wrap"><h1>Impostazioni Incassi</h1><p>Imposta una password aggiuntiva di almeno 12 caratteri. Le password preesistenti vengono convertite in hash al primo accesso riuscito.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="gp_incassi_password">';
        wp_nonce_field('gp_incassi_password');
        echo '<label for="gp-new-pass">Nuova password</label> <input id="gp-new-pass" type="password" name="password" minlength="12" maxlength="256" autocomplete="new-password" required> <button class="button button-primary">Salva password</button></form></div>';
    }

    public static function save() {
        if (!current_user_can('manage_options')) wp_die('Accesso negato.', '', ['response'=>403]);
        check_admin_referer('gp_incassi_password');
        $password = $_POST['password'] ?? '';
        if (!is_string($password)) wp_die('Password non valida.');
        $password = wp_unslash($password);
        if (strlen($password) < 12 || strlen($password) > 256) wp_die('Usa da 12 a 256 caratteri.');
        update_option('gp_incassi_password', wp_hash_password($password), false);
        self::logout();
        wp_safe_redirect(admin_url('admin.php?page=gp-incassi-settings&updated=1'));
        exit;
    }

    public static function reconcile() {
        if (!self::allowed()) wp_die('Sblocca prima la dashboard Incassi.', '', ['response'=>403]);
        check_admin_referer('gp_reconcile_payment');
        try {
            $value = GP_Validation::text($_POST, 'paid_at', 16, true);
            $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, new DateTimeZone('Europe/Rome'));
            if (!$date || $date->format('Y-m-d\TH:i') !== $value || $date > new DateTimeImmutable('now', new DateTimeZone('Europe/Rome'))) throw new InvalidArgumentException('Data pagamento non valida.');
        } catch (InvalidArgumentException $e) { wp_die(esc_html($e->getMessage())); }
        global $wpdb;
        $result = $wpdb->query($wpdb->prepare("UPDATE {$wpdb->prefix}prenotazioni_parcheggio SET paid_at=%s WHERE id=%d AND status='pagato' AND paid_at IS NULL", $date->format('Y-m-d H:i:s'), absint($_POST['booking_id'] ?? 0)));
        if ($result !== 1) wp_die('Pagamento non trovato o già riconciliato.');
        wp_safe_redirect(admin_url('admin.php?page=gp-incassi'));
        exit;
    }
}
