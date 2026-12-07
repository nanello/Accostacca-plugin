/* ============================================
   {{accosta_name}} - Admin & Frontend Calendar JS
   ============================================ */
document.addEventListener('DOMContentLoaded', function() {
    // ============================================
    //  CONFIGURAZIONE & STATO
    // ============================================
    // Inizializza stato con la data corrente (i selettori sono stati rimossi)
    const now = new Date();
    const state = {
        currentMonth: now.getMonth() + 1,
        currentYear: now.getFullYear(),
        lastTimestamp: '1970-01-01 00:00:00',
        calendar: null,
        pollingInterval: null
    };

    // ============================================
    //  POPOLA SELECT ORARI (00:00 → 23:30)
    // ============================================
    function populateTimeSelect(selectId, value = '') {
        const sel = document.getElementById(selectId);
        if (!sel) return;
        
        sel.innerHTML = '';
        for (let h = 0; h < 24; h++) {
            for (let m = 0; m < 60; m += 30) {
                const timeStr = `${String(h).padStart(2,'0')}:${String(m).padStart(2,'0')}`;
                const opt = document.createElement('option');
                opt.value = timeStr;
                opt.textContent = timeStr;
                if (timeStr === value) opt.selected = true;
                sel.appendChild(opt);
            }
        }
    }

    const timeInSel = document.getElementById('edit_time_in');
    const timeOutSel = document.getElementById('edit_time_out');
    if (timeInSel) populateTimeSelect('edit_time_in');
    if (timeOutSel) populateTimeSelect('edit_time_out');

    // ============================================
    //  TAB SWITCHING
    // ============================================
    document.querySelectorAll('.nav-tab').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.nav-tab').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            
            const view = btn.dataset.view;
            document.querySelectorAll('.gp-view-container, .gp-front-cal--view').forEach(c => {
                c.classList.remove('active');
                c.classList.remove('gp-front-cal--active');
                c.style.display = 'none';
            });
            
            const calendarWrap = document.getElementById('gp-calendar-wrap');
            const listWrap = document.getElementById('gp-list-wrap');
            
            if (view === 'calendar' && calendarWrap) {
                calendarWrap.classList.add('active');
                calendarWrap.classList.add('gp-front-cal--active');
                calendarWrap.style.display = 'block';
            }
            if (view === 'list' && listWrap) {
                listWrap.classList.add('active');
                listWrap.classList.add('gp-front-cal--active');
                listWrap.style.display = 'block';
            }

            if (view === 'calendar' && state.calendar) {
                setTimeout(() => state.calendar.updateSize(), 100);
            } else if (view === 'list') {
                fetchBookings();
            }
        });
    });

    // ============================================
    //  ESCAPE (XSS protection per dati utente DB)
    // ============================================
    function gpEsc(s) { return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

    function renderAdminHours(booking) {
        const box=document.getElementById('gp-hours-admin');
        if (!box) return;
        box.replaceChildren();
        const warnings=window.GPBookingHours && GP_ADMIN.hours ? window.GPBookingHours.evaluate(booking,GP_ADMIN.hours) : (booking.hours_warning || []);
        box.hidden=!warnings.length;
        if (!warnings.length) return;
        const title=document.createElement('strong');title.textContent='Fuori orario — accesso da concordare';box.appendChild(title);
        if (window.GPBookingHours && GP_ADMIN.hours) window.GPBookingHours.lines(warnings,'it',GP_ADMIN.hours).forEach(line=>{
            const p=document.createElement('p');p.textContent=line;box.appendChild(p);
        });
    }
    const hoursForm=document.getElementById('gp-edit-form');
    if (hoursForm) ['input','change'].forEach(event=>hoursForm.addEventListener(event,()=>{
        const booking={};for(const key of ['date_in','time_in','date_out','time_out']) booking[key]=document.getElementById('edit_'+key)?.value || '';
        renderAdminHours(booking);
    }));

    // ============================================
    //  FETCH DATI
    // ============================================
    
    // Helper: aggiunge 1 giorno a una data YYYY-MM-DD (FullCalendar end è esclusivo)
    function addOneDay(dateStr) {
        if (!dateStr || dateStr.length < 10) return '';
        const parts = dateStr.substring(0, 10).split('-');
        const d = new Date(parseInt(parts[0]), parseInt(parts[1]) - 1, parseInt(parts[2]) + 1);
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }
    
    async function fetchBookings(force = false) {
        showLoading(true);
        
        try {
            const res = await fetch(GP_ADMIN.ajaxUrl, {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: new URLSearchParams({
                    action: 'gp_get_bookings',
                    month: state.currentMonth,
                    year: state.currentYear,
                    nonce: GP_ADMIN.nonce
                })
            });
            const data = await res.json();
            
            if (data.success) {
                renderList(data.data);
                
                if (state.calendar) {
                    // Rimuovi tutti gli eventi esistenti e ricostruisci da zero
                    state.calendar.removeAllEvents();
                    const events = data.data.map(b => {
                        return {
                            id: b.id, code: b.code,
                            title: (b.hours_warning?.length ? '⚠ ' : '') + (b.plate || 'N/D') + ' - ' + (b.model || 'N/D'),
                            start: b.date_in,
                            // FIX: end è esclusivo in FullCalendar, aggiungo +1 giorno
                            end: addOneDay(b.date_out),
                            backgroundColor: b.parking_type === 'daily' ? '#0066cc' : '#ff9800',
                            borderColor: b.parking_type === 'daily' ? '#0066cc' : '#ff9800',
                            extendedProps: { name: b.name, plate: b.plate, model: b.model, price: b.price, status: b.status, time_in: b.time_in, time_out: b.time_out, note: b.note, parking_type: b.parking_type }
                        };
                    });
                    // Aggiungi eventi uno per uno con addEvent
                    events.forEach(ev => state.calendar.addEvent(ev));
                    
                    // Forza il render e il ridimensionamento del calendario
                    state.calendar.render();
                    setTimeout(() => {
                        state.calendar.updateSize();
                    }, 100);
                }
                state.lastTimestamp = data.timestamp || state.lastTimestamp;
            }
        } catch (err) {
            console.error('fetchBookings error:', err);
        } finally {
            showLoading(false);
        }
    }

    // ============================================
    //  RENDER LISTA GIORNALIERA
    // ============================================
    function renderList(bookings) {
        const container = document.getElementById('gp-list-content');
        if (!container) return;
        
        if (!bookings || bookings.length === 0) {
            container.innerHTML = '<p style="text-align:center;padding:40px;color:#888;">Nessuna prenotazione per il mese selezionato.</p>';
            return;
        }

        const grouped = {};
        bookings.forEach(b => {
            if (!grouped[b.date_in]) grouped[b.date_in] = [];
            grouped[b.date_in].push(b);
        });

        let html = '';
        Object.keys(grouped).sort().forEach(day => {
            const dateObj = new Date(day);
            const dayName = dateObj.toLocaleDateString('it-IT', { weekday: 'long', day: 'numeric', month: 'long' });
            html += `<div class="gp-list-day-group gp-front-cal--day-group">
                <div class="gp-list-day-header gp-front-cal--day-header"><span>${dayName}</span><span>${grouped[day].length} prenotazioni</span></div>`;
            
            grouped[day].forEach(b => {
                const checkinClass = b.status === 'checkin' ? 'checkin' : '';
                let actionsHtml = '';
                const safeId = parseInt(b.id, 10);
                
                actionsHtml += `<button class="gp-btn-edit gp-front-cal--btn-edit" data-id="${safeId}">Modifica</button>`;
                
                if (b.status === 'confermata') {
                    actionsHtml += `<button class="gp-btn-checkin gp-front-cal--btn-checkin" data-id="${safeId}">Check-in</button>`;
                } else if (b.status === 'checkin') {
                    actionsHtml += `<button class="gp-btn-paid gp-front-cal--btn-paid" data-id="${safeId}" data-action="pagato">Pagato</button>`;
                    actionsHtml += `<button class="gp-btn-uncheckin gp-front-cal--btn-uncheckin" data-id="${safeId}" data-action="uncheckin">Togli Check-in</button>`;
                }
                
                actionsHtml += `<button class="gp-btn-delete gp-front-cal--btn-delete" data-id="${safeId}" title="Cancella">&#128465;</button>`;
                
                const dateStr = b.date_in ? (b.date_in.substring(8,10) + '/' + b.date_in.substring(5,7) + (b.date_out ? ' → ' + b.date_out.substring(8,10) + '/' + b.date_out.substring(5,7) : '')) : '';
                html += `<div class="gp-list-item gp-front-cal--list-item ${checkinClass}" data-id="${safeId}">
                    <div class="gp-list-code gp-front-cal--code">${gpEsc(b.code)}</div>
                    <div class="gp-list-info gp-front-cal--info">
                        <strong>${gpEsc(b.name)}</strong> | ${gpEsc(b.plate || 'N/D')} (${gpEsc(b.model || 'N/D')})<br>
                        ${dateStr} ${b.time_in || '--:--'} → ${b.time_out || '--:--'} | € ${parseFloat(b.price).toFixed(2)}<br>
                        <small>${gpEsc(b.status)}</small>
                        ${b.hours_warning?.length ? '<br><strong style="color:#805015;">⚠ Fuori orario — da concordare</strong>' : ''}
                    </div>
                    <div class="gp-list-actions gp-front-cal--actions">
                        ${actionsHtml}
                    </div>
                </div>`;
            });
            html += '</div>';
        });

        container.innerHTML = html;

        // Event delegation for all action buttons (replaces inline onclick)
        container.querySelectorAll('.gp-list-actions .gp-btn-edit').forEach(btn => {
            btn.addEventListener('click', function() { gpOpenEditModal(parseInt(this.dataset.id, 10)); });
        });
        container.querySelectorAll('.gp-list-actions .gp-btn-checkin').forEach(btn => {
            btn.addEventListener('click', function() { gpToggleCheckIn(parseInt(this.dataset.id, 10), this); });
        });
        container.querySelectorAll('.gp-list-actions .gp-btn-paid').forEach(btn => {
            btn.addEventListener('click', function() { gpDoListAction(parseInt(this.dataset.id, 10), 'pagato', this); });
        });
        container.querySelectorAll('.gp-list-actions .gp-btn-uncheckin').forEach(btn => {
            btn.addEventListener('click', function() { gpDoListAction(parseInt(this.dataset.id, 10), 'uncheckin', this); });
        });
        container.querySelectorAll('.gp-list-actions .gp-btn-delete').forEach(btn => {
            btn.addEventListener('click', function() { gpDeleteBooking(parseInt(this.dataset.id, 10)); });
        });
    }

    // ============================================
    //  ACTION LOCK (prevenire double-click)
    // ============================================
    const actionLocks = {};

    async function gpPerformAction(bookingId, action, retryCount = 0) {
        const lockKey = bookingId + '_' + action;
        if (actionLocks[lockKey]) {
            return { success: false, error: 'Azione già in corso' };
        }
        actionLocks[lockKey] = true;

        try {
            const res = await fetch(GP_ADMIN.ajaxUrl, {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: new URLSearchParams({ action: 'gp_action_booking', booking_id: bookingId, gp_action: action, nonce: GP_ADMIN.nonce })
            });
            const data = await res.json();

            if (data.success) {
                return { success: true, data: data };
            } else {
                // Retry una volta con 500ms di delay
                if (retryCount < 1) {
                    await new Promise(r => setTimeout(r, 500));
                    return await gpPerformAction(bookingId, action, retryCount + 1);
                }
                return { success: false, error: data.data };
            }
        } catch (err) {
            if (retryCount < 1) {
                await new Promise(r => setTimeout(r, 500));
                return await gpPerformAction(bookingId, action, retryCount + 1);
            }
            return { success: false, error: err.message };
        } finally {
            actionLocks[lockKey] = false;
        }
    }

    // ============================================
    //  CHECK-IN (da lista)
    // ============================================
    window.gpToggleCheckIn = async function(id, btn) {
        btn.disabled = true;
        btn.textContent = '...';
        try {
            const result = await gpPerformAction(id, 'checkin');
            if (result.success) {
                await fetchBookings(); // Ricarica lista e calendario
            } else {
                alert(result.error || 'Errore');
            }
        } catch (err) {
            console.error('gpToggleCheckIn error:', err);
        } finally {
            btn.disabled = false;
        }
    };

    window.gpDoListAction = async function(id, action, btn) {
        if (btn) { btn.disabled = true; btn.textContent = '...'; }
        try {
            const result = await gpPerformAction(id, action);
            if (result.success) {
                await fetchBookings();
            } else {
                alert(result.error || 'Errore aggiornamento');
            }
        } catch (err) {
            console.error('gpDoListAction error:', err);
        } finally {
            if (btn) { btn.disabled = false; }
        }
    };

    // ============================================
    //  CANCELLA
    // ============================================
    window.gpDeleteBooking = async function(id) {
        if (!confirm('Sei sicuro di voler eliminare questa prenotazione?')) { return; }
        try {
            const res = await fetch(GP_ADMIN.ajaxUrl, {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: new URLSearchParams({ action: 'gp_delete_booking', booking_id: id, nonce: GP_ADMIN.nonce })
            });
            const data = await res.json();
            if (data.success) {
                alert('Prenotazione eliminata con successo.');
                fetchBookings();
            } else { alert('Errore: ' + (data.data || 'Operazione fallita.')); }
        } catch (err) {
            console.error('gpDeleteBooking error:', err);
        }
    };

    // ============================================
    //  MODALE EDIT
    // ============================================
    // Funzioni per gestire visibilità footer/toolbar
    function hideNonModalElements(hide) {
        const container = document.querySelector('.gp-front-cal');
        if (container) {
            if (hide) {
                container.classList.add('gp-modal-open');
            } else {
                container.classList.remove('gp-modal-open');
            }
        }
    }

    window.gpOpenEditModal = async function(id) {
        showLoading(true);
        try {
            const res = await fetch(GP_ADMIN.ajaxUrl, {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: new URLSearchParams({ action: 'gp_get_bookings', month: state.currentMonth, year: state.currentYear, nonce: GP_ADMIN.nonce })
            });
            const data = await res.json();
            const booking = data.data.find(b => b.id == id);
            if (!booking) {
                showLoading(false);
                return;
            }

            const els = {
                booking_id: document.getElementById('edit_booking_id'),
                code: document.getElementById('edit_code'),
                name: document.getElementById('edit_name'),
                email: document.getElementById('edit_email'),
                phone: document.getElementById('edit_phone'),
                plate: document.getElementById('edit_plate'),
                model: document.getElementById('edit_model'),
                date_in: document.getElementById('edit_date_in'),
                date_out: document.getElementById('edit_date_out'),
                price: document.getElementById('edit_price'),
                status: document.getElementById('edit_status'),
                notes: document.getElementById('edit_notes'),
                nonce: document.getElementById('edit_nonce')
            };

            if (els.booking_id) els.booking_id.value = booking.id;
            if (els.code) els.code.value = booking.code;
            if (els.name) els.name.value = booking.name;
            if (els.email) els.email.value = booking.email;
            if (els.phone) els.phone.value = booking.phone;
            if (els.plate) els.plate.value = booking.plate;
            if (els.model) els.model.value = booking.model;
            if (els.date_in) els.date_in.value = booking.date_in;
            if (els.date_out) els.date_out.value = booking.date_out;
            if (els.price) els.price.value = booking.price;
            if (els.status) els.status.value = booking.status;
            if (els.notes) els.notes.value = booking.note;
            if (els.nonce) els.nonce.value = GP_ADMIN.nonce;

            if (timeInSel) populateTimeSelect('edit_time_in', booking.time_in ? booking.time_in.substring(0, 5) : '');
            if (timeOutSel) populateTimeSelect('edit_time_out', booking.time_out ? booking.time_out.substring(0, 5) : '');

            const periodFields = ['edit_date_in', 'edit_time_in', 'edit_date_out', 'edit_time_out'];
            const initialPeriod = periodFields.map(id => document.getElementById(id)?.value || '');
            const updatePriceMode = () => {
                const custom = booking.vehicle_type === 'personalizzato';
                const changed = !custom && periodFields.some((id, i) => (document.getElementById(id)?.value || '') !== initialPeriod[i]);
                if (els.price) {
                    els.price.readOnly = changed;
                    els.price.title = changed ? 'Il prezzo viene ricalcolato al salvataggio con le tariffe del garage.' : '';
                    let hint = document.getElementById('edit-price-recalculation');
                    if (!hint) {
                        hint = document.createElement('p'); hint.id = 'edit-price-recalculation';
                        hint.setAttribute('role', 'status'); els.price.insertAdjacentElement('afterend', hint);
                    }
                    hint.textContent = custom ? 'Importo fisso concordato: cambia solo modificando manualmente il prezzo.' : changed ? 'Date o orari modificati: il prezzo sarà ricalcolato al salvataggio.' : '';
                }
            };
            periodFields.forEach(id => {
                const field = document.getElementById(id);
                if (field) field.oninput = updatePriceMode;
            });
            updatePriceMode();

            renderAdminHours(booking);

            // Aggiorna bottoni azione
            gpUpdateEditActions(booking.status.trim(), booking.id);

            const modal = document.getElementById('gp-edit-modal');
            if (modal) {
                modal.classList.add('open');
                hideNonModalElements(true);
            }

        } catch (err) {
            alert('Errore caricamento: ' + err.message);
        } finally {
            showLoading(false);
        }
    };

    function gpUpdateEditActions(status, id) {
        const container = document.getElementById('edit-action-buttons');
        if (!container) return;
        
        let html = '';
        if (status === 'confermata') {
            html += '<button type="button" class="gp-action-btn" data-action="checkin" style="width:100%;padding:12px;background:#00a32a;color:#fff;border:none;border-radius:6px;font-size:15px;font-weight:600;cursor:pointer;margin-bottom:8px;">Check-in</button>';
        } else if (status === 'checkin') {
            html += '<button type="button" class="gp-action-btn" data-action="pagato" style="width:100%;padding:12px;background:#2271b1;color:#fff;border:none;border-radius:6px;font-size:15px;font-weight:600;cursor:pointer;margin-bottom:8px;">Pagato</button>';
            html += '<button type="button" class="gp-action-btn" data-action="uncheckin" style="width:100%;padding:12px;background:#dc3545;color:#fff;border:none;border-radius:6px;font-size:14px;font-weight:600;cursor:pointer;">Togli Check-in</button>';
        }
        container.innerHTML = html;
        
        // Aggiungi listener per i pulsanti (evita problemi di scope onclick inline)
        container.querySelectorAll('.gp-action-btn').forEach(btn => {
            btn.addEventListener('click', function(event) {
                event.preventDefault(); // A status action must never submit the edit form with its old status.
                gpDoEditAction(id, this.dataset.action);
            });
        });
    }

    function gpDoEditAction(id, action) {
        
        gpPerformAction(id, action)
        .then(result => {
            if (result.success) {
                // Small delay per确保 DB write is visible
                setTimeout(() => {
                    const modal = document.getElementById('gp-edit-modal');
                    if (modal) modal.classList.remove('open');
                    hideNonModalElements(false);
                    fetchBookings(); // Ricarica tutto
                }, 300);
            } else {
                alert(result.error || 'Errore aggiornamento');
            }
        })
        .catch(err => {
            alert('Errore di rete: ' + err.message);
        });
    }

    document.querySelectorAll('.gp-modal-close, .gp-front-cal--modal-close').forEach(btn => {
        btn.addEventListener('click', () => {
            const modal = document.getElementById('gp-edit-modal');
            if (modal) {
                modal.classList.remove('open');
                hideNonModalElements(false);
            }
        });
    });
    document.getElementById('gp-edit-modal').addEventListener('click', (e) => {
        if (e.target.id === 'gp-edit-modal') {
            e.currentTarget.classList.remove('open');
            hideNonModalElements(false);
        }
    });

    document.getElementById('gp-edit-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const saveBtn = document.querySelector('.gp-front-cal--btn-save, .btn-save');
        if (!saveBtn) return;
        saveBtn.disabled = true; saveBtn.textContent = 'Salvataggio...';

        const bookingId = document.getElementById('edit_booking_id')?.value;
        const params = new URLSearchParams({
            action: 'gp_update_booking',
            booking_id: bookingId || '',
            nonce: GP_ADMIN.nonce,
            name: document.getElementById('edit_name')?.value || '',
            email: document.getElementById('edit_email')?.value || '',
            phone: document.getElementById('edit_phone')?.value || '',
            plate: document.getElementById('edit_plate')?.value || '',
            model: document.getElementById('edit_model')?.value || '',
            date_in: document.getElementById('edit_date_in')?.value || '',
            time_in: document.getElementById('edit_time_in')?.value || '',
            date_out: document.getElementById('edit_date_out')?.value || '',
            time_out: document.getElementById('edit_time_out')?.value || '',
            price: document.getElementById('edit_price')?.value || '0',
            status: document.getElementById('edit_status')?.value || 'confermata',
            notes: document.getElementById('edit_notes')?.value || ''
        });

        try {
            const res = await fetch(GP_ADMIN.ajaxUrl, {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: params
            });
            const data = await res.json();
            if (data.success) {
                alert('Prenotazione aggiornata con successo!');
                document.getElementById('gp-edit-modal').classList.remove('open');
                hideNonModalElements(false);
                fetchBookings();
            } else { alert('Errore: ' + (data.data || 'Operazione fallita.')); }
        } catch (err) {
            console.error('gpEditSubmit error:', err);
        } finally {
            saveBtn.disabled = false; saveBtn.textContent = 'Salva Modifiche';
        }
    });

    document.querySelector('.gp-front-cal--btn-delete')?.addEventListener('click', async function() {
        const id = document.getElementById('edit_booking_id')?.value;
        if (!id) return;
        if (!confirm('Sei sicuro di voler eliminare questa prenotazione?')) { return; }
        try {
            const res = await fetch(GP_ADMIN.ajaxUrl, {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: new URLSearchParams({ action: 'gp_delete_booking', booking_id: id, nonce: GP_ADMIN.nonce })
            });
            const data = await res.json();
            if (data.success) {
                alert('Prenotazione eliminata con successo.');
                document.getElementById('gp-edit-modal').classList.remove('open');
                hideNonModalElements(false);
                fetchBookings();
            } else { alert('Errore: ' + (data.data || 'Operazione fallita.')); }
        } catch (err) {
            console.error('gpDeleteFromEdit error:', err);
        }
    });

    // ============================================
    //  FULLCALENDAR INIT
    // ============================================
    if (typeof FullCalendar !== 'undefined') {
        state.calendar = new FullCalendar.Calendar(document.getElementById('gp-calendar'), {
            initialView: 'dayGridMonth',
            locale: 'it',
            headerToolbar: false, // Disabilito header di FC, uso toolbar custom
            editable: false,
            selectable: true,
            dayMaxEvents: 2,
            firstDay: 1, // Lunedì = prima colonna
            events: [],
            
            // Aggiorna stato e toolbar quando si naviga col calendario
            datesSet: function(dateInfo) {
                state.currentMonth = dateInfo.view.currentStart.getMonth() + 1;
                state.currentYear = dateInfo.view.currentStart.getFullYear();
                updateToolbarTitle(dateInfo.view.currentStart);
                fetchBookings();
            },

            eventClick: function(info) {
                if (info.jsEvent.target.classList.contains('fc-more-link')) {
                    gpShowDayOverflow(info.dateStr);
                } else {
                    gpOpenEditModal(info.event.id);
                }
            }
        });
        state.calendar.render();

        // Aggiorna titolo iniziale
        updateToolbarTitle(new Date());

        // Nascondi completamente la toolbar FC residua
        const calendarEl = document.getElementById('gp-calendar');
        calendarEl.querySelectorAll('.fc-header-toolbar, .fc-toolbar-chrome, .fc-today-button').forEach(el => el.remove());

        // Listener bottoni custom
        const prevBtn = document.querySelector('.gp-cal-prev');
        const nextBtn = document.querySelector('.gp-cal-next');
        if (prevBtn) prevBtn.addEventListener('click', function() {
            state.calendar.prev();
        });
        if (nextBtn) nextBtn.addEventListener('click', function() {
            state.calendar.next();
        });
    }

    // Funzione per aggiornare il titolo del mese
    function updateToolbarTitle(date) {
        const titleEl = document.querySelector('.gp-cal-title');
        if (titleEl) {
            const monthName = date.toLocaleDateString('it-IT', { month: 'long', year: 'numeric' });
            titleEl.textContent = monthName.charAt(0).toUpperCase() + monthName.slice(1);
        }
    }

    // ============================================
    //  MODALE OVERFLOW GIORNO (se >5 prenotazioni)
    // ============================================
    window.gpShowDayOverflow = async function(dateStr) {
        showLoading(true);
        try {
            const res = await fetch(GP_ADMIN.ajaxUrl, {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: new URLSearchParams({ action: 'gp_get_bookings', month: state.currentMonth, year: state.currentYear, nonce: GP_ADMIN.nonce })
            });
            const data = await res.json();
            const dayBookings = data.data.filter(b => b.date_in === dateStr);
            
            if (!dayBookings || dayBookings.length === 0) {
                showLoading(false);
                alert('Nessuna prenotazione per questo giorno.');
                return;
            }

            const dateObj = new Date(dateStr);
            const dayName = dateObj.toLocaleDateString('it-IT', { weekday: 'long', day: 'numeric', month: 'long' });

            let html = `<div class="gp-front-cal--modal open" id="gp-overflow-modal">
                <div class="gp-front-cal--modal-content gp-overflow-modal-content">
                    <div class="gp-front-cal--modal-header gp-overflow-day-header">
                        <h3>${dayName}</h3>
                        <button class="gp-front-cal--modal-close">&times;</button>
                    </div>
                    <div class="gp-front-cal--overflow-list gp-overflow-list">`;

            dayBookings.sort((a, b) => (a.time_in || '').localeCompare(b.time_in || ''));
            dayBookings.forEach(b => {
                const safeId = parseInt(b.id, 10);
                html += `<div class="gp-front-cal--overflow-item gp-overflow-item" data-id="${safeId}">
                    <div class="gp-front-cal--overflow-time gp-overflow-time">${b.time_in || '--:--'} → ${b.time_out || '--:--'}</div>
                    <div class="gp-front-cal--overflow-info gp-overflow-info">
                        <strong>${gpEsc(b.plate || 'N/D')} - ${gpEsc(b.model || 'N/D')}</strong><br>
                        <small>${gpEsc(b.name)} | ${gpEsc(b.status)} | € ${parseFloat(b.price).toFixed(2)}</small>
                    </div>
                </div>`;
            });

            html += '</div></div></div>';
            document.body.insertAdjacentHTML('beforeend', html);
            
            // Attach click handler for overflow items
            document.querySelectorAll('.gp-overflow-item').forEach(item => {
                item.addEventListener('click', function() {
                    const modal = document.getElementById('gp-overflow-modal');
                    if (modal) modal.classList.remove('open');
                    gpOpenEditModal(parseInt(this.dataset.id, 10));
                });
            });
            
            // Attach close handler for overflow modal close button
            const overflowClose = document.querySelector('#gp-overflow-modal .gp-front-cal--modal-close');
            if (overflowClose) {
                overflowClose.addEventListener('click', function() {
                    const modal = document.getElementById('gp-overflow-modal');
                    if (modal) modal.classList.remove('open');
                });
            }
            
        } catch (err) {
            console.error('gpShowDayOverflow error:', err);
        } finally {
            showLoading(false);
        }
    };

    // ============================================
    //  POLLING (60s)
    // ============================================
    function startPolling() {
        state.pollingInterval = setInterval(async () => {
            try {
                const res = await fetch(GP_ADMIN.ajaxUrl, {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: new URLSearchParams({ action: 'gp_poll_new_bookings', since: state.lastTimestamp, nonce: GP_ADMIN.nonce })
                });
                const data = await res.json();
                if (data.success && data.data.length > 0) {
                    state.lastTimestamp = data.timestamp;
                    fetchBookings();
                }
            } catch (err) {
                // Silently ignore polling errors
            }
        }, 60000);
    }

    // ============================================
    //  UTILITIES
    // ============================================
    function showLoading(show) {
        const loading = document.getElementById('gp-loading');
        if (loading) loading.style.display = show ? 'flex' : 'none';
    }

    // ============================================
    //  INIT
    // ============================================
    // Popola il campo nonce nell'HTML
    const nonceField = document.getElementById('edit_nonce');
    if (nonceField) nonceField.value = GP_ADMIN.nonce;

    fetchBookings();
    startPolling();
});
