<?php
/**
 * Pannello Admin Prenotazioni Garage
 * Menu WordPress, rendering pagina, caricamento asset
 */

if (!defined('ABSPATH')) exit;

class GP_Admin {

    public function __construct() {
        add_action('admin_menu', [$this, 'register_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
    }

    /**
     * Registra il menu "Prenotazioni Garage" nella sidebar WP
     */
    public function register_menu() {
        add_menu_page(
            'Prenotazioni Garage',
            'Prenotazioni Garage',
            'manage_options',
            'gp-prenotazioni',
            [$this, 'render_page'],
            'dashicons-calendar-alt',
            30
        );
        // Submenu: Incassi
        add_submenu_page(
            'gp-prenotazioni',
            'Incassi',
            'Incassi',
            'manage_options',
            'gp-incassi',
            [$this, 'render_incassi']
        );
        add_submenu_page(
            'gp-prenotazioni',
            'Dashboard',
            'Dashboard',
            'manage_options',
            'gp-prenotazioni',
            [$this, 'render_page']
        );
    }

    /**
     * Carica CSS/JS e FullCalendar solo nella pagina admin corretta
     */
    public function enqueue_assets($hook) {
        if ($hook !== 'toplevel_page_gp-prenotazioni') return;

        // FullCalendar 6 via CDN
        wp_enqueue_script('fullcalendar-js', GP_PLUGIN_URL . 'assets/vendor/fullcalendar.min.js', [], '6.1.10', true);

        wp_enqueue_script('gp-calendar-it', GP_PLUGIN_URL . 'assets/vendor/fullcalendar-it.min.js', ['fullcalendar-js'], '6.1.10', true);

        wp_enqueue_script('gp-opening-hours', GP_PLUGIN_URL . 'assets/js/opening-hours.js', [], filemtime(GP_PLUGIN_DIR . 'assets/js/opening-hours.js'), true);

        // Asset custom (mobile-first per smartphone)
        wp_enqueue_style('gp-front-cal-css', GP_PLUGIN_URL . 'assets/css/front-calendar.css', [], '1.1');
        wp_enqueue_script('gp-admin-js', GP_PLUGIN_URL . 'assets/admin/admin.js', ['fullcalendar-js', 'gp-calendar-it', 'gp-opening-hours'], filemtime(GP_PLUGIN_DIR . 'assets/admin/admin.js'), true);

        // Passa configurazione JS al frontend
        wp_localize_script('gp-admin-js', 'GP_ADMIN', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('gp_admin_nonce'),
            'hours' => GP_Hours::config(),
        ]);
    }

    /**
     * Renderizza la pagina admin (carica template mobile-first)
     */
    public function render_page() {
        include_once GP_PLUGIN_DIR . 'calendar-frontend.html';
    }

    public function render_incassi() {
        include_once GP_PLUGIN_DIR . 'includes/class-incassi-admin.php';
    }
}

