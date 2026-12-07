<?php
/**
 * {{accosta_name}} Prenotazioni - Dashboard Incassi con Password
 * Dashboard Incassi accessibile solo con password specifica
 */
if (!defined('ABSPATH')) exit;
if (!current_user_can('manage_options')) exit;

$incassi_password_correct = GP_Access::allowed();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['gp_incassi_password'])) {
    if (!is_string($_POST['_wpnonce'] ?? null) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), 'gp_incassi_login')) {
        $error = 'Errore di sicurezza. Ricarica la pagina.';
    } else {
        $incassi_password_correct = GP_Access::login(wp_unslash($_POST['gp_incassi_password']));
        if (!$incassi_password_correct) $error = 'Password errata o troppi tentativi. Riprova tra qualche minuto.';
    }
}

// Se non ha accesso, mostra overlay password
if (!$incassi_password_correct) {
    ?>
    <style>
        body { background: #f5f5f5; }
        .gp-incassi-login {
            max-width: 400px;
            margin: 100px auto;
            padding: 30px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        .gp-incassi-login h2 {
            margin: 0 0 10px;
            color: #1d2327;
            font-size: 22px;
        }
        .gp-incassi-login p {
            color: #646970;
            margin-bottom: 20px;
        }
        .gp-incassi-login input[type="password"] {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #c3c4c7;
            border-radius: 6px;
            font-size: 16px;
            box-sizing: border-box;
            margin-bottom: 10px;
        }
        .gp-incassi-login input[type="password"]:focus {
            border-color: #2271b1;
            outline: none;
        }
        .gp-incassi-login button {
            width: 100%;
            padding: 12px 20px;
            background: #2271b1;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            min-height: 44px;
        }
        .gp-incassi-login button:hover {
            background: #135e96;
        }
        .gp-incassi-error {
            color: #d63638;
            margin-bottom: 10px;
            font-size: 14px;
        }
    </style>
    <div class="gp-incassi-login">
        <h2>🔒 Dashboard Incassi</h2>
        <p>Inserisci la password per accedere alla dashboard</p>
        <?php if (!empty($error)): ?>
            <div class="gp-incassi-error"><?php echo esc_html($error); ?></div>
        <?php endif; ?>
        <form method="post" action="">
            <?php wp_nonce_field('gp_incassi_login'); ?>
            <input type="password" name="gp_incassi_password" placeholder="Password" autofocus required>
            <button type="submit">Accedi</button>
        </form>
    </div>
    <?php
    return;
}

// --- ACCESSO CONSENTITO: Mostra Dashboard Incassi ---

global $wpdb;
$table = $wpdb->prefix . 'prenotazioni_parcheggio';
$nonce = wp_create_nonce('gp_admin_nonce');

// Recupera tutti i dati per il mese corrente
$month = intval($_GET['gp_month'] ?? date('n'));
$year  = intval($_GET['gp_year'] ?? date('Y'));
$start = sprintf('%04d-%02d-01', $year, $month);
$end   = date('Y-m-t', strtotime($start));

$bookings = $wpdb->get_results($wpdb->prepare(
    "SELECT * FROM {$table} 
     WHERE (status = 'checkin' AND date_in <= %s AND date_out >= %s)
        OR (status = 'pagato' AND paid_at >= %s AND paid_at <= %s)
     ORDER BY COALESCE(paid_at,created_at) ASC",
    $end, $start, $start . ' 00:00:00', $end . ' 23:59:59'
), ARRAY_A);

$unknown_payments = (int)$wpdb->get_var("SELECT COUNT(*) FROM $table WHERE status='pagato' AND paid_at IS NULL");
$total = 0;
foreach ($bookings as $b) { if ($b['status'] === 'pagato') $total += floatval($b['price']); }

// Nomi mesi
$months = [
    1=>'Gennaio',2=>'Febbraio',3=>'Marzo',4=>'Aprile',5=>'Maggio',6=>'Giugno',
    7=>'Luglio',8=>'Agosto',9=>'Settembre',10=>'Ottobre',11=>'Novembre',12=>'Dicembre'
];
?>
<style>
.gp-incassi-wrap{max-width:1100px;margin:20px auto;padding:20px;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;}
.gp-incassi-wrap h2{margin:0 0 20px;font-size:22px;color:#1d2327;}
.gp-incassi-filters{display:flex;gap:12px;align-items:center;margin-bottom:20px;flex-wrap:wrap;}
.gp-incassi-filters label{font-size:14px;color:#646970;font-weight:500;}
.gp-incassi-filters select{padding:10px 16px;border:1px solid #c3c4c7;border-radius:6px;font-size:14px;background:#fff;min-height:44px;}
.gp-incassi-btn-filter{padding:10px 20px;background:#2271b1;color:#fff;border:none;border-radius:6px;font-size:14px;font-weight:600;cursor:pointer;min-height:44px;}
.gp-incassi-totale{background:linear-gradient(135deg,#2271b1,#135e96);color:#fff;padding:24px;border-radius:10px;margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;}
.gp-incassi-totale .label{font-size:14px;opacity:0.9;margin-bottom:4px;}
.gp-incassi-totale .value{font-size:32px;font-weight:700;}
.gp-incassi-stats{font-size:13px;opacity:0.85;}
.gp-incassi-list{display:flex;flex-direction:column;gap:12px;}
.gp-incassi-item{background:#fff;border:1px solid #c3c4c7;border-radius:10px;padding:18px;display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;}
.gp-incassi-item.status-checkin{border-left:4px solid #ff9800;}
.gp-incassi-item.status-pagato{border-left:4px solid #00a32a;}
.gp-incassi-info{flex:1;min-width:250px;}
.gp-incassi-info .plate{font-weight:700;font-size:18px;color:#1d2327;}
.gp-incassi-info .model{font-size:14px;color:#646970;}
.gp-incassi-info .client{font-size:13px;color:#646970;margin-top:4px;}
.gp-incassi-dates{display:flex;gap:20px;margin-top:8px;flex-wrap:wrap;}
.gp-incassi-dates .entry{font-size:13px;color:#333;}
.gp-incassi-dates .entry span{font-weight:600;}
.gp-incassi-price{font-size:20px;font-weight:700;color:#2271b1;min-width:80px;text-align:right;}
.gp-incassi-status{padding:4px 10px;border-radius:4px;font-size:12px;font-weight:600;}
.gp-incassi-status.checkin{background:#fff3cd;color:#856404;}
.gp-incassi-status.pagato{background:#d4edda;color:#155724;}
.gp-incassi-actions{display:flex;gap:8px;min-width:150px;justify-content:flex-end;}
.gp-incassi-btn-action{padding:10px 16px;border:none;border-radius:6px;font-size:14px;font-weight:500;cursor:pointer;min-height:44px;}
.gp-incassi-btn-action.pagato{background:#00a32a;color:#fff;}
.gp-incassi-btn-action.uncheckin{background:#dc3545;color:#fff;}
.gp-incassi-btn-action.delete{background:#c0392b;color:#fff;}
.gp-incassi-empty{text-align:center;padding:40px;color:#999;}
.gp-incassi-logout{font-size:13px;margin-top:20px;text-align:right;}
.gp-incassi-logout a{color:#2271b1;text-decoration:none;}
.gp-incassi-logout a:hover{text-decoration:underline;}
</style>
<div class="gp-incassi-wrap">
    <?php if ($unknown_payments): ?>
    <details style="margin:20px 0"><summary>Riconcilia pagamenti storici senza data (<?php echo (int)$unknown_payments; ?>)</summary>
        <p>Indica la data effettiva ricavata dalla ricevuta. Nessuna data viene attribuita automaticamente.</p>
        <?php $unknown_rows = $wpdb->get_results("SELECT id,code,price FROM $table WHERE status='pagato' AND paid_at IS NULL ORDER BY id LIMIT 100"); foreach ($unknown_rows as $row): ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:12px 0">
            <?php wp_nonce_field('gp_reconcile_payment'); ?>
            <input type="hidden" name="action" value="gp_reconcile_payment">
            <input type="hidden" name="booking_id" value="<?php echo (int)$row->id; ?>">
            <label><?php echo esc_html($row->code); ?> — € <?php echo esc_html($row->price); ?>
                <input type="datetime-local" name="paid_at" required aria-label="Data effettiva del pagamento">
            </label><button type="submit">Registra data pagamento</button>
        </form>
        <?php endforeach; ?>
    </details>
    <?php endif; ?>

    <?php if ($unknown_payments): ?><p class="notice notice-warning">Sono presenti <?php echo (int)$unknown_payments; ?> pagamenti storici senza data: esclusi dai totali mensili finché non vengono riconciliati.</p><?php endif; ?>
    <h2>Dashboard Incassi</h2>
    
    <div class="gp-incassi-filters">
        <label>Mese:</label>
        <select id="gp-incassi-month">
            <?php foreach($months as $num=>$name): ?>
            <option value="<?php echo $num; ?>" <?php echo $num==$month?'selected':'' ?>><?php echo $name; ?></option>
            <?php endforeach; ?>
        </select>
        <label>Anno:</label>
        <select id="gp-incassi-year">
            <?php for($y=date('Y')-2;$y<=date('Y')+2;$y++): ?>
            <option value="<?php echo $y; ?>" <?php echo $y==$year?'selected':'' ?>><?php echo $y; ?></option>
            <?php endfor; ?>
        </select>
        <button class="gp-incassi-btn-filter" id="gp-incassi-filter-btn">Filtra</button>
    </div>

    <div class="gp-incassi-totale">
        <div>
            <div class="label" id="gp-incassi-total-label">Totale <?php echo $months[$month]; ?> <?php echo $year; ?></div>
            <div class="value" id="gp-incassi-total-value">€ <?php echo number_format($total, 2, ',', '.'); ?></div>
        </div>
        <div class="gp-incassi-stats" id="gp-incassi-count"></div>
    </div>

    <div class="gp-incassi-list" id="gp-incassi-list">
        <?php if (empty($bookings)): ?>
            <p class="gp-incassi-empty">Nessuna prenotazione per <?php echo $months[$month]; ?> <?php echo $year; ?></p>
        <?php else: ?>
            <?php foreach($bookings as $b):
                $price = '€ '.number_format(floatval($b['price']), 2, ',', '.');
                $plate = $b['plate'] ?: 'N/D';
                $model = $b['model'] ?: 'N/D';
                $client = $b['name'] ?: 'N/D';
                $dateIn = $b['date_in'] ? date('d/m/Y', strtotime($b['date_in'])) : 'N/D';
                $timeIn = $b['time_in'] ? substr($b['time_in'], 0, 5) : '';
                $dateOut = $b['date_out'] ? date('d/m/Y', strtotime($b['date_out'])) : 'N/D';
                $timeOut = $b['time_out'] ? substr($b['time_out'], 0, 5) : '';
                $statusClass = $b['status']==='checkin'?'checkin':'pagato';
                $statusLabel = $b['status']==='checkin'?'Check-in':'Pagato';
            ?>
            <div class="gp-incassi-item status-<?php echo esc_attr($statusClass); ?>" data-id="<?php echo intval($b['id']); ?>" data-plate="<?php echo esc_attr($plate); ?>">
                <div class="gp-incassi-info">
                    <div class="plate"><?php echo htmlspecialchars($plate); ?></div>
                    <div class="model"><?php echo htmlspecialchars($model); ?></div>
                    <div class="client"><?php echo htmlspecialchars($client); ?></div>
                    <div class="gp-incassi-dates">
                        <div class="entry"><span>Arrivo:</span> <?php echo $dateIn; ?> <?php echo $timeIn; ?></div>
                        <div class="entry"><span>Partenza:</span> <?php echo $dateOut; ?> <?php echo $timeOut; ?></div>
                    </div>
                </div>
                <div class="gp-incassi-price"><?php echo $price; ?></div>
                <span class="gp-incassi-status <?php echo $statusClass; ?>"><?php echo $statusLabel; ?></span>
                <div class="gp-incassi-actions"></div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="gp-incassi-logout">
        <a href="#" onclick="gpLogout();return false;">Esci (logout)</a>
    </div>
</div>

<script>
var GP_INCASSI = {
    ajaxUrl: '<?php echo admin_url('admin-ajax.php'); ?>',
    nonce: '<?php echo $nonce; ?>'
};

function gpLoadIncassi() {
    var monthEl = document.getElementById('gp-incassi-month');
    var yearEl = document.getElementById('gp-incassi-year');
    if (!monthEl || !yearEl) return;
    
    var month = monthEl.value;
    var year = yearEl.value;
    var list = document.getElementById('gp-incassi-list');
    if (!list) return;
    
    list.innerHTML = '<p class="gp-incassi-empty">Caricamento...</p>';
    
    var xhr = new XMLHttpRequest();
    xhr.open('POST', GP_INCASSI.ajaxUrl, true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            try {
                var data = JSON.parse(xhr.responseText);
                if (data.success) {
                    gpRenderIncassi(data.data, data.total, month, year);
                } else {
                    list.innerHTML = '<p class="gp-incassi-empty" style="color:#dc3545;">Errore: ' + (data.data || 'sconosciuto') + '</p>';
                }
            } catch(e) {
                list.innerHTML = '<p class="gp-incassi-empty" style="color:#dc3545;">Errore parsing risposta</p>';
            }
        }
    };
    xhr.send('action=gp_get_incassi&gp_month=' + month + '&gp_year=' + year + '&nonce=' + GP_INCASSI.nonce);
}

function gpRenderIncassi(bookings, total, month, year) {
    var list = document.getElementById('gp-incassi-list');
    var countEl = document.getElementById('gp-incassi-count');
    var totalEl = document.getElementById('gp-incassi-total-value');
    
    var months = {1:'Gennaio',2:'Febbraio',3:'Marzo',4:'Aprile',5:'Maggio',6:'Giugno',7:'Luglio',8:'Agosto',9:'Settembre',10:'Ottobre',11:'Novembre',12:'Dicembre'};
    
    if (totalEl) {
        totalEl.textContent = '€ ' + total.toFixed(2).replace('.', ',');
    }
    // Aggiorna il titolo del mese
    var labelEl = document.getElementById('gp-incassi-total-label');
    if (labelEl) {
        labelEl.textContent = 'Totale ' + (months[month] || '') + ' ' + year;
    }
    if (countEl) {
        countEl.textContent = bookings.length + ' prenotazioni';
    }
    
    if (!bookings || bookings.length === 0) {
        list.innerHTML = '<p class="gp-incassi-empty">Nessuna prenotazione per ' + (months[month] || '') + ' ' + year + '</p>';
        return;
    }
    
    var html = '';
    for (var i = 0; i < bookings.length; i++) {
        var b = bookings[i];
        var plate = b.plate || 'N/D';
        var model = b.model || 'N/D';
        var client = b.name || 'N/D';
        
        var dateIn = b.date_in && b.date_in !== '0000-00-00' ? (() => { var p=b.date_in.split('-').map(Number); return new Date(p[0],p[1]-1,p[2]).toLocaleDateString('it-IT'); })() : 'N/D';
        var timeIn = b.time_in ? b.time_in.substring(0,5) : '';
        var dateOut = b.date_out && b.date_out !== '0000-00-00' ? (() => { var p=b.date_out.split('-').map(Number); return new Date(p[0],p[1]-1,p[2]).toLocaleDateString('it-IT'); })() : 'N/D';
        var timeOut = b.time_out ? b.time_out.substring(0,5) : '';
        
        var sc = b.status === 'checkin' ? 'checkin' : 'pagato';
        var sl = b.status === 'checkin' ? 'Check-in' : 'Pagato';
        var price = '€ ' + parseFloat(b.price).toFixed(2).replace('.', ',');
        
        var actions = '';
        if (b.status === 'checkin') {
            actions = '<button class="gp-incassi-btn-action pagato" data-id="' + b.id + '" data-action="pagato">Pagato</button>'
                    + '<button class="gp-incassi-btn-action uncheckin" data-id="' + b.id + '" data-action="uncheckin">Togli Check-in</button>';
        } else {
            actions = '<button class="gp-incassi-btn-action delete" data-id="' + b.id + '" data-action="delete" data-plate="' + plate + '">Elimina</button>';
        }
        
        html += '<div class="gp-incassi-item status-' + sc + '" data-id="' + b.id + '" data-plate="' + plate + '">'
            + '<div class="gp-incassi-info">'
                + '<div class="plate">' + plate + '</div>'
                + '<div class="model">' + model + '</div>'
                + '<div class="client">' + client + '</div>'
                + '<div class="gp-incassi-dates">'
                    + '<div class="entry"><span>Arrivo:</span> ' + dateIn + ' ' + timeIn + '</div>'
                    + '<div class="entry"><span>Partenza:</span> ' + dateOut + ' ' + timeOut + '</div>'
                + '</div>'
            + '</div>'
            + '<div class="gp-incassi-price">' + price + '</div>'
            + '<span class="gp-incassi-status ' + sc + '">' + sl + '</span>'
            + '<div class="gp-incassi-actions">' + actions + '</div>'
        + '</div>';
    }
    
    list.innerHTML = html;
    
    // Delega click sui bottoni azione (evita inline onclick)
    document.addEventListener('click', function(e) {
        var btn = e.target.closest('.gp-incassi-btn-action[data-id]');
        if (!btn) return;
        e.preventDefault();
        var id = parseInt(btn.getAttribute('data-id'), 10);
        var action = btn.getAttribute('data-action');
        if (action && action !== 'delete' && !isNaN(id)) {
            gpDoAction(id, action);
        } else if (action === 'delete' && !isNaN(id)) {
            var plate = btn.getAttribute('data-plate') || 'Questa prenotazione';
            gpDeleteBooking(id, plate);
        }
    });
}

function gpDoAction(id, action) {
    var xhr = new XMLHttpRequest();
    xhr.open('POST', GP_INCASSI.ajaxUrl, true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            try {
                var data = JSON.parse(xhr.responseText);
                if (data.success) {
                    gpLoadIncassi();
                } else {
                    alert(data.data || 'Errore');
                }
            } catch(e) {
                alert('Errore');
            }
        }
    };
    xhr.send('action=gp_action_booking&booking_id=' + id + '&gp_action=' + action + '&nonce=' + GP_INCASSI.nonce);
}

function gpDeleteBooking(id, plate) {
    if (!confirm('Sei sicuro di voler eliminare definitivamente ' + plate + '? Questa azione non può essere annullata.')) return;
    
    var xhr = new XMLHttpRequest();
    xhr.open('POST', GP_INCASSI.ajaxUrl, true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            try {
                var data = JSON.parse(xhr.responseText);
                if (data.success) {
                    alert('Prenotazione eliminata.');
                    gpLoadIncassi();
                } else {
                    alert(data.data || 'Errore cancellazione');
                }
            } catch(e) {
                alert('Errore');
            }
        }
    };
    xhr.send('action=gp_delete_incassi&booking_id=' + id + '&nonce=' + GP_INCASSI.nonce);
}

function gpLogout() {
    if (!confirm('Vuoi uscire dalla dashboard incassi?')) return;
    fetch(GP_INCASSI.ajaxUrl, {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=gp_logout_incassi&nonce=' + GP_INCASSI.nonce
    })
    .then(r => location.reload())
    .catch(() => location.reload());
}

// Event listeners
document.addEventListener('DOMContentLoaded', function() {
    var filterBtn = document.getElementById('gp-incassi-filter-btn');
    if (filterBtn) {
        filterBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            gpLoadIncassi();
        });
    }
    setTimeout(gpLoadIncassi, 100);
});
</script>
