<?php
/**
 * Gestione Richiesta Preventivo Noleggio (IT/EN unificato)
 */

if (!defined('ABSPATH')) exit;

class GP_Rental_Request {
    public function __construct() {
        add_shortcode('custom_rental_request', array($this, 'render_form'));
        add_shortcode('en_custom_rental_request', array($this, 'render_en_form'));
        add_action('wp_ajax_gp_send_rental_request', array($this, 'handle_send'));
        add_action('wp_ajax_nopriv_gp_send_rental_request', array($this, 'handle_send'));
        add_action('wp_ajax_gp_send_rental_request_en', array($this, 'handle_send_en'));
        add_action('wp_ajax_nopriv_gp_send_rental_request_en', array($this, 'handle_send_en'));
        // Hook specifici per lingua (chiamati dal frontend JS)
        add_action('wp_ajax_gp_send_rental_request_it', array($this, 'handle_send'));
        add_action('wp_ajax_nopriv_gp_send_rental_request_it', array($this, 'handle_send'));
    }

    /**
     * Configurazioni per le due lingue.
     * Solo le stringhe differiscono; la struttura è identica.
     */
    private static function get_lang_config($lang) {
        $base = array(
            'suffix'   => $lang === 'en' ? 'en' : 'it',
            'css_class'=> "gp-rental-wrapper-{$lang}",
            'nonce'    => "gp_rental_nonce_{$lang}",
            'action'   => "gp_send_rental_request_{$lang}",
            'privacy'  => $lang === 'en' ? '/en-privacy-policy/' : '/privacy-policy/',
        );

        if ($lang === 'it') {
            return array_merge($base, array(
                'title'            => 'Richiedi il tuo preventivo',
                'vehicle_label'    => 'Gruppo Veicolo',
                'vehicle_placeholder' => 'Seleziona gruppo',
                'period_label'     => 'Periodo di noleggio',
                'start_label'      => 'Partenza',
                'end_label'        => 'Ritorno',
                'services_label'   => 'Servizi',
                'services'         => array(
                    'eprd' => array(
                        'label' => 'Esonero penalità risarcitoria danni (EPRD)',
                        'tooltip_title' => 'EPRD — Esonero Penalità Risarcitoria Danni',
                        'tooltip' => 'Acquistando il pacchetto EPRD, il cliente azzera la franchigia in caso di danno al veicolo.',
                    ),
                    'eprdf' => array(
                        'label' => 'Esonero penalità risarcitoria danni e furto (EPRDF)',
                        'tooltip_title' => 'EPRDF — Esonero Penalità Risarcitoria Danni e Furto',
                        'tooltip' => 'Acquistando il pacchetto EPRDF, il cliente azzera la franchigia in caso di danno e/o furto parziale o totale del veicolo.',
                    ),
                    'secondo_guidatore' => array('label' => 'Secondo guidatore', 'tooltip' => null),
                    'presa_riconsegna' => array(
                        'label' => 'Servizio presa/riconsegna',
                        'tooltip_title' => 'Pick-up/Drop-off Service',
                        'tooltip' => 'Il servizio di consegna e ritiro del veicolo presso la location da voi scelta. In caso di selezione, specificare le necessità nel box Dicci di più.',
                    ),
                ),
                'notes_label'   => 'Dicci di più',
                'notes_placeholder' => 'Richieste speciali, informazioni aggiuntive, ecc.',
                'name_label'    => 'Nome',
                'name_placeholder' => 'Nome',
                'phone_label'   => 'Cellulare',
                'phone_placeholder' => 'Numero (per risposte rapide)',
                'privacy_label' => 'Ho letto e accetto la',
                'privacy_link'  => 'Privacy Policy',
                'submit_label'  => 'Conferma',
                'success_title' => 'Richiesta Inviata!',
                'success_msg'   => 'Grazie per aver richiesto un preventivo, riceverai un\'email di conferma e a breve il nostro team ti ricontatterà con le informazioni richieste.',
                'new_request'   => 'Nuova richiesta',
                'optional'      => '(opzionale)',
                'info_title'    => 'Informazioni Importanti',
                'accordion_title' => 'Informazioni utili',
                'info_items'    => array(
                    array('title' => 'Carta di credito obbligatoria', 'content' => 'È necessario fornire una <strong>carta di credito</strong> (debito e prepagate non sono idonee) per il blocco cauzionale tramite pre-autorizzazione di un importo pari a <strong>500,00€</strong>. La carta di credito deve essere intestata alla Prima Guida del noleggio. Accettiamo i circuiti principali tra cui Visa, Mastercard e American Express.'),
                    array('title' => 'Policy franchigie', 'content' => 'In caso di <strong>danno o furto</strong> della vettura il cliente è tenuto a pagare una franchigia <strong>a partire da 900,00€</strong>. Gli esoneri penalità risarcitoria sono dei servizi aggiuntivi a basso costo giornaliero che coprono interamente le franchigie, <strong>azzerandole</strong>.'),
                    array('title' => 'Pneumatici e cristalli', 'content' => 'In caso di danno a <strong>pneumatici e cristalli</strong>, il cliente è tenuto a pagare per la riparazione e/o sostituzione degli stessi.'),
                    array('title' => 'Riconsegna della vettura', 'content' => 'Le vetture vanno riconsegnate <strong>pulite</strong> e con lo <strong>stesso quantitativo di carburante o carica residua</strong> con cui vengono affidate al cliente. L\'orario di riconsegna coincide con quello di presa in carico del veicolo da parte del cliente, con un\'ora di tolleranza aggiuntiva.'),
                    array('title' => 'Scrivici', 'content' => 'Per informazioni utilizza i recapiti della struttura.'),
                ),
                'vehicle_groups' => array(
                    'C' => 'Gruppo C — Lancia Y, Fiat Pandina o similare',
                    'D' => 'Gruppo D — Fiat 600, Fiat 500X o similare',
                    'E' => 'Gruppo E — Peugeot 308SW, Opel Frontera o similare',
                    'F' => 'Gruppo F — Peugeot 3008, Citroen C5 o similare',
                    'H' => 'Gruppo H — Alfa Romeo Stelvio, Peugeot 5008 o similare',
                ),
                'month_names'   => array('Gennaio','Febbraio','Marzo','Aprile','Maggio','Giugno','Luglio','Agosto','Settembre','Ottobre','Novembre','Dicembre'),
                'day_names'     => array('Lu','Ma','Me','Gi','Ve','Sa','Do'),
                'duration_prefix' => 'Durata: %s gg',
                'later_date_msg' => 'Seleziona una data successiva',
                // Email / handler
                'email_subject_admin' => '[{{accosta_name}}] Nuova richiesta preventivo noleggio',
                'email_subject_client' => '[{{accosta_name}}] Conferma richiesta preventivo noleggio',
                'email_msg_admin' => "NUOVA RICHIESTA PREVENTIVO NOLEGGIO\n\n",
                'email_vg_label' => "Gruppo Veicolo: ",
                'email_dates_label' => "Date: ",
                'email_dur_label' => "Durata: %s gg\n",
                'email_svcs_label' => "Servizi: ",
                'email_notes_label' => "Note: ",
                'email_name_label' => "Nome: ",
                'email_email_label' => "Email: ",
                'email_phone_label' => "Telefono: ",
                'email_greeting' => 'Ciao %s,',
                'email_received_msg' => 'Abbiamo ricevuto la tua richiesta di preventivo per un noleggio. Di seguito il riepilogo dei dati inseriti:',
                'email_reply_msg' => 'Ti risponderemo al più presto. Per qualsiasi altra info siamo disponibili tramite',
                'email_footer_it' => "Cordiali saluti,<br>{{accosta_name}}",
                'email_footer_en' => "Kind regards,<br>{{accosta_name}}",
                'email_msg_client' => "Gentile %s,\n\nabbiamo ricevuto la sua richiesta di preventivo per il noleggio del veicolo.\nIl nostro team la ricontatterà al più presto.\n\nDettagli della richiesta:\n",
                'email_msg_client2' => "\nRiceverà un'email di conferma definitiva non appena avremo elaborato il preventivo.\n\nCordiali saluti,\n{{accosta_name}}\n",
                'email_svc_label' => "- Servizi: ",
                'email_note_label' => "- Note: ",
                'success_msg_handler' => 'Richiesta inviata con successo.',
                'error_security' => 'Errore di sicurezza.',
                'error_email' => 'Email non valida.',
                'error_submit' => 'Errore nell\'invio. Riprova.',
                'date_error_msg' => 'Seleziona il periodo di noleggio prima di continuare.',
                'error_conn' => 'Errore di connessione. Riprova.',
                // JS labels
                'js_duration_label' => 'Durata: ',
            ));
        }

        // EN
        return array_merge($base, array(
            'title'            => 'Request your quote',
            'vehicle_label'    => 'Vehicle Group',
            'vehicle_placeholder' => 'Select group',
            'period_label'     => 'Hire Period',
            'start_label'      => 'Pick-up',
            'end_label'        => 'Return',
            'services_label'   => 'Services',
            'services'         => array(
                'eprd' => array(
                    'label' => 'Excess waiver for damage (EPRD)',
                    'tooltip_title' => 'EPRD — Excess Waiver for Damage',
                    'tooltip' => 'By purchasing the EPRD package, the customer eliminates the excess in case of damage to the vehicle.',
                ),
                'eprdf' => array(
                    'label' => 'Excess waiver for damage and theft (EPRDF)',
                    'tooltip_title' => 'EPRDF — Excess Waiver for Damage and Theft',
                    'tooltip' => 'By purchasing the EPRDF package, the customer eliminates the excess in case of damage and/or partial or total theft of the vehicle.',
                ),
                'secondo_guidatore' => array('label' => 'Additional driver', 'tooltip' => null),
                'presa_riconsegna' => array(
                    'label' => 'Pick-up/drop-off service',
                    'tooltip_title' => 'Pick-up/Drop-off Service',
                    'tooltip' => 'The vehicle delivery and collection service at your chosen location. If selected, please specify your needs in the "Tell us more" box.',
                ),
            ),
            'notes_label'   => 'Tell us more',
            'notes_placeholder' => 'Special requests, additional information, etc.',
            'name_label'    => 'Name',
            'name_placeholder' => 'Name',
            'phone_label'   => 'Phone',
            'phone_placeholder' => 'Number (for quick responses)',
            'privacy_label' => 'I have read and accept the',
            'privacy_link'  => 'Privacy Policy',
            'submit_label'  => 'Submit',
            'success_title' => 'Request Sent!',
            'success_msg'   => 'Thank you for requesting a quote, you will receive a confirmation email and our team will contact you shortly with the requested information.',
            'new_request'   => 'New request',
            'optional'      => '(optional)',
            'info_title'    => 'Important Information',
            'accordion_title' => 'Useful information',
            'info_items'    => array(
                array('title' => 'Credit card required', 'content' => 'A <strong>credit card</strong> is required (debit and prepaid cards are not accepted) for the security deposit via pre-authorization of an amount of <strong>€500.00</strong>. The credit card must be in the name of the primary driver. We accept the main circuits including Visa, Mastercard and American Express.'),
                array('title' => 'Excess policy', 'content' => 'In case of <strong>damage or theft</strong> of the vehicle, the customer is required to pay an excess <strong>starting from €900.00</strong>. We offer additional excess waiver services at a low daily cost that fully cover the excess, <strong>eliminating it</strong>.'),
                array('title' => 'Tires and glass', 'content' => 'In case of damage to <strong>tires and glass</strong>, the customer is required to pay for repair and/or replacement.'),
                array('title' => 'Vehicle return', 'content' => 'Vehicles must be returned <strong>clean</strong> and with the <strong>same amount of fuel or residual charge</strong> as when provided to the customer. The return time coincides with the pick-up time, with an additional one-hour tolerance.'),
                array('title' => 'Contact us', 'content' => 'Please contact the facility using its contact details.'),
            ),
            'vehicle_groups' => array(
                'C' => 'Group C — Lancia Y, Fiat Pandina or similar',
                'D' => 'Group D — Fiat 600, Fiat 500X or similar',
                'E' => 'Group E — Peugeot 308SW, Opel Frontera or similar',
                'F' => 'Group F — Peugeot 3008, Citroen C5 or similar',
                'H' => 'Group H — Alfa Romeo Stelvio, Peugeot 5008 or similar',
            ),
            'month_names'   => array('January','February','March','April','May','June','July','August','September','October','November','December'),
            'day_names'     => array('Mo','Tu','We','Th','Fr','Sa','Su'),
            'duration_prefix' => 'Duration: %s day%Se',
            'later_date_msg' => 'Select a later date',
            // Email / handler
            'email_subject_admin' => '[{{accosta_name}}] New car hire quote request',
            'email_subject_client' => '[{{accosta_name}}] Car hire quote request confirmation',
            'email_greeting' => 'Hi %s,',
            'email_received_msg' => 'We have received your quote request for a rental. Here is a summary of the details you entered:',
            'email_reply_msg' => 'We will get back to you as soon as possible. For any other info we are available via',
            'email_footer' => 'Kind regards,\n{{accosta_name}}',
            'email_msg_admin' => "NEW CAR HIRE QUOTE REQUEST\n\n",
            'email_vg_label' => "Vehicle Group: ",
            'email_dates_label' => "Dates: ",
            'email_dur_label' => "Duration: %s day(s)\n",
            'email_svcs_label' => "Services: ",
            'email_notes_label' => "Notes: ",
            'email_name_label' => "Name: ",
            'email_email_label' => "Email: ",
            'email_phone_label' => "Phone: ",
            'email_msg_client' => "Dear %s,\n\nWe have received your quote request for vehicle hire.\nOur team will contact you as soon as possible.\n\nRequest details:\n",
            'email_msg_client2' => "\nYou will receive a final confirmation email once we have processed the quote.\n\nKind regards,\n{{accosta_name}}\n",
            'email_svc_label' => "- Services: ",
            'email_note_label' => "- Notes: ",
            'success_msg_handler' => 'Request sent successfully.',
            'error_security' => 'Security error.',
            'error_email' => 'Invalid email.',
            'error_submit' => 'An error occurred. Please try again.',
            'date_error_msg' => 'Please select the rental period before continuing.',
            'error_conn' => 'An error occurred. Please try again.',
            // JS labels
            'js_duration_label' => 'Duration: ',
        ));
    }

    /**
     * Renderizza il form per la lingua data.
     */
    private function render_rental_form($lang) {
        $c = self::get_lang_config($lang);
        $s = $c['suffix'];

        ob_start();
        ?>
<div class="gp-rental-wrapper <?php echo esc_attr($c['css_class']); ?>" id="gpRentalWrapper<?php echo ucfirst($s); ?>">
    <div class="gp-rental-container">
        <h2 class="gp-rental-title"><?php echo esc_html($c['title']); ?></h2>

        <div class="gp-rental-layout">
            <div class="gp-rental-form-col">
                <form id="gpRentalForm<?php echo ucfirst($s); ?>" onsubmit="return false;">
                    <input type="hidden" name="_gp_nonce" value="<?php echo wp_create_nonce($c['nonce']); ?>">

                    <div class="gp-rental-field">
                        <label for="gpVehicleGroup<?php echo ucfirst($s); ?>"><?php echo esc_html($c['vehicle_label']); ?></label>
                        <select id="gpVehicleGroup<?php echo ucfirst($s); ?>" name="vehicle_group" required>
                            <option value=""><?php echo esc_html($c['vehicle_placeholder']); ?></option>
                            <?php foreach ($c['vehicle_groups'] as $key => $label): ?>
                            <option value="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="gp-rental-field">
                        <label><?php echo esc_html($c['period_label']); ?></label>
                        <input type="hidden" id="gpDateIn<?php echo ucfirst($s); ?>" name="date_in" value="">
                        <input type="hidden" id="gpDateOut<?php echo ucfirst($s); ?>" name="date_out" value="">
                        <div class="gp-rental-calendar-box gp-calendar-clickable" role="button" tabindex="0" aria-label="<?php echo esc_attr($c['period_label']); ?>" id="gpCalendarBox<?php echo ucfirst($s); ?>">
                            <div class="gp-calendar-selection">
                                <span id="gpCalStart<?php echo ucfirst($s); ?>"><?php echo esc_html($c['start_label']); ?></span>
                                <span class="gp-cal-arrow">→</span>
                                <span id="gpCalEnd<?php echo ucfirst($s); ?>"><?php echo esc_html($c['end_label']); ?></span>
                            </div>
                            <div class="gp-calendar-duration" id="gpDuration<?php echo ucfirst($s); ?>"></div>
                        </div>
                    </div>

                    <div class="gp-rental-field">
                        <div class="gp-rental-checks">
                            <?php foreach ($c['services'] as $svc_key => $svc): ?>
                            <div class="gp-rental-check">
                                <input type="checkbox" name="services[]" value="<?php echo esc_attr($svc_key); ?>">
                                <span class="gp-check-text"><?php echo esc_html($svc['label']); ?></span>
                                <?php if ($svc['tooltip']): ?>
                                <span class="gp-toolbox-btn" role="button" tabindex="0" aria-expanded="false" onclick="gpToggleToolbox<?php echo ucfirst($s); ?>('<?php echo esc_attr($svc_key); ?>', this)">?</span>
                                <div class="gp-toolbox-content" id="toolbox-<?php echo esc_attr($svc_key); ?>-<?php echo $s; ?>">
                                    <strong><?php echo esc_html($svc['tooltip_title']); ?></strong><br>
                                    <?php echo esc_html($svc['tooltip']); ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="gp-rental-field">
                        <label for="gpNotes<?php echo ucfirst($s); ?>"><?php echo esc_html($c['notes_label']); ?></label>
                        <textarea id="gpNotes<?php echo ucfirst($s); ?>" name="notes" rows="3" placeholder="<?php echo esc_attr($c['notes_placeholder']); ?>"></textarea>
                    </div>

                    <div class="gp-rental-row">
                        <div class="gp-rental-field gp-rental-field--half">
                            <label for="gpName<?php echo ucfirst($s); ?>"><?php echo esc_html($c['name_label']); ?></label>
                            <input type="text" id="gpName<?php echo ucfirst($s); ?>" name="name" placeholder="<?php echo esc_attr($c['name_placeholder']); ?>" required>
                        </div>
                        <div class="gp-rental-field gp-rental-field--half">
                            <label for="gpEmail<?php echo ucfirst($s); ?>"><?php echo esc_html($c['privacy_label'] === 'I have read and accept the' ? 'Email' : 'Email'); ?></label>
                            <input type="email" id="gpEmail<?php echo ucfirst($s); ?>" name="email" placeholder="Email" required>
                        </div>
                    </div>

                    <div class="gp-rental-field">
                        <label for="gpPhone<?php echo ucfirst($s); ?>"><?php echo esc_html($c['phone_label']); ?> <span class="gp-optional"><?php echo esc_html($c['optional']); ?></span></label>
                        <div class="gp-phone-wrapper">
                            <select id="gpCountryCode<?php echo ucfirst($s); ?>" name="country_code">
                                <option value="+39" selected>IT +39</option>
                                <option value="+33">FR +33</option>
                                <option value="+49">DE +49</option>
                                <option value="+44">GB +44</option>
                                <option value="+1">US +1</option>
                                <option value="custom"><?php echo esc_html($s === 'en' ? 'Other (enter prefix)' : 'Altro (scrivi prefisso)'); ?></option>
                            </select>
                            <input type="text" id="gpCustomCode<?php echo ucfirst($s); ?>" name="custom_country_code" value="+" placeholder="00" style="display:none; width:100%; max-width:120px;" maxlength="6">
                            <input type="tel" id="gpPhone<?php echo ucfirst($s); ?>" name="phone" placeholder="<?php echo esc_attr($c['phone_placeholder']); ?>">
                        </div>
                    </div>

                    <div class="gp-rental-field">
                        <div class="gp-rental-privacy-check">
                            <input type="checkbox" id="gpPrivacy<?php echo ucfirst($s); ?>" name="privacy" required>
                            <label for="gpPrivacy<?php echo ucfirst($s); ?>"><?php echo esc_html($c['privacy_label']); ?> <a href="<?php echo esc_url(home_url($c['privacy'])); ?>" target="_blank"><?php echo esc_html($c['privacy_link']); ?></a></label>
                        </div>
                    </div>

                    <div class="gp-rental-actions">
                        <button type="submit" class="gp-rental-btn-primary" id="gpSubmitBtn<?php echo ucfirst($s); ?>">
                            <span><?php echo esc_html($c['submit_label']); ?></span>
                            <span class="gp-spinner" style="display:none;">⏳</span>
                        </button>
                    </div>
                </form>

                <div class="gp-rental-success" id="gpSuccess<?php echo ucfirst($s); ?>" style="display:none;">
                    <div class="gp-success-icon">✓</div>
                    <h3 class="gp-success-title"><?php echo esc_html($c['success_title']); ?></h3>
                    <p><?php echo esc_html($c['success_msg']); ?></p>
                    <button class="gp-rental-btn-secondary" onclick="gpResetForm<?php echo ucfirst($s); ?>()"><?php echo esc_html($c['new_request']); ?></button>
                </div>
            </div>

            <div class="gp-rental-info-col">
                <div class="gp-rental-info-box">
                    <h3><?php echo esc_html($c['info_title']); ?></h3>
                    <ul class="gp-info-list">
                        <?php foreach ($c['info_items'] as $item): ?>
                        <li><?php echo $item['content']; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="gp-accordion-box">
                    <h3 class="gp-accordion-title"><?php echo esc_html($c['accordion_title']); ?></h3>
                    <?php foreach ($c['info_items'] as $item): ?>
                    <div class="gp-accordion-item">
                        <div class="gp-accordion-header" role="button" tabindex="0" aria-expanded="false" onclick="gpToggleAccordion<?php echo ucfirst($s); ?>(this)"><?php echo esc_html($item['title']); ?></div>
                        <div class="gp-accordion-content"><?php echo $item['content']; ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
<?php echo self::get_rental_css(); ?>
</style>

<script>
function formatDisplayDate<?php echo ucfirst($s);?>(dateStr) {
    if (!dateStr) return '';
    const parts = dateStr.split('-');
    return `${parts[2]}/${parts[1]}/${parts[0]}`;
}

function gpToggleToolbox<?php echo ucfirst($s);?>(id, checkbox) {
    const el = document.getElementById('toolbox-' + id + '-<?php echo $s; ?>');
    if (el) {
        const isVisible = el.classList.contains('visible');
        document.querySelectorAll('.gp-toolbox-content').forEach(function(box) {
            box.classList.remove('visible');
        });
        if (!isVisible) {
            el.classList.add('visible');
            if (checkbox) checkbox.setAttribute('aria-expanded', 'true');
        } else if (checkbox) {
            checkbox.setAttribute('aria-expanded', 'false');
        }
    }
}

document.addEventListener('mousedown', function(e) {
    if (!e.target.closest('.gp-toolbox-btn') && !e.target.closest('.gp-toolbox-content') && !e.target.closest('.gp-rental-check')) {
        document.querySelectorAll('.gp-toolbox-content').forEach(function(box) {
            box.classList.remove('visible');
        });
    }
});

const gpCalBox<?php echo ucfirst($s); ?> = document.getElementById('gpCalendarBox<?php echo ucfirst($s); ?>');
const gpCalStart<?php echo ucfirst($s); ?> = document.getElementById('gpCalStart<?php echo ucfirst($s); ?>');
const gpCalEnd<?php echo ucfirst($s); ?> = document.getElementById('gpCalEnd<?php echo ucfirst($s); ?>');
const gpDuration<?php echo ucfirst($s); ?> = document.getElementById('gpDuration<?php echo ucfirst($s); ?>');
let gpCalMode<?php echo ucfirst($s); ?> = 'start';

if (gpCalBox<?php echo ucfirst($s); ?>) {
    gpCalBox<?php echo ucfirst($s); ?>.addEventListener('click', function(e) {
        if (e.target.closest('.gp-toolbox-btn') || e.target.closest('.gp-rental-check') || e.target.closest('.gp-calendar-popup')) return;
        e.stopPropagation();
        showCalendar<?php echo ucfirst($s); ?>();
    });
}

function showCalendar<?php echo ucfirst($s); ?>() {
    const existing = document.querySelector('.gp-calendar-popup-<?php echo $s; ?>');
    if (existing) existing.remove();

    const parts = new Intl.DateTimeFormat('en-CA',{timeZone:'Europe/Rome',year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date());
    const get = type => Number(parts.find(p => p.type === type).value);
    const today = new Date(Date.UTC(get('year'), get('month')-1, get('day')));

    const dateIn = document.getElementById('gpDateIn<?php echo ucfirst($s); ?>').value;
    const dateOut = document.getElementById('gpDateOut<?php echo ucfirst($s); ?>').value;

    let startDate = null;
    if (dateIn) { const p = dateIn.split('-'); startDate = new Date(Date.UTC(+p[0], +p[1] - 1, +p[2])); }
    let endDate = null;
    if (dateOut) { const p = dateOut.split('-'); endDate = new Date(Date.UTC(+p[0], +p[1] - 1, +p[2])); }

    let isSelectingEnd = (startDate && !endDate);
    let cm, cy;

    if (isSelectingEnd && startDate) {
        cm = startDate.getUTCMonth();
        cy = startDate.getUTCFullYear();
    } else {
        cm = today.getUTCMonth();
        cy = today.getUTCFullYear();
    }

    <?php $mnames = $c['month_names']; echo "const monthNames = ['" . implode("','", $mnames) . "'];"; ?>

    const popup = document.createElement('div');
    popup.className = 'gp-calendar-popup gp-calendar-popup-<?php echo $s; ?>';
    popup.setAttribute('role', 'group');
    popup.setAttribute('aria-label', '<?php echo esc_js($c['period_label']); ?>');
    popup.addEventListener('keydown', function(event) { if (event.key === 'Escape') { popup.remove(); gpCalBox<?php echo ucfirst($s); ?>.focus(); } });
    <?php $dnames = $c['day_names']; echo "const dayNames = ['" . implode("','", $dnames) . "'];"; ?>

    popup.innerHTML = `
        <div class="gp-calendar-header">
            <button class="gp-calendar-prev">◀</button>
            <span class="gp-calendar-month" style="color:#1F2B3A !important"></span>
            <button class="gp-calendar-next">▶</button>
            <button class="gp-calendar-close">✕</button>
        </div>
        <div class="gp-calendar-weekdays">${dayNames.map(d => `<div>${d}</div>`).join('')}</div>
        <div class="gp-calendar-days"></div>
    `;

    gpCalBox<?php echo ucfirst($s); ?>.parentNode.insertBefore(popup, gpCalBox<?php echo ucfirst($s); ?>.nextSibling);

    popup.querySelector('.gp-calendar-prev').addEventListener('click', function(e) {
        e.stopPropagation();
        cm--;
        if (cm < 0) { cm = 11; cy--; }
        updateHeader();
        renderDays();
    });

    popup.querySelector('.gp-calendar-next').addEventListener('click', function(e) {
        e.stopPropagation();
        cm++;
        if (cm > 11) { cm = 0; cy++; }
        updateHeader();
        renderDays();
    });

    popup.querySelector('.gp-calendar-close').addEventListener('click', function(e) {
        e.stopPropagation();
        popup.remove();
    });

    function updateHeader() {
        popup.querySelector('.gp-calendar-month').textContent = `${monthNames[cm]} ${cy}`;
    }

    function renderDays() {
        const daysContainer = popup.querySelector('.gp-calendar-days');
        daysContainer.innerHTML = '';

        const firstDay = new Date(Date.UTC(cy, cm, 1));
        const lastDay = new Date(Date.UTC(cy, cm + 1, 0));
        const startDayOfWeek = firstDay.getUTCDay() === 0 ? 6 : firstDay.getUTCDay() - 1;
        const daysInMonth = lastDay.getUTCDate();

        for (let i = 0; i < startDayOfWeek; i++) {
            const emptyCell = document.createElement('div');
            emptyCell.className = 'gp-calendar-empty';
            daysContainer.appendChild(emptyCell);
        }

        for (let day = 1; day <= daysInMonth; day++) {
            const cell = document.createElement('button');
            cell.type = 'button';
            cell.className = 'gp-calendar-day';
            cell.textContent = day;

            const cellDate = new Date(Date.UTC(cy, cm, day));

            const formatted = `${cy}-${String(cm + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;

            cell.setAttribute('aria-label', formatted);
            if (cellDate < today) {
                cell.classList.add('gp-calendar-disabled');
                cell.disabled = true;
            } else {
                if (startDate && cellDate.getTime() === startDate.getTime()) {
                    cell.classList.add('gp-calendar-selected');
                    cell.style.background = '#AA574E';
                    cell.style.color = 'white';
                }
                if (endDate && cellDate.getTime() === endDate.getTime()) {
                    cell.classList.add('gp-calendar-selected');
                    cell.style.background = '#AA574E';
                    cell.style.color = 'white';
                }
                if (startDate && endDate && cellDate > startDate && cellDate < endDate) {
                    cell.classList.add('gp-calendar-range');
                    cell.style.background = '#f5e6e3';
                    cell.style.color = '#AA574E';
                }

                cell.addEventListener('click', function(e) {
                    e.stopPropagation();

                    if (!isSelectingEnd) {
                        startDate = new Date(Date.UTC(cy, cm, day));
                        endDate = null;
                        isSelectingEnd = true;

                        gpCalStart<?php echo ucfirst($s); ?>.textContent = formatDisplayDate<?php echo ucfirst($s); ?>(formatted);
                        gpCalEnd<?php echo ucfirst($s); ?>.textContent = '<?php echo esc_js($c['end_label']); ?>';
                        gpDuration<?php echo ucfirst($s); ?>.textContent = '';

                        document.getElementById('gpDateIn<?php echo ucfirst($s); ?>').value = formatted;
                        document.getElementById('gpDateOut<?php echo ucfirst($s); ?>').value = '';

                        renderDays();
                    } else {
                        const newEndDate = new Date(Date.UTC(cy, cm, day));

                        if (newEndDate <= startDate) {
                            gpDuration<?php echo ucfirst($s); ?>.textContent = '<?php echo esc_js($c['later_date_msg']); ?>';
                            return;
                        }

                        endDate = newEndDate;

                        gpCalEnd<?php echo ucfirst($s); ?>.textContent = formatDisplayDate<?php echo ucfirst($s); ?>(formatted);
                        const diffDays = Math.ceil((endDate - startDate) / (1000 * 60 * 60 * 24));
                        <?php if ($s === 'en'): ?>gpDuration<?php echo ucfirst($s); ?>.textContent = 'Duration: ' + diffDays + ' day' + (diffDays > 1 ? 's' : '');<?php else: ?>gpDuration<?php echo ucfirst($s); ?>.textContent = 'Durata: ' + diffDays + ' gg';<?php endif; ?>

                        document.getElementById('gpDateIn<?php echo ucfirst($s); ?>').value = startDate.toISOString().split('T')[0];
                        document.getElementById('gpDateOut<?php echo ucfirst($s); ?>').value = endDate.toISOString().split('T')[0];

                        popup.remove();
                    }
                });
            }

            daysContainer.appendChild(cell);
        }
    }

    renderDays();
    updateHeader();
    popup.querySelector('button').focus();
}

document.addEventListener('click', function(e) {
    if (!e.target.closest('.gp-calendar-popup-<?php echo $s; ?>') && !e.target.closest('.gp-rental-calendar-box')) {
        const existing = document.querySelector('.gp-calendar-popup-<?php echo $s; ?>');
        if (existing) existing.remove();
    }
});

// Form submission
document.getElementById('gpRentalForm<?php echo ucfirst($s); ?>').addEventListener('submit', function(e) {
    e.preventDefault();

    const form = e.target;
    const btn = document.getElementById('gpSubmitBtn<?php echo ucfirst($s); ?>');
    const spinner = btn.querySelector('.gp-spinner');

    const vehicleGroup = form.vehicle_group.value;
    const dateIn = form.date_in.value;
    const dateOut = form.date_out.value;
    const name = form.name.value;
    const email = form.email.value;

    if (!vehicleGroup || !dateIn || !dateOut) {
        alert('<?php echo esc_js($c['date_error_msg']); ?>');
        return;
    }
    if (dateOut <= dateIn) return;

    btn.disabled = true;
    spinner.style.display = 'inline';

    const formData = new FormData(form);
    const data = new URLSearchParams(formData);
    data.append('action', '<?php echo $c['action']; ?>');

    fetch('<?php echo esc_url(admin_url('admin-ajax.php')); ?>', {
        method: 'POST',
        body: data
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('gpRentalForm<?php echo ucfirst($s); ?>').style.display = 'none';
            document.getElementById('gpSuccess<?php echo ucfirst($s); ?>').style.display = 'block';
        } else {
            alert(data.data || '<?php echo esc_js($c['error_submit']); ?>');
            btn.disabled = false;
            spinner.style.display = 'none';
        }
    })
    .catch(error => {
        alert('<?php echo esc_js($c['error_conn']); ?>');
        btn.disabled = false;
        spinner.style.display = 'none';
    });
});

// EPRD / EPRDF — mutuamente esclusivi
(function() {
    var eprds = document.querySelectorAll('input[name="services[]"][value="eprd"]');
    var eprdfs = document.querySelectorAll('input[name="services[]"][value="eprdf"]');
    function toggleMutual(excludeList, self) {
        if (self.checked) {
            for (var k = 0; k < excludeList.length; k++) {
                excludeList[k].checked = false;
            }
        }
    }
    for (var i = 0; i < eprds.length; i++) {
        eprds[i].addEventListener('change', function() {
            toggleMutual(eprdfs, this);
        });
    }
    for (var j = 0; j < eprdfs.length; j++) {
        eprdfs[j].addEventListener('change', function() {
            toggleMutual(eprds, this);
        });
    }
})();

function gpResetForm<?php echo ucfirst($s); ?>() {
    document.getElementById('gpRentalForm<?php echo ucfirst($s); ?>').reset();
    const countryCode<?php echo ucfirst($s); ?> = document.getElementById('gpCountryCode<?php echo ucfirst($s); ?>');
    const customCode<?php echo ucfirst($s); ?> = document.getElementById('gpCustomCode<?php echo ucfirst($s); ?>');
    countryCode<?php echo ucfirst($s); ?>.style.display = 'inline-block';
    customCode<?php echo ucfirst($s); ?>.style.display = 'none';
    customCode<?php echo ucfirst($s); ?>.value = '+';
    document.getElementById('gpDuration<?php echo ucfirst($s); ?>').textContent = '';
    document.getElementById('gpCalStart<?php echo ucfirst($s); ?>').textContent = '<?php echo esc_js($c['start_label']); ?>';
    document.getElementById('gpCalEnd<?php echo ucfirst($s); ?>').textContent = '<?php echo esc_js($c['end_label']); ?>';
    document.getElementById('gpDateIn<?php echo ucfirst($s); ?>').value = '';
    document.getElementById('gpDateOut<?php echo ucfirst($s); ?>').value = '';
    document.getElementById('gpRentalForm<?php echo ucfirst($s); ?>').style.display = 'block';
    document.getElementById('gpSuccess<?php echo ucfirst($s); ?>').style.display = 'none';
    document.getElementById('gpSubmitBtn<?php echo ucfirst($s); ?>').disabled = false;
    document.getElementById('gpSubmitBtn<?php echo ucfirst($s); ?>').querySelector('.gp-spinner').style.display = 'none';
}

function gpToggleAccordion<?php echo ucfirst($s); ?>(header) {
    const content = header.nextElementSibling;
    const isOpen = content.classList.contains('open');

    document.querySelectorAll('.gp-accordion-content').forEach(function(c) {
        c.classList.remove('open');
    });
    document.querySelectorAll('.gp-accordion-header').forEach(function(h) {
        h.classList.remove('active');
    });

    header.setAttribute('aria-expanded', String(!isOpen));
    if (!isOpen) {
        content.classList.add('open');
        header.classList.add('active');
    }
}

document.getElementById('gpCountryCode<?php echo ucfirst($s); ?>').addEventListener('change', function() {
    const customInput = document.getElementById('gpCustomCode<?php echo ucfirst($s); ?>');
    if (this.value === 'custom') {
        this.style.display = 'none';
        customInput.style.display = 'inline-block';
        if (!customInput.value) {
            customInput.value = '+';
        }
        customInput.focus();
        customInput.setSelectionRange(customInput.value.length, customInput.value.length);
    } else {
        this.style.display = 'inline-block';
        customInput.style.display = 'none';
    }
});
</script>
        <?php
        return AC_Brand::render(ob_get_clean());
    }

    /**
     * CSS condiviso per il form di noleggio.
     */
    private static function get_rental_css() {
        return <<<CSS
        .gp-rental-wrapper {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 16px;
        }
        .gp-rental-title {
            font-size: 36px;
            font-weight: 700;
            color: #1F2B3A;
            text-align: center;
            margin-bottom: 32px;
            font-family: 'Outfit', sans-serif;
        }
        .gp-rental-container {
            background: white;
            border-radius: 12px;
            padding: 32px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        }
        .gp-rental-layout {
            display: flex;
            gap: 32px;
            align-items: flex-start;
        }
        .gp-rental-form-col { flex: 1; }
        .gp-rental-info-col { flex: 1; }
        .gp-rental-field {
            margin-bottom: 20px;
            position: relative;
        }
        .gp-rental-field label {
            display: block;
            font-size: 16px;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        .gp-rental-field input,
        .gp-rental-field select,
        .gp-rental-field textarea {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 16px;
            font-family: 'Outfit', sans-serif;
            box-sizing: border-box;
        }
        .gp-rental-field textarea { resize: vertical; }
        .gp-rental-row { display: flex; gap: 16px; }
        .gp-rental-field--half { flex: 1; }
        .gp-optional { font-weight: 400; color: #888; }
        .gp-phone-wrapper { display: flex; gap: 8px; }
        .gp-phone-wrapper select { width: auto; min-width: 80px; }
        .gp-rental-actions { margin-top: 24px; }
        .gp-rental-btn-primary {
            background: #AA574E;
            color: white;
            border: none;
            padding: 14px 32px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
            width: 100%;
            font-family: 'Outfit', sans-serif;
            transition: background 0.2s;
        }
        .gp-rental-btn-primary:hover { background: #8c473f; }
        .gp-rental-btn-primary:disabled { background: #ccc; cursor: not-allowed; }
        .gp-rental-btn-secondary {
            background: #AA574E;
            color: white;
            border: none;
            padding: 14px 32px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
            width: 100%;
            font-family: 'Outfit', sans-serif;
            transition: background 0.2s;
            margin-top: 12px;
        }
        .gp-rental-btn-secondary:hover { background: #8c473f; }
        .gp-rental-privacy-check {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 16px;
            line-height: 1.4;
            color: #333;
        }
        .gp-rental-privacy-check input[type="checkbox"] {
            width: 36px;
            height: 28px;
            min-width: 36px;
            min-height: 28px;
            cursor: pointer;
            border: 2px solid #AA574E;
            border-radius: 0;
            appearance: none;
            -webkit-appearance: none;
            padding: 12px 16px;
            position: relative;
            background: white;
            flex-shrink: 0;
        }
        .gp-rental-privacy-check input[type="checkbox"]:checked { background: #AA574E; }
        .gp-rental-privacy-check input[type="checkbox"]:checked::after {
            content: '✓';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: white;
            font-size: 18px;
            font-weight: bold;
            line-height: 1;
        }
        .gp-rental-privacy-check a { color: #AA574E; text-decoration: underline; }
        .gp-rental-checks {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .gp-rental-check {
            display: flex;
            align-items: center;
            gap: 0;
            font-size: 15px;
            line-height: 1.5;
            cursor: default;
            position: relative;
        }
        .gp-rental-check input[type="checkbox"] {
            width: 36px;
            height: 28px;
            min-width: 36px;
            min-height: 28px;
            margin-right: 14px;
            flex-shrink: 0;
            cursor: pointer;
            border: 2px solid #AA574E;
            border-radius: 0;
            appearance: none;
            -webkit-appearance: none;
            position: relative;
            background: white;
        }
        .gp-rental-check input[type="checkbox"]:checked { background: #AA574E; }
        .gp-rental-check input[type="checkbox"]:checked::after {
            content: '✓';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: white;
            font-size: 14px;
            font-weight: bold;
            line-height: 1;
        }
        .gp-check-text { flex: 1; cursor: default; }
        .gp-toolbox-btn {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #f0f0f0;
            border: 1px solid #ddd;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            font-weight: 700;
            color: #666;
            cursor: pointer;
            flex-shrink: 0;
            margin-left: 14px;
            position: relative;
            top: -1px;
        }
        .gp-toolbox-content {
            display: none;
            position: absolute;
            right: 0;
            top: 100%;
            background: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 16px;
            width: 300px;
            z-index: 1000;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            font-size: 14px;
            line-height: 1.5;
            color: #333;
        }
        .gp-toolbox-content.visible { display: block; }
        .gp-rental-calendar-box {
            background: #f9f9f9;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 8px 16px;
            min-height: 38px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            transition: border-color 0.2s;
            user-select: none;
            position: relative;
            z-index: 1;
        }
        .gp-rental-calendar-box:hover { border-color: #AA574E; }
        .gp-rental-calendar-box.gp-calendar-clickable { cursor: pointer; }
        .gp-calendar-selection {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            color: #333;
            justify-content: center;
        }
        .gp-calendar-selection span { font-weight: 500; }
        .gp-calendar-selection .gp-cal-arrow { color: #AA574E; font-weight: 700; }
        .gp-calendar-duration {
            margin-top: 4px;
            font-size: 13px;
            color: #AA574E;
            font-weight: 600;
            text-align: center;
        }
        .gp-calendar-selection span,
        .gp-calendar-duration { pointer-events: none; }
        .gp-calendar-popup {
            position: absolute;
            top: calc(100% + 4px);
            left: 0;
            z-index: 9999;
            background: white;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            width: 280px;
            margin-top: 0;
        }
        .gp-calendar-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        .gp-calendar-header button {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 16px;
            padding: 4px 8px;
            color: #666;
        }
        .gp-calendar-header button:hover { color: #AA574E; }
        .gp-calendar-month { font-weight: 600; font-size: 15px; color: #1F2B3A; }
        .gp-calendar-weekdays {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            text-align: center;
            font-size: 13px;
            font-weight: 600;
            color: #666;
            margin-bottom: 4px;
        }
        .gp-calendar-days {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 2px;
        }
        .gp-calendar-day {
            padding: 8px 4px;
            text-align: center;
            cursor: pointer;
            border-radius: 4px;
            font-size: 14px;
        }
        .gp-calendar-day:hover { background: #f0f0f0; }
        .gp-calendar-selected {
            background: #AA574E !important;
            color: white !important;
        }
        .gp-calendar-range { background: #f5e6e3 !important; color: #AA574E !important; }
        .gp-calendar-disabled { color: #ccc; cursor: not-allowed; }
        .gp-calendar-disabled:hover { background: none; }
        .gp-calendar-empty { padding: 8px 4px; }
        .gp-rental-info-box {
            display: block;
            background: #f9f9f9;
            border-radius: 8px;
            padding: 24px;
        }
        .gp-rental-info-box h3 {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 16px;
        }
        .gp-info-list {
            padding-left: 16px;
            font-size: 17px;
            line-height: 1.7;
            font-family: 'Outfit', sans-serif;
        }
        .gp-info-list li { margin-bottom: 16px; }
        .gp-accordion-box {
            background: #f9f9f9;
            border-radius: 8px;
            padding: 20px;
        }
        .gp-accordion-title {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 16px;
        }
        .gp-accordion-item {
            border-bottom: 1px solid #e0e0e0;
            margin-bottom: 0;
        }
        .gp-accordion-item:last-child { border-bottom: none; }
        .gp-accordion-header {
            padding: 14px 30px 14px 0;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            position: relative;
            transition: color 0.2s;
        }
        .gp-accordion-header:hover { color: #AA574E; }
        .gp-accordion-header::after {
            content: '+';
            position: absolute;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            font-size: 20px;
            font-weight: 300;
            color: #AA574E;
            transition: transform 0.2s;
        }
        .gp-accordion-header.active::after { content: '−'; }
        .gp-accordion-content {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            font-size: 14px;
            line-height: 1.6;
            color: #555;
            padding-right: 0;
        }
        .gp-accordion-content.open {
            max-height: 500px;
            padding-bottom: 14px;
        }
        .gp-success-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: #4CAF50;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            margin: 0 auto 16px;
        }
        .gp-success-title {
            font-size: 24px;
            font-weight: 700;
            color: #1F2B3A;
            text-align: center;
            margin-bottom: 12px;
        }
        .gp-rental-success p {
            text-align: center;
            color: #555;
            font-size: 16px;
            line-height: 1.6;
            margin-bottom: 16px;
        }
        .gp-rental-info-box { display: block; }
        .gp-accordion-box { display: none; }
        @media (max-width: 768px) {
            .gp-rental-layout { flex-direction: column; }
            .gp-rental-info-col { flex: 1; order: 1; }
            .gp-rental-form-col { flex: 1; order: 2; }
            .gp-rental-row { flex-direction: column; gap: 0; }
            .gp-rental-info-box { display: none; }
            .gp-accordion-box { display: block; }
        }
CSS;
    }

    /**
     * Wrapper per shortcode IT (legacy).
     */
    public function render_form() {
        return $this->render_rental_form('it');
    }

    /**
     * Wrapper per shortcode EN (legacy).
     */
    public function render_en_form() {
        return $this->render_rental_form('en');
    }

    /**
     * Handler AJAX unificato per inviare la richiesta.
     */
    public function handle_send_rental($lang) {
        // Forza timezone Europa/Roma per calcoli data consistenti su qualsiasi server

        $c = self::get_lang_config($lang);

        // Verifica nonce (con fallback per compatibilità)
        $nonce = is_string($_POST['_gp_nonce'] ?? null) ? sanitize_text_field(wp_unslash($_POST['_gp_nonce'])) : '';
        if (!$nonce || (!wp_verify_nonce($nonce, $c['nonce']) && !wp_verify_nonce($nonce, 'gp_rental_nonce'))) {
            wp_send_json_error($c['error_security']);
            return;
        }

        try {
            $contact = GP_Validation::contact($_POST);
            $group = GP_Validation::text($_POST, 'vehicle_group', 1, true);
            if (!isset($c['vehicle_groups'][$group])) throw new InvalidArgumentException('Gruppo veicolo non valido.');
            $in = GP_Validation::date(GP_Validation::text($_POST, 'date_in', 10, true));
            $out = GP_Validation::date(GP_Validation::text($_POST, 'date_out', 10, true));
            if ($in < new DateTimeImmutable('today', new DateTimeZone('Europe/Rome')) || $out <= $in || $in->diff($out)->days > 366) throw new InvalidArgumentException('Periodo non valido.');
            GP_Validation::text($_POST, 'notes', 2000);
            GP_Validation::text($_POST, 'country_code', 10);
            GP_Validation::text($_POST, 'custom_country_code', 10);
            $services_check = $_POST['services'] ?? [];
            if (!is_array($services_check) || count($services_check) > 4) throw new InvalidArgumentException('Servizi non validi.');
            foreach ($services_check as $service) if (!is_string($service) || !isset($c['services'][$service])) throw new InvalidArgumentException('Servizio non valido.');
            if (in_array('eprd', $services_check, true) && in_array('eprdf', $services_check, true)) throw new InvalidArgumentException('Seleziona un solo esonero.');
            if (!GP_Validation::rate_limit('rental', 5, 600)) wp_send_json_error(GP_i18n::form_error('Troppe richieste. Attendi qualche minuto.', $lang), 429);
        } catch (InvalidArgumentException $e) { wp_send_json_error(GP_i18n::form_error($e->getMessage(), $lang), 400); }

        // Raccoglie i dati
        $vehicle_group = sanitize_text_field($_POST['vehicle_group'] ?? '');
        $date_in_raw = sanitize_text_field($_POST['date_in'] ?? '');
        $date_out_raw = sanitize_text_field($_POST['date_out'] ?? '');
        $date_in = !empty($date_in_raw) ? date('d/m/Y', strtotime($date_in_raw)) : 'N/D';
        $date_out = !empty($date_out_raw) ? date('d/m/Y', strtotime($date_out_raw)) : 'N/D';
        $services = isset($_POST['services']) ? array_map('sanitize_text_field', $_POST['services']) : array();
        $notes = sanitize_textarea_field($_POST['notes'] ?? '');
        $name = sanitize_text_field($_POST['name'] ?? '');
        $email = sanitize_email($_POST['email'] ?? '');
        $country_code = sanitize_text_field($_POST['country_code'] ?? '+39');
        $custom_code = sanitize_text_field($_POST['custom_country_code'] ?? '');
        if ($country_code === 'custom' && $custom_code) {
            $country_code = $custom_code;
        }
        $phone = sanitize_text_field($_POST['phone'] ?? '');

        // Validazione email
        if (!is_email($email) || strlen($email) > 150) {
            wp_send_json_error($c['error_email']);
            return;
        }

        // Calcola durata
        $duration = 0;
        if ($date_in_raw && $date_out_raw) {
            $in_date = new DateTime($date_in_raw);
            $out_date = new DateTime($date_out_raw);
            $diff = $in_date->diff($out_date);
            $duration = $diff->days;
        }

        // Costruisci i servizi selezionati
        $service_labels = array();
        foreach ($c['services'] as $key => $svc) {
            $service_labels[$key] = $svc['label'];
        }
        $selected_services = array();
        foreach ($services as $service) {
            if (isset($service_labels[$service])) {
                $selected_services[] = $service_labels[$service];
            }
        }

        $request_id = GP_Mail::archive_request('rental', ['contact'=>$contact, 'vehicle_group'=>$vehicle_group, 'date_in'=>$date_in_raw, 'date_out'=>$date_out_raw, 'services'=>$services, 'notes'=>$notes, 'phone'=>$country_code . $phone, 'language'=>$lang]);
        if (!$request_id) wp_send_json_error(GP_i18n::form_error('Impossibile registrare la richiesta. Riprova.', $lang), 500);
        $c['email_subject_admin'] .= ' #' . $request_id;
        $c['email_subject_client'] .= ' #' . $request_id;

        // Costruisci il contenuto dell'email
        $admin_email = AC_Brand::get('notification_email');

        // Admin email (HTML)
        $admin_message = '<table align="center" width="600" cellpadding="0" cellspacing="0" bgcolor="#ffffff" style="max-width:600px;width:100%;border:1px solid #e5e7eb;font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#1F2B3A;line-height:1.8;">';
        $admin_message .= '<tr><td style="background:#1F2B3A;padding:12px 16px;text-align:center;">';
        $admin_message .= '<p style="margin:0;color:#ffffff;font-size:16px;font-weight:700;">NUOVA RICHIESTA PREVENTIVO NOLEGGIO</p>';
        $admin_message .= '</td></tr>';
        $admin_message .= '<tr><td style="padding:16px;">';
        $admin_message .= '<table cellpadding="0" cellspacing="0" width="100%">';
        $admin_message .= '<tr><td style="padding:4px 0;font-weight:700;color:#667085;">Gruppo Veicolo:</td><td style="padding:4px 0;">' . esc_html($vehicle_group) . '</td></tr>';
        $admin_message .= '<tr><td style="padding:4px 0;font-weight:700;color:#667085;">Date:</td><td style="padding:4px 0;">' . esc_html($date_in) . ' → ' . esc_html($date_out) . '</td></tr>';
        $dur_label = $lang === 'en' ? 'Duration:' : 'Durata:';
        $dur_unit = $lang === 'en' ? ($duration > 1 ? 'days' : 'day') : 'gg';
        $admin_message .= '<tr><td style="padding:4px 0;font-weight:700;color:#667085;">' . esc_html($dur_label) . '</td><td style="padding:4px 0;">' . intval($duration) . ' ' . esc_html($dur_unit) . '</td></tr>';
        if (!empty($selected_services)) {
            $admin_message .= '<tr><td style="padding:4px 0;font-weight:700;color:#667085;">Servizi:</td><td style="padding:4px 0;">' . esc_html(implode(', ', $selected_services)) . '</td></tr>';
        }
        if ($notes) {
            $admin_message .= '<tr><td style="padding:4px 0;font-weight:700;color:#667085;">Note:</td><td style="padding:4px 0;">' . nl2br(esc_html($notes)) . '</td></tr>';
        }
        $admin_message .= '<tr><td style="padding:4px 0;font-weight:700;color:#667085;">Cliente:</td><td style="padding:4px 0;">' . esc_html($name) . '</td></tr>';
        $admin_message .= '<tr><td style="padding:4px 0;font-weight:700;color:#667085;">Email:</td><td style="padding:4px 0;">' . esc_html($email) . '</td></tr>';
        $admin_message .= '<tr><td style="padding:4px 0;font-weight:700;color:#667085;">Telefono:</td><td style="padding:4px 0;">' . esc_html($country_code . $phone) . '</td></tr>';
        $admin_message .= '</table></td></tr></table>';

        $headers = array('Content-Type: text/html; charset=UTF-8');
        $queued_admin = GP_Mail::enqueue($admin_email, $c['email_subject_admin'], $admin_message, $headers);

        // Email di conferma al cliente (HTML personalizzata)
        $wa_text_it = urlencode('Ciao, vorrei qualche informazione in più sulla mia richiesta di preventivo.');
        $wa_text_en = urlencode('Hello, I would like more information about my rental quote request.');
        $wa_url = AC_Brand::contact_url($lang === 'en' ? rawurldecode($wa_text_en) : rawurldecode($wa_text_it));
        $wa_label = $lang === 'en' ? 'Contact us' : 'Contattaci';

        $client_message = '<table align="center" width="600" cellpadding="0" cellspacing="0" bgcolor="#ffffff" style="max-width:600px;width:100%;border:1px solid #e5e7eb;font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#1F2B3A;line-height:1.6;">';
        $client_message .= '<tr><td style="background:#1F2B3A;padding:18px 24px;text-align:center;">';
        $client_message .= '<p style="margin:0;color:#ffffff;font-size:22px;font-weight:700;">{{accosta_name}}</p>';
        $client_message .= '</td></tr>';
        $client_message .= '<tr><td style="padding:20px 24px;">';
        $client_message .= '<p style="margin:0 0 12px;font-size:15px;">' . sprintf(esc_html($c['email_greeting']), esc_html($name)) . '</p>';
        $client_message .= '<p style="margin:0 0 16px;font-size:14px;">' . esc_html($c['email_received_msg']) . '</p>';
        $client_message .= '<table cellpadding="0" cellspacing="0" width="100%" style="border:1px solid #e5e7eb;border-radius:6px;">';
        $client_message .= '<tr><td style="padding:10px 14px;background:#fdf9f3;font-weight:700;color:#667085;font-size:13px;">' . esc_html($c['email_vg_label']) . '</td><td style="padding:10px 14px;font-size:14px;">' . esc_html($vehicle_group) . '</td></tr>';
        $client_message .= '<tr><td style="padding:10px 14px;background:#ffffff;font-weight:700;color:#667085;font-size:13px;">' . esc_html($c['email_dates_label']) . '</td><td style="padding:10px 14px;font-size:14px;">' . esc_html($date_in) . ' → ' . esc_html($date_out) . '</td></tr>';
        $dur_label_it = 'Durata:';
        $dur_label_en = 'Duration:';
        $dur_val = intval($duration) . ' ' . ($lang === 'en' ? ($duration > 1 ? 'days' : 'day') : 'gg');
        $client_message .= '<tr><td style="padding:10px 14px;background:#fdf9f3;font-weight:700;color:#667085;font-size:13px;">' . esc_html($lang === 'en' ? $dur_label_en : $dur_label_it) . '</td><td style="padding:10px 14px;font-size:14px;">' . esc_html($dur_val) . '</td></tr>';
        if (!empty($selected_services)) {
            $services_html = '';
            foreach ($selected_services as $svc) {
                $services_html .= '<span style="display:inline-block;padding:4px 10px;background:#AA574E;color:#fff;border-radius:4px;font-size:12px;font-weight:600;margin:2px;">' . esc_html($svc) . '</span>';
            }
            $client_message .= '<tr><td style="padding:10px 14px;background:#ffffff;font-weight:700;color:#667085;font-size:13px;">' . esc_html($c['email_svcs_label']) . '</td><td style="padding:10px 14px;font-size:14px;">' . $services_html . '</td></tr>';
        }
        if (!empty($notes)) {
            $client_message .= '<tr><td style="padding:10px 14px;background:#fdf9f3;font-weight:700;color:#667085;font-size:13px;vertical-align:top;">' . esc_html($c['email_notes_label']) . '</td><td style="padding:10px 14px;font-size:14px;">' . nl2br(esc_html($notes)) . '</td></tr>';
        }
        $client_message .= '</table>';
        $client_message .= '<p style="margin:16px 0 0;font-size:14px;">' . esc_html($c['email_reply_msg']) . ' <a href="' . esc_url($wa_url) . '" target="_blank" style="color:#AA574E;font-weight:700;">' . esc_html($wa_label) . '</a></p>';
        // Linktree + Location + Contacts footer
        $client_message .= '<table width="100%" cellpadding="0" cellspacing="0" style="margin-top:20px;border-top:2px solid #E4BE86;padding-top:16px;">';
        $client_message .= '<tr><td style="text-align:center;">';
        $client_message .= '<table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:14px;">';
        $client_message .= '<tr><td style="background:#f9f4ef;padding:14px 16px;border-radius:8px;text-align:center;border:1px solid #E4BE86;">';
        $client_message .= '<p style="margin:0 0 10px;color:#1F2B3A;font-size:13px;font-weight:600;">' . esc_html($lang === 'en' ? 'Discover other services we offer:' : 'Scopri gli altri servizi che ti offriamo:') . '</p>';
        $client_message .= '<a href="{{accosta_services_url}}" target="_blank" style="display:inline-block;padding:10px 24px;background:#AA574E;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:700;font-size:14px;">' . esc_html($lang === 'en' ? 'VISIT OUR LINKTREE' : 'VISITA IL NOSTRO LINKTREE') . '</a>';
        $client_message .= '</td></tr></table>';
        $client_message .= '<table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:14px;">';
        $client_message .= '<tr><td style="background:linear-gradient(135deg,#f9f4ef 0%,#fdf9f3 100%);padding:16px;border-radius:8px;text-align:center;border:1px solid #E4BE86;">';
        $client_message .= '<p style="margin:0 0 8px;font-size:28px;">📍</p>';
        $client_message .= '<p style="margin:0 0 4px;color:#1F2B3A;font-size:15px;font-weight:600;">{{accosta_name}}</p>';
        $client_message .= '<p style="margin:0 0 10px;color:#475569;font-size:13px;">{{accosta_address}}</p>';
        $client_message .= '<a href="{{accosta_maps_url}}" target="_blank" style="display:inline-block;padding:10px 24px;background:#1F2B3A;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:700;font-size:14px;">' . esc_html($lang === 'en' ? 'OPEN ON GOOGLE MAPS' : 'APRI SU GOOGLE MAPS') . '</a>';
        $client_message .= '</td></tr></table>';
        $client_message .= '<table width="100%" cellpadding="0" cellspacing="0">';
        $client_message .= '<tr><td style="text-align:center;padding:8px 0 4px;"><p style="margin:0;color:#9ca3af;font-size:11px;">{{accosta_name}} | {{accosta_contact_email}}</p></td></tr>';
        $client_message .= '</table>';
        $client_message .= '</td></tr></table>';
        $client_message .= '</td></tr></table>';

        $queued_customer = GP_Mail::enqueue($email, $c['email_subject_client'], $client_message, $headers);
        if (!$queued_admin || !$queued_customer) wp_send_json_error(GP_i18n::form_error('Richiesta salvata. Notifiche momentaneamente non disponibili: contattaci su WhatsApp.', $lang), 503);

        wp_send_json_success($c['success_msg_handler']);
    }

    /**
     * Handler AJAX IT.
     */
    public function handle_send() {
        $this->handle_send_rental('it');
    }

    public function handle_send_en() {
        $this->handle_send_rental('en');
    }
}

