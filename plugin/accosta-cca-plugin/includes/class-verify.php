<?php
/**
 * Pagina verifica prenotazione tramite QR code
 * Shortcode: [verifica_prenotazione]
 * Supporto multilingua: IT/EN/FR/ES
 */

if (!defined('ABSPATH')) exit;

class GP_Verify {

    /**
     * Registra lo shortcode
     */
    public function __construct() {
        add_shortcode('verifica_prenotazione', array($this, 'render_verify_page'));
    }

    /**
     * Renderizza la pagina di verifica prenotazione
     */
    public function render_verify_page($atts) {
        wp_enqueue_script('gp-barcode', GP_PLUGIN_URL . 'assets/js/barcode.js', [], filemtime(GP_PLUGIN_DIR . 'assets/js/barcode.js'), true);
        wp_add_inline_script('gp-barcode', 'window.GP_BARCODE_PATTERNS=' . file_get_contents(GP_PLUGIN_DIR . 'assets/barcode-code39.json') . ';', 'before');
        // Determina la lingua (default 'it')
        $lang = isset($_GET['lang']) && is_string($_GET['lang']) ? sanitize_text_field(wp_unslash($_GET['lang'])) : 'it';
        if (!in_array($lang, array('it', 'en', 'fr', 'es'))) {
            $lang = 'it';
        }
        $t = GP_i18n::get($lang);

        // Controlla se admin logged-in
        $is_admin = is_user_logged_in() && current_user_can('manage_options');
        $verify_nonce = wp_create_nonce('gp_admin_nonce');

        // Traduzioni per JS
        $translations = array(
            'title'           => $t['verify_title'],
            'subtitle'        => $t['verify_subtitle'],
            'placeholder'     => $t['verify_placeholder'],
            'btn'             => $t['verify_btn'],
            'info'            => $t['verify_info'],
            'loading'         => $t['verify_loading'],
            'error'           => $t['verify_error'],
            'error_sub'       => $t['verify_error_sub'],
            'status_label'    => $t['verify_status_label'],
            'qr_sub'          => $t['verify_qr_sub'],
            'alert_code'      => __('Inserisci il codice prenotazione', 'gp-prenotazioni'),
            'status_confirmed'=> $t['status_confirmed'],
            'status_cancelled'=> $t['status_cancelled'],
            'status_pending'  => $t['status_pending'],
            'status_checkin'  => $t['status_checkin'],
            'status_pagato'   => $t['status_pagato'],
            'parking_hourly'  => $t['parking_hourly'],
            'parking_daily'   => $t['parking_daily'],
            'vehicle_moto'    => $t['vehicle_moto'],
            'vehicle_auto'    => $t['vehicle_auto'],
            'vehicle_large'   => $t['vehicle_large'],
            'vehicle_piccola' => GP_i18n::t('vehicle_piccola', $lang),
            'vehicle_grande' => GP_i18n::t('vehicle_grande', $lang),
            'vehicle_lusso' => GP_i18n::t('vehicle_lusso', $lang),
            'vehicle_personalizzato' => GP_i18n::t('vehicle_personalizzato', $lang),
            'gp_verify_plate_and_model_label' => $t['email_plate_and_model'],
            'action_checkin'  => $t['action_checkin'],
            'action_pagato'   => $t['action_pagato'],
            'action_uncheckin'=> $t['action_uncheckin'],
            'success_updated' => $t['success_updated'],
            'error_update'    => $t['error_update'],
            'admin_actions'   => $t['admin_actions'],
            'no_actions'      => $t['no_actions'],
        );

        $translations['_hours_text'] = GP_Hours::text($lang);

        // Passa flag admin e nonce al JS (solo se admin)
        $translations['_is_admin'] = $is_admin ? '1' : '0';
        if ($is_admin) {
            $translations['_nonce'] = $verify_nonce;
        } else {
            $translations['_nonce'] = '';
        }

        ob_start();
        ?>
        <!-- GP_Verify OK -->
        <div id="gp-verify-container" style="max-width:600px;margin:40px auto;padding:0 20px;">
            <!-- FORM RICERCA -->
            <div id="gp-search-form" style="background:#fff;border-radius:8px;padding:30px;box-shadow:0 2px 8px rgba(0,0,0,0.1);">
                <h2 style="margin:0 0 8px;color:#333;font-size:20px;text-align:center;" data-i18n="gp_verify_title"></h2>
                <p style="margin:0 0 24px;color:#666;font-size:14px;text-align:center;" data-i18n="gp_verify_subtitle"></p>
                
                <div style="display:flex;gap:10px;margin-bottom:16px;">
                    <input type="text" id="gpVerifyCode" 
                        style="flex:1;padding:12px;border:1px solid #ddd;border-radius:4px;font-size:14px;letter-spacing:1px;" 
                        data-i18n-ph="gp_verify_placeholder" />
                    <button id="gpVerifyBtn" onclick="gpVerifyCheck()" 
                        style="padding:12px 24px;background:#AA574E;color:#fff;border:none;border-radius:4px;font-size:14px;cursor:pointer;font-weight:600;" 
                        data-i18n="gp_verify_btn"></button>
                </div>
                
                <p style="margin:0;color:#999;font-size:12px;text-align:center;" data-i18n="gp_verify_info"></p>
            </div>

            <!-- RISULTATO RICERCA -->
            <div id="gp-verify-result" style="display:none;background:#fff;border-radius:8px;padding:30px;box-shadow:0 2px 8px rgba(0,0,0,0.1);margin-top:20px;">
                <div id="gp-loading" style="display:none;text-align:center;padding:40px;">
                    <div style="border:3px solid #f0f0f0;border-top:3px solid #AA574E;border-radius:50%;width:40px;height:40px;animation:gp-spin 1s linear infinite;margin:0 auto 16px;"></div>
                    <p style="color:#666;font-size:14px;" data-i18n="gp_verify_loading"></p>
                </div>

                <div id="gp-error" style="display:none;text-align:center;padding:20px;">
                    <p style="color:#dc3545;font-size:16px;margin:0 0 8px;" data-i18n="gp_verify_error"></p>
                    <p style="color:#999;font-size:13px;margin:0;" data-i18n="gp_verify_error_sub"></p>
                </div>

                <div id="gp-booking-details" style="display:none;">
                    <div id="gpVerifyHours" hidden style="padding:14px;margin:16px 0;background:#fff7e5;color:#603d0c;border:1px solid #a66512;border-radius:6px;" role="status"></div>
                    <div style="background:#fdf9f3;border:2px dashed #E4BE86;border-radius:8px;padding:16px;text-align:center;margin-bottom:20px;">
                        <p style="margin:0 0 4px;color:#666;font-size:12px;" data-i18n="gp_verify_code_label">Codice prenotazione</p>
                        <p style="margin:0;font-size:22px;font-weight:700;color:#AA574E;letter-spacing:1px;overflow-wrap:anywhere;word-break:break-word;" id="gpResultCode"></p>
                    </div>

                    <div style="text-align:center;margin-bottom:20px;">
                        <p style="margin:0 0 8px;color:#666;font-size:13px;" data-i18n="gp_verify_status_label"></p>
                        <span id="gpResultStatus" style="display:inline-block;padding:6px 16px;border-radius:4px;font-size:13px;font-weight:600;"></span>
                    </div>

                    <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:20px;">
                        <tr>
                            <td style="padding:10px 0;border-bottom:1px solid #eee;color:#555;" data-i18n="gp_verify_parking_label">Tipo parcheggio</td>
                            <td style="padding:10px 0;border-bottom:1px solid #eee;color:#333;" id="gpResultParking"></td>
                        </tr>

                        <tr>
                            <td style="padding:10px 0;border-bottom:1px solid #eee;color:#555;" data-i18n="gp_verify_dates_label">Date</td>
                            <td style="padding:10px 0;border-bottom:1px solid #eee;color:#333;" id="gpResultDates"></td>
                        </tr>
                        <tr>
                            <td style="padding:10px 0;border-bottom:1px solid #eee;color:#555;" data-i18n="gp_verify_customer_label">Cliente</td>
                            <td style="padding:10px 0;border-bottom:1px solid #eee;color:#333;" id="gpResultName"></td>
                        </tr>
                        <tr>
                            <td style="padding:10px 0;border-bottom:1px solid #eee;color:#555;" data-i18n="gp_verify_plate_and_model_label">Modello e Targa</td>
                            <td style="padding:10px 0;border-bottom:1px solid #eee;color:#333;" id="gpResultPlateAndModel"></td>
                        </tr>
                        <tr>
                            <td style="padding:10px 0;color:#555;" data-i18n="gp_verify_total_label">Totale</td>
                            <td style="padding:10px 0;color:#AA574E;font-weight:700;font-size:16px;" id="gpResultPrice"></td>
                        </tr>
                        <tr>
                            <td colspan="2" style="padding:6px 0 0;color:#777;font-size:12px;" id="gpResultPriceDetails"></td>
                        </tr>
                    </table>

                    <div style="text-align:center;margin:20px 0 0;padding-top:20px;border-top:2px solid #f0f0f0;">
                        <div id="gpResultQR" aria-label="Codice a barre" style="max-width:100%;margin:0 auto;"></div>
                        <p style="margin:8px 0 0;color:#999;font-size:11px;" data-i18n="gp_verify_qr_sub"></p>
                    </div>

                    <!-- CANCEL TEXT -->
                    <p id="gpVerifyCancelText" style="margin:12px 0 0;color:#AA574E;font-size:13px;font-weight:600;text-align:center;"></p>

                    <!-- SEZIONE AZIONI ADMIN -->
                    <div id="gp-admin-actions" style="display:none;margin-top:20px;padding-top:20px;border-top:2px solid #f0f0f1;"></div>
                </div>
            </div>

            <style>
                @keyframes gp-spin {
                    0% { transform: rotate(0deg); }
                    100% { transform: rotate(360deg); }
                }
            </style>
        </div>

        <script>
        // Traduzioni passate dal PHP
        var GP_VERIFY_TRANS = <?php echo json_encode($translations); ?>;

        function gpTranslateUI() {
            // Traduci testi HTML
            document.querySelectorAll('[data-i18n]').forEach(function(el) {
                var key = el.getAttribute('data-i18n');
                if (GP_VERIFY_TRANS[key]) {
                    el.textContent = GP_VERIFY_TRANS[key];
                }
            });
            // Traduci placeholder
            document.querySelectorAll('[data-i18n-ph]').forEach(function(el) {
                var key = el.getAttribute('data-i18n-ph');
                if (GP_VERIFY_TRANS[key]) {
                    el.placeholder = GP_VERIFY_TRANS[key];
                }
            });
        }

        function gpVerifyCheck() {
            const code = document.getElementById('gpVerifyCode').value.trim();
            if (!code) {
                alert(GP_VERIFY_TRANS['alert_code']);
                return;
            }

            // Traduci UI prima di mostrare
            gpTranslateUI();

            // Mostra risultato e loading
            document.getElementById('gp-search-form').style.display = 'none';
            document.getElementById('gp-verify-result').style.display = 'block';
            document.getElementById('gp-loading').style.display = 'block';
            document.getElementById('gp-error').style.display = 'none';
            document.getElementById('gp-booking-details').style.display = 'none';

            // Cerca tramite AJAX
            fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'action=gp_verify_booking&gp_code=' + encodeURIComponent(code) + '&_gp_nonce=' + (GP_VERIFY_TRANS['_nonce'] || '')
            })
            .then(response => response.json())
            .then(data => {
                document.getElementById('gp-loading').style.display = 'none';
                
                if (data.success && data.data) {
                    gpShowBooking(data.data);
                } else {
                    document.getElementById('gp-error').style.display = 'block';
                }
            })
            .catch(error => {
                document.getElementById('gp-loading').style.display = 'none';
                document.getElementById('gp-error').style.display = 'block';
                console.error('GP Verify Error:', error);
            });
        }

        function gpShowBooking(booking) {
            // Codice
            document.getElementById('gpResultCode').textContent = booking.code;

            const hoursBox=document.getElementById('gpVerifyHours');
            const warnings=booking.hours_warning || [], hoursText=GP_VERIFY_TRANS['_hours_text'];
            hoursBox.replaceChildren();hoursBox.hidden=!warnings.length;
            if (warnings.length) {
                const title=document.createElement('strong');title.textContent=hoursText.title;hoursBox.appendChild(title);
                warnings.forEach(w=>{
                    const p=document.createElement('p');p.textContent=hoursText[w.event]+': '+w.date.slice(8,10)+'/'+w.date.slice(5,7)+'/'+w.date.slice(0,4)+' '+w.time+'.';hoursBox.appendChild(p);
                });
                [...new Set(warnings.map(w=>hoursText[w.reason]))].forEach(reason=>{
                    const p=document.createElement('p');p.textContent=reason;hoursBox.appendChild(p);
                });
                const note=document.createElement('p');note.textContent=hoursText.notice;hoursBox.appendChild(note);
            }

            // Stato
            const statusEl = document.getElementById('gpResultStatus');
            const statusLabels = {
                'confermata': GP_VERIFY_TRANS['status_confirmed'],
                'cancellata': GP_VERIFY_TRANS['status_cancelled'],
                'in_attesa': GP_VERIFY_TRANS['status_pending']
            };
            const statusColors = {
                'confermata': 'background:#d4edda;color:#155724',
                'cancellata': 'background:#f8d7da;color:#721c24',
                'in_attesa': 'background:#fff3cd;color:#856404'
            };
            const status = booking.status || 'confermata';
            statusEl.textContent = status==='confermata' && warnings.length ? hoursText.received : (statusLabels[status] || status);
            statusEl.style.cssText = statusColors[status] || '';

            // Tipo parcheggio
            const parkingLabels = {'hourly': GP_VERIFY_TRANS['parking_hourly'], 'daily': GP_VERIFY_TRANS['parking_daily']};
            document.getElementById('gpResultParking').textContent = parkingLabels[booking.parking_type] || booking.parking_type;

            // Date parsing (evita UTC shift)
            const dateIn = booking.date_in && booking.date_in !== '0000-00-00' ? (() => { var p=booking.date_in.split('-').map(Number); return new Date(p[0],p[1]-1,p[2]).toLocaleDateString('it-IT'); })() : 'N/D';
            const timeIn = booking.time_in ? booking.time_in.substring(0,5) : '';
            const dateOut = booking.date_out && booking.date_out !== '0000-00-00' ? (() => { var p=booking.date_out.split('-').map(Number); return new Date(p[0],p[1]-1,p[2]).toLocaleDateString('it-IT'); })() : 'N/D';
            const timeOut = booking.time_out ? booking.time_out.substring(0,5) : '';
            document.getElementById('gpResultDates').textContent = dateIn + ' ' + timeIn + ' → ' + dateOut + ' ' + timeOut;

            // Cliente
            document.getElementById('gpResultName').textContent = booking.name || 'N/D';

            // Modello e Targa combinati
            const vehicleLabels = {'moto': GP_VERIFY_TRANS['vehicle_moto'], 'auto': GP_VERIFY_TRANS['vehicle_auto'], 'large': GP_VERIFY_TRANS['vehicle_large'], 'piccola': GP_VERIFY_TRANS['vehicle_piccola'], 'grande': GP_VERIFY_TRANS['vehicle_grande'], 'lusso': GP_VERIFY_TRANS['vehicle_lusso'], 'personalizzato': GP_VERIFY_TRANS['vehicle_personalizzato']};
            document.getElementById('gpResultPlateAndModel').textContent =
                (booking.vehicle_type ? vehicleLabels[booking.vehicle_type] || booking.vehicle_type : '') + ' - ' + (booking.plate || 'N/D');

            // Prezzo
            const price = booking.price ? '€ ' + parseFloat(booking.price).toFixed(2).replace('.', ',') : 'N/D';
            document.getElementById('gpResultPrice').textContent = price;
            if (booking.price_details) {
                document.getElementById('gpResultPriceDetails').textContent = booking.price_details;
            }

            // QR Code
            const verifyUrl = <?php echo wp_json_encode(home_url('/prenotazione/')); ?> + '?code=' + encodeURIComponent(booking.code) + '&lang=' + encodeURIComponent(booking.language || 'it');
            const qrTarget = document.getElementById('gpResultQR');
            qrTarget.replaceChildren();
            const renderQR = () => { if (window.GPBarcode) window.GPBarcode(qrTarget, booking.code); };
            if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', renderQR, {once:true});
            else renderQR();

            const contact = <?php echo wp_json_encode(AC_Brand::public_values(), JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>;
            const target = document.getElementById('gpVerifyCancelText');target.replaceChildren();
            target.textContent = booking.language === 'en' ? 'Contact us to modify or cancel your booking. ' : 'Contattaci per modificare o annullare la prenotazione. ';
            if (contact.contact_url) {
                const link=document.createElement('a');link.textContent=booking.language==='en'?'Contact us':'Contattaci';
                link.href=contact.contact_url+(contact.is_whatsapp?'?text=':'?body=')+encodeURIComponent('Booking: '+booking.code);target.appendChild(link);
            }

            // Mostra dettagli
            document.getElementById('gp-booking-details').style.display = 'block';

            // Se admin, mostra i bottoni
            if (GP_VERIFY_TRANS['_is_admin'] === '1') {
                gpShowAdminActions(booking.status);
            }
        }

        function gpShowAdminActions(status) {
            const container = document.getElementById('gp-admin-actions');
            container.style.display = 'block';
            container.innerHTML = '<h4 style="margin:0 0 12px;color:#333;font-size:16px;">' + GP_VERIFY_TRANS['admin_actions'] + '</h4>';

            if (status === 'confermata') {
                container.innerHTML += '<button data-action="checkin" style="width:100%;padding:14px;background:#00a32a;color:#fff;border:none;border-radius:6px;font-size:16px;font-weight:600;cursor:pointer;margin-bottom:8px;">' + GP_VERIFY_TRANS['action_checkin'] + '</button>';
            } else if (status === 'checkin') {
                container.innerHTML += '<button data-action="pagato" style="width:100%;padding:14px;background:#2271b1;color:#fff;border:none;border-radius:6px;font-size:16px;font-weight:600;cursor:pointer;margin-bottom:8px;">' + GP_VERIFY_TRANS['action_pagato'] + '</button>';
                container.innerHTML += '<button data-action="uncheckin" style="width:100%;padding:14px;background:#dc3545;color:#fff;border:none;border-radius:6px;font-size:14px;font-weight:600;cursor:pointer;">' + GP_VERIFY_TRANS['action_uncheckin'] + '</button>';
            } else if (status === 'pagato') {
                container.innerHTML += '<p style="color:#999;font-size:14px;text-align:center;margin:0;">' + GP_VERIFY_TRANS['no_actions'] + '</p>';
            } else {
                container.style.display = 'none';
            }
        }

        function gpDoAction(action) {
            const code = document.getElementById('gpResultCode').textContent;
            if (!code) return;

            // Cerca ID dal codice
            fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'action=gp_verify_booking&gp_code=' + encodeURIComponent(code) + '&_gp_nonce=' + GP_VERIFY_TRANS['_nonce']
            })
            .then(r => r.json())
            .then(data => {
                if (!data.success || !data.data) {
                    alert(GP_VERIFY_TRANS['error_update']);
                    return;
                }
                const bookingId = data.data.id;
                return fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: 'action=gp_action_booking&booking_id=' + bookingId + '&gp_action=' + action + '&nonce=' + GP_VERIFY_TRANS['_nonce']
                });
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    alert(GP_VERIFY_TRANS['success_updated']);
                    gpShowAdminActions(data.status);
                    // Aggiorna badge stato
                    const statusEl = document.getElementById('gpResultStatus');
                    const statusLabels = {
                        'checkin': GP_VERIFY_TRANS['status_checkin'],
                        'pagato': GP_VERIFY_TRANS['status_pagato'],
                        'confermata': GP_VERIFY_TRANS['status_confirmed']
                    };
                    const statusColors = {
                        'checkin': 'background:#fff3cd;color:#856404',
                        'pagato': 'background:#d4edda;color:#155724',
                        'confermata': 'background:#d4edda;color:#155724'
                    };
                    statusEl.textContent = statusLabels[data.status] || data.status;
                    statusEl.style.cssText = statusColors[data.status] || '';
                } else {
                    alert(data.data || GP_VERIFY_TRANS['error_update']);
                }
            })
            .catch(err => { console.error(err); alert(GP_VERIFY_TRANS['error_update']); });
        }

        // Cerca anche da URL ?code=XXX
        function gpCheckUrlParam() {
            const params = new URLSearchParams(window.location.search);
            const code = params.get('code');
            if (code) {
                document.getElementById('gpVerifyCode').value = code;
                gpVerifyCheck();
            }
        }

        // Inizializza traduzioni UI
        gpTranslateUI();

        // Delega click sui bottoni admin (evita inline onclick)
        document.addEventListener('click', function(e) {
            var btn = e.target.closest('[data-action]');
            if (btn) {
                e.preventDefault();
                gpDoAction(btn.getAttribute('data-action'));
            }
        });

        // Avvia verifica se presente ?code= nell'URL
        gpCheckUrlParam();
        </script>
        <?php
        return AC_Brand::render(ob_get_clean());
    }
}

// Registra shortcode

