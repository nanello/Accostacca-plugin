<?php
if (!defined('ABSPATH')) exit;

/** Contact forms only: no changes to bookings or rental requests. */
class GP_Contact_Antispam {
    public static function enabled() {
        return defined('GP_TURNSTILE_SITE_KEY') && GP_TURNSTILE_SITE_KEY !== '';
    }

    private static function reject($lang, $duplicate = false, $status = 400) {
        $message = $duplicate
            ? ($lang === 'en' ? 'This message has already been submitted. Please wait before sending it again.' : 'Questo messaggio è già stato inviato. Attendi prima di inviarlo nuovamente.')
            : ($lang === 'en' ? 'Anti-spam verification failed. Please try again or contact us by phone.' : 'Verifica antispam non riuscita. Riprova oppure contattaci telefonicamente.');
        wp_send_json_error($message, $status);
    }

    public static function fields($lang) {
        // Off-screen, excluded from keyboard navigation and assistive technology.
        echo '<div aria-hidden="true" style="position:absolute;left:-10000px;width:1px;height:1px;overflow:hidden;"><label>Website<input type="text" name="gp_contact_website" value="" tabindex="-1" autocomplete="off"></label></div>';
        if (!self::enabled()) return;
        wp_enqueue_script('gp-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js', [], null, true);
        echo '<div class="cf-turnstile" style="margin:12px 0;" data-size="flexible" data-action="contact" data-language="' . esc_attr($lang) . '" data-sitekey="' . esc_attr(GP_TURNSTILE_SITE_KEY) . '"></div>';
    }

    public static function verify($input, $lang) {
        if (isset($input['gp_contact_website']) && (!is_string($input['gp_contact_website']) || trim($input['gp_contact_website']) !== '')) self::reject($lang);
        if (!self::enabled()) return;
        $token = $input['cf-turnstile-response'] ?? '';
        if (!defined('GP_TURNSTILE_SECRET_KEY') || !GP_TURNSTILE_SECRET_KEY || !is_string($token) || $token === '' || strlen($token) > 2048) self::reject($lang);
        $response = wp_remote_post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
            'timeout' => 10,
            'body' => ['secret' => GP_TURNSTILE_SECRET_KEY, 'response' => wp_unslash($token)],
        ]);
        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) self::reject($lang, false, 503);
        $result = json_decode(wp_remote_retrieve_body($response), true);
        $hostname = strtolower((string)wp_parse_url(home_url('/'), PHP_URL_HOST));
        if (!is_array($result) || ($result['success'] ?? false) !== true || strtolower((string)($result['hostname'] ?? '')) !== $hostname || ($result['action'] ?? '') !== 'contact') self::reject($lang);
    }

    public static function claim($email, $subject, $message, $lang) {
        $normalize = static function($text) { return trim(preg_replace('/\s+/u', ' ', wp_unslash($text))); };
        $fingerprint = hash_hmac('sha256', strtolower(trim($email)) . '|' . $normalize($subject) . '|' . $normalize($message), wp_salt('nonce'));
        $key = 'gp_contact_duplicate_' . $fingerprint;
        $expires = time() + 600;
        if (!add_option($key, $expires, '', false)) {
            global $wpdb;
            // Compare-and-set prevents concurrent identical requests from both passing.
            $claimed = $wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value=%s WHERE option_name=%s AND CAST(option_value AS UNSIGNED)<=%d", (string)$expires, $key, time()));
            if ($claimed !== 1) self::reject($lang, true, 429);
            wp_cache_delete($key, 'options');
        }
        if (!wp_next_scheduled('gp_contact_duplicate_cleanup', [$key, $expires])) wp_schedule_single_event($expires + 60, 'gp_contact_duplicate_cleanup', [$key, $expires]);
        return [$key, $expires];
    }

    public static function release($claim) {
        global $wpdb;
        $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name=%s AND option_value=%s", $claim[0], (string)$claim[1]));
        wp_cache_delete($claim[0], 'options');
    }
}
add_action('gp_contact_duplicate_cleanup', function($key, $expires) {
    if (strpos($key, 'gp_contact_duplicate_') === 0) GP_Contact_Antispam::release([$key, $expires]);
}, 10, 2);
