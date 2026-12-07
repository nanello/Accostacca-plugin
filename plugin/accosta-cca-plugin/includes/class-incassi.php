<?php
/**
 * Dashboard Incassi - [incassi_garage]
 * Mostra prenotazioni con status 'checkin' o 'pagato'
 * Solo utenti con manage_options
 */

if (!defined('ABSPATH')) exit;

class GP_Incassi {

    public function __construct() {
        add_shortcode('incassi_garage', [$this, 'render_incassi']);
    }

    public function render_incassi() {
        if (!is_user_logged_in() || !current_user_can('manage_options')) {
            $redirect = esc_url(add_query_arg('redirect_to', urlencode(get_permalink()), site_url('wp-login.php')));
            return '<div style="padding:40px;text-align:center;"><p>Accesso riservato agli amministratori.</p><a href="' . $redirect . '">Accedi qui</a></div>';
        }

        if (!GP_Access::allowed()) return '<p>Per consultare gli incassi, sblocca la <a href="' . esc_url(admin_url('admin.php?page=gp-incassi')) . '">dashboard riservata</a>.</p>';

        // Determina lingua
        $lang = 'it'; // Admin UI sempre in italiano
        $t = GP_i18n::get($lang);
        $nonce = wp_create_nonce('gp_admin_nonce');

        // Traduzioni UI
        $ui = [
            'title'         => 'Dashboard Incassi',
            'total_title'   => 'Totale Incassi',
            'total_daily'   => 'Totale giornaliero',
            'date_filter'   => 'Filtra per giorno',
            'no_results'    => 'Nessuna prenotazione trovata',
            'targa'         => 'Targa',
            'modello'       => 'Modello',
            'cliente'       => 'Cliente',
            'prezzo'        => 'Prezzo',
            'stato'         => 'Stato',
            'data_arrivo'   => 'Data arrivo',
            'checkin'       => 'Check-in',
            'pagato'        => 'Pagato',
            'filter_btn'    => 'Aggiorna',
            'togli_checkin' => 'Togli Check-in',
        ];

        ob_start();
        ?>
        <style>
            #gp-incassi-wrap { max-width:1000px;margin:40px auto;padding:0 20px;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif; }
            #gp-incassi-wrap h2 { font-size:22px;margin:0 0 20px;color:#1d2327;text-align:center; }
            #gp-incassi-filters { display:flex;gap:12px;align-items:center;margin-bottom:20px;flex-wrap:wrap; }
            #gp-incassi-date { padding:10px;border:1px solid #c3c4c7;border-radius:6px;font-size:14px; }
            #gp-incassi-btn { padding:10px 20px;background:#2271b1;color:#fff;border:none;border-radius:6px;font-size:14px;font-weight:600;cursor:pointer;min-height:44px; }
            #gp-incassi-totale { background:linear-gradient(135deg,#2271b1,#135e96);color:#fff;padding:20px;border-radius:10px;margin-bottom:20px;text-align:center; }
            #gp-incassi-totale .label { font-size:14px;opacity:0.9;margin-bottom:4px; }
            #gp-incassi-totale .value { font-size:32px;font-weight:700; }
            #gp-incassi-list { display:flex;flex-direction:column;gap:12px; }
            .gp-incassi-item { background:#fff;border:1px solid #c3c4c7;border-radius:10px;padding:18px;display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap; }
            .gp-incassi-item.status-checkin { border-left:4px solid #ff9800; }
            .gp-incassi-item.status-pagato { border-left:4px solid #00a32a; }
            .gp-incassi-info { flex:1;min-width:200px; }
            .gp-incassi-info .plate { font-weight:700;font-size:18px;color:#1d2327; }
            .gp-incassi-info .model { font-size:14px;color:#646970; }
            .gp-incassi-info .client { font-size:13px;color:#646970;margin-top:4px; }
            .gp-incassi-info .date { font-size:13px;color:#646970;margin-top:2px; }
            .gp-incassi-price { font-size:20px;font-weight:700;color:#2271b1;min-width:80px;text-align:right; }
            .gp-incassi-status { padding:4px 10px;border-radius:4px;font-size:12px;font-weight:600; }
            .gp-incassi-status.checkin { background:#fff3cd;color:#856404; }
            .gp-incassi-status.pagato { background:#d4edda;color:#155724; }
            .gp-incassi-actions { display:flex;gap:8px;min-width:150px;justify-content:flex-end; }
            .gp-incassi-btn { padding:10px 16px;border:none;border-radius:6px;font-size:14px;font-weight:500;cursor:pointer;min-height:44px; }
            .gp-incassi-btn.uncheckin { background:#dc3545;color:#fff; }
            .gp-incassi-btn.pagato { background:#00a32a;color:#fff; }
            #gp-incassi-loading { text-align:center;padding:40px;color:#646970;display:none; }
        </style>

        <div id="gp-incassi-wrap">
            <h2><?php echo esc_html($ui['title']); ?></h2>

            <div id="gp-incassi-totale">
                <div class="label"><?php echo esc_html($ui['total_title']); ?></div>
                <div class="value" id="gp-incassi-total-value">€ 0,00</div>
            </div>

            <div id="gp-incassi-filters">
                <label style="font-size:14px;color:#646970;"><?php echo esc_html($ui['date_filter']); ?>:</label>
                <input type="date" id="gp-incassi-date" value="<?php echo current_time('Y-m-d'); ?>" />
                <button id="gp-incassi-btn"><?php echo esc_html($ui['filter_btn']); ?></button>
            </div>

            <div id="gp-incassi-list"></div>
            <div id="gp-incassi-loading">
                <div style="border:3px solid #f0f0f0;border-top:3px solid #2271b1;border-radius:50%;width:40px;height:40px;animation:gp-spin 1s linear infinite;margin:0 auto 16px;"></div>
                <p>Caricamento...</p>
            </div>
        </div>

        <script>
        // Escape per XSS protection su dati utente DB
        function gpEsc(s) { return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

        var GP_INCASSI = {
            ajaxUrl: '<?php echo admin_url('admin-ajax.php'); ?>',
            nonce: '<?php echo $nonce; ?>',
            ui: <?php echo json_encode($ui); ?>
        };

        function gpLoadIncassi() {
            const date = document.getElementById('gp-incassi-date').value;
            const list = document.getElementById('gp-incassi-list');
            const loading = document.getElementById('gp-incassi-loading');
            list.style.display = 'none';
            loading.style.display = 'block';

            fetch(GP_INCASSI.ajaxUrl, {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'action=gp_get_incassi&gp_date=' + date + '&nonce=' + GP_INCASSI.nonce
            })
            .then(r => r.json())
            .then(data => {
                loading.style.display = 'none';
                if (data.success && data.data.length > 0) {
                    gpRenderIncassi(data.data, data.total);
                } else {
                    list.style.display = 'block';
                    list.innerHTML = '<p style="text-align:center;color:#999;padding:20px;">' + GP_INCASSI.ui.no_results + '</p>';
                    document.getElementById('gp-incassi-total-value').textContent = '€ 0,00';
                }
            })
            .catch(() => {
                loading.style.display = 'none';
                list.style.display = 'block';
                list.innerHTML = '<p style="text-align:center;color:#dc3545;padding:20px;">Errore caricamento</p>';
            });
        }

        function gpRenderIncassi(bookings, total) {
            const list = document.getElementById('gp-incassi-list');
            list.style.display = 'block';

            // Totale
            document.getElementById('gp-incassi-total-value').textContent = '€ ' + total.toFixed(2).replace('.', ',');

            let html = '';
            bookings.forEach(function(b) {
                const statusClass = b.status === 'checkin' ? 'checkin' : 'pagato';
                const statusLabel = b.status === 'checkin' ? GP_INCASSI.ui.checkin : GP_INCASSI.ui.pagato;
                const price = '€ ' + parseFloat(b.price).toFixed(2).replace('.', ',');
                const dateStr = b.date_in ? (() => {
                    const d = b.date_in.split('-');
                    return new Date(d[0], d[1]-1, d[2]).toLocaleDateString('it-IT');
                })() : 'N/D';
                const plate = gpEsc(b.plate || 'N/D');
                const model = gpEsc(b.model || 'N/D');
                const client = gpEsc(b.name || 'N/D');

                let actions = '';
                if (b.status === 'checkin') {
                    actions = '<div class="gp-incassi-actions">' +
                        '<button class="gp-incassi-btn pagato" data-id="' + b.id + '" data-action="pagato">Pagato</button>' +
                        '<button class="gp-incassi-btn uncheckin" data-id="' + b.id + '" data-action="uncheckin">Togli Check-in</button>' +
                        '</div>';
                }

                html += '<div class="gp-incassi-item status-' + statusClass + '">' +
                    '<div class="gp-incassi-info">' +
                        '<div class="plate">' + plate + '</div>' +
                        '<div class="model">' + model + '</div>' +
                        '<div class="client">' + client + '</div>' +
                        '<div class="date">' + dateStr + '</div>' +
                    '</div>' +
                    '<div class="gp-incassi-price">' + price + '</div>' +
                    '<span class="gp-incassi-status ' + statusClass + '">' + statusLabel + '</span>' +
                    actions +
                '</div>';
            });
            list.innerHTML = html;
        }

        function gpDoIncassiAction(id, action) {
            fetch(GP_INCASSI.ajaxUrl, {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'action=gp_action_booking&booking_id=' + id + '&gp_action=' + action + '&nonce=' + GP_INCASSI.nonce
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    gpLoadIncassi();
                } else {
                    alert(data.data || 'Errore');
                }
            })
            .catch(() => alert('Errore'));
        }

        // Delega click sui bottoni (event delegation)
        document.addEventListener('click', function(e) {
            var btn = e.target.closest('.gp-incassi-btn[data-id]');
            if (btn) {
                e.preventDefault();
                var id = parseInt(btn.getAttribute('data-id'), 10);
                var action = btn.getAttribute('data-action');
                if (!isNaN(id) && action) gpDoIncassiAction(id, action);
                return;
            }
            // Bottone filtra
            if (e.target.id === 'gp-incassi-btn') {
                e.preventDefault();
                gpLoadIncassi();
            }
        });

        // Carica all'avvio
        gpLoadIncassi();
        </script>
        <?php
        return ob_get_clean();
    }
}

