<?php
/**
 * Plugin Name: Accosta ccà Plugin
 * Description: Plugin custom per la gestione delle prenotazioni parcheggio.
 * Version: 3.8.1
 * Author: Accosta ccà contributors
 * License: GPL-3.0-only
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: gp-prenotazioni
 */

if (!defined('ABSPATH')) exit;

if (defined('GP_PLUGIN_DIR')) {
    add_action('admin_notices',static function(){echo '<div class="notice notice-error"><p>Accosta ccà: è già attivo un plugin che usa lo stesso protocollo GP. Attivare una sola versione alla volta.</p></div>';});
    return;
}

define('GP_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('GP_PLUGIN_URL', plugin_dir_url(__FILE__));
// Password dashboard incassi — impostabile da WP Admin > Prenotazioni Garage > Impostazioni Incassi
// Se l'opzione non esiste ancora, il check in class-incassi-admin.php usa un fallback sicuro

require_once GP_PLUGIN_DIR.'includes/class-brand.php';
AC_Brand::init();

// Carica classi
function gp_load_classes() {
    require_once GP_PLUGIN_DIR . 'includes/class-db.php';
    require_once GP_PLUGIN_DIR . 'includes/class-validation.php';
    require_once GP_PLUGIN_DIR . 'includes/class-vehicle-catalog.php';
    require_once GP_PLUGIN_DIR . 'includes/class-contact-antispam.php';
    require_once GP_PLUGIN_DIR . 'includes/class-reception.php';
    require_once GP_PLUGIN_DIR . 'includes/class-hours.php';
    require_once GP_PLUGIN_DIR . 'includes/class-mail.php';
    require_once GP_PLUGIN_DIR . 'includes/class-qr.php';
    require_once GP_PLUGIN_DIR . 'includes/class-barcode.php';
    require_once GP_PLUGIN_DIR . 'includes/class-access.php';
    require_once GP_PLUGIN_DIR . 'includes/class-frontend.php';
    require_once GP_PLUGIN_DIR . 'includes/class-email.php';
    require_once GP_PLUGIN_DIR . 'includes/class-rental-request.php';
    require_once GP_PLUGIN_DIR . 'includes/class-verify.php';
    require_once GP_PLUGIN_DIR . 'includes/class-incassi.php';
    require_once GP_PLUGIN_DIR . 'includes/class-i18n.php';
    require_once GP_PLUGIN_DIR . 'includes/class-admin.php';
    require_once GP_PLUGIN_DIR . 'includes/class-manual-bookings.php';
    require_once GP_PLUGIN_DIR . 'includes/class-admin-ajax.php';
    // Istanza le classi per registrare hook e shortcode
    new GP_Frontend();
    new GP_Vehicle_Catalog();
    new GP_Email();
    new GP_Rental_Request();
    new GP_Verify();
    new GP_Incassi();
    new GP_Admin();
    new GP_Manual_Bookings();
    new GP_Admin_AJAX();
}
gp_load_classes();

// Esegui migrazioni DB su ogni plugin load (per aggiornamenti senza riattivazione)
GP_DB::run_migrations();
GP_Mail::init();
GP_Access::init();

// Installazione DB
register_activation_hook(__FILE__, array('GP_DB', 'install'));

// Shortcode: [prenota_parcheggio]
function gp_shortcode_booking() {
    // Carica asset solo quando lo shortcode è usato
    wp_enqueue_style('gp-booking-css', GP_PLUGIN_URL . 'assets/css/booking.css', array(), filemtime(GP_PLUGIN_DIR . 'assets/css/booking.css'));
    wp_enqueue_script('gp-opening-hours', GP_PLUGIN_URL . 'assets/js/opening-hours.js', [], filemtime(GP_PLUGIN_DIR . 'assets/js/opening-hours.js'), true);
    wp_enqueue_script('gp-vehicle-picker', GP_PLUGIN_URL . 'assets/js/vehicle-picker.js', [], filemtime(GP_PLUGIN_DIR . 'assets/js/vehicle-picker.js'), true);
    wp_localize_script('gp-vehicle-picker', 'GP_CATALOG', ['version'=>GP_Vehicle_Catalog::version(), 'rows'=>GP_Vehicle_Catalog::public_rows(), 'tariffs'=>GP_Vehicle_Catalog::tariffs()]);
    wp_enqueue_script('gp-booking-js', GP_PLUGIN_URL . 'assets/js/booking.js', array('gp-opening-hours', 'gp-vehicle-picker'), filemtime(GP_PLUGIN_DIR . 'assets/js/booking.js'), true);
    
    wp_localize_script('gp-vehicle-picker','GP_BRAND',AC_Brand::public_values());
    $ajax_url = admin_url('admin-ajax.php');
    $nonce = wp_create_nonce('gp_booking_nonce');
    
    ob_start();
    ?>
    <script>
        window.GP_AJAX_URL = '<?php echo esc_url($ajax_url); ?>';
        window.GP_VERIFY_URL = <?php echo wp_json_encode(home_url('/prenotazione/')); ?>;
        window.GP_HOURS = <?php echo wp_json_encode(GP_Hours::config()); ?>;
        window.GP_RATES = <?php echo wp_json_encode(GP_Validation::RATES); ?>;
        window.GP_NONCE = '<?php echo esc_js($nonce); ?>';
        window.GP_VEHICLE_ICONS = {
            moto: '<?php echo esc_js(GP_PLUGIN_URL . "assets/icons/moto.svg"); ?>',
            piccola: '<?php echo esc_js(GP_PLUGIN_URL . "assets/icons/piccola.svg"); ?>',
            grande: '<?php echo esc_js(GP_PLUGIN_URL . "assets/icons/grande.svg"); ?>',
            lusso: '<?php echo esc_js(GP_PLUGIN_URL . "assets/icons/lusso.svg"); ?>'
        };
    </script>
    <?php
    include GP_PLUGIN_DIR . 'form.html';
    return AC_Brand::render(ob_get_clean());
}
add_shortcode('prenota_parcheggio', 'gp_shortcode_booking');

// Shortcode: [calendario_garage] - Accesso frontend al calendario prenotazioni
function gp_shortcode_calendar_garage() {
    // Verifica login e permessi
    if (!is_user_logged_in() || !current_user_can('manage_options')) {
        $redirect_url = esc_url(add_query_arg('redirect_to', urlencode(get_permalink()), site_url('wp-login.php')));
        return '<div class="gp-login-required">
            <p>Per visualizzare il calendario prenotazioni è necessario aver effettuato l accesso.</p>
            <p><a href="' . $redirect_url . '">Accedi qui</a></p>
        </div>';
    }

    // Carica asset necessari (FullCalendar + admin CSS/JS)
    wp_enqueue_script('fullcalendar-js', GP_PLUGIN_URL . 'assets/vendor/fullcalendar.min.js', [], '6.1.10', true);
    wp_enqueue_script('gp-calendar-it', GP_PLUGIN_URL . 'assets/vendor/fullcalendar-it.min.js', ['fullcalendar-js'], '6.1.10', true);
    wp_enqueue_script('gp-opening-hours', GP_PLUGIN_URL . 'assets/js/opening-hours.js', [], filemtime(GP_PLUGIN_DIR . 'assets/js/opening-hours.js'), true);
    wp_enqueue_style('gp-front-cal-css', GP_PLUGIN_URL . 'assets/css/front-calendar.css', [], '2.4.9');
    wp_enqueue_script('gp-front-cal-js', GP_PLUGIN_URL . 'assets/admin/admin.js', ['jquery', 'fullcalendar-js', 'gp-opening-hours'], filemtime(GP_PLUGIN_DIR . 'assets/admin/admin.js'), true);

    // Passa configurazione JS
    $ajax_url = admin_url('admin-ajax.php');
    $nonce = wp_create_nonce('gp_admin_nonce');
    wp_localize_script('gp-front-cal-js', 'GP_ADMIN', [
        'ajaxUrl' => $ajax_url,
        'nonce'   => $nonce,
        'hours' => GP_Hours::config(),
    ]);

    // Include HTML frontend
    ob_start();
    include GP_PLUGIN_DIR . 'calendar-frontend.html';
    return AC_Brand::render(ob_get_clean());
}
add_shortcode('calendario_garage', 'gp_shortcode_calendar_garage');
