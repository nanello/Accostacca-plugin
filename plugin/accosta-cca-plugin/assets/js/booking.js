// ============================================
    //  TRADUZIONI
    // ============================================
    const I18N = {
        it: {
            headerTitle: 'Accosta ccà',
            headerSub: 'Prenota il tuo posto',
            parkingHourly: 'Orario',
            parkingDaily: 'Giornaliero',
            vehicleMoto: 'Moto e scooter',
            vehiclePiccola: 'Auto compatte',
            vehicleGrande: 'Auto medie e grandi',
            vehicleLusso: 'Veicoli extra-large',
            vehicleSelect: 'Seleziona tipologia di veicolo',
            labelDate: 'Data',
            labelArrival: 'Arrivo',
            labelDeparture: 'Partenza',
            labelArrivalDate: 'Data arrivo',
            labelArrivalTime: 'Ora arrivo',
            labelDepartureDate: 'Data partenza',
            labelDepartureTime: 'Ora partenza',
            placeholderName: 'Nome e Cognome',
            placeholderPhone: 'Numero',
            labelPhone: 'Telefono',
            placeholderEmail: 'Email',
            placeholderPlateModel: 'Targa (es. AB123CD)',
            placeholderNote: 'Note (opzionale)',
            privacyCheck: 'Ho letto e accetto la <a href="/privacy-policy/" target="_blank">Privacy Policy</a>',
            errorPrivacy: 'Devi accettare la Privacy Policy per continuare.',
            tooltipPlateModel: 'Marca e modello sono già indicati nel passaggio precedente. Inserisci solo la targa.',
            errorName: 'Inserisci nome e cognome',
            errorPhone: 'Inserisci un numero valido',
            errorEmail: 'Inserisci un\'email valida',
            errorPlateModel: 'Inserisci la targa',
            preventivoLabel: 'Totale stimato',
            submitBtn: 'Avanti',
            backToStep1: 'Torna indietro',
            newBooking: 'Nuova Prenotazione',
            successTitle: 'Prenotazione Confermata!',
            successMsg1: 'Grazie per la prenotazione.',
            successMsg2: 'Trovi il codice prenotazione qui sotto:',
            successMsg3: ' Riceverai una email di conferma',
            successMsg4: 'a breve con tutti i dettagli.',
            detailPlaceholder: 'Seleziona i dettagli',
            detailSelectDateHourly: 'Seleziona data e orari',
            detailSelectDateDaily: 'Seleziona date di arrivo e partenza',
            detailDepartureAfter: 'La data partenza deve essere successiva',
            alertSelectVehicle: 'Seleziona la tipologia di veicolo.',
            alertDateHourly: 'Seleziona data e orari di parcheggio.',
            alertTimeOrder: "L'orario di partenza deve essere successivo all'arrivo.",
            alertDates: 'Seleziona le date di arrivo e partenza.',
            alertDateOrder: 'La data di partenza deve essere successiva all\'arrivo.',
            testBtn: 'Prenotazioni',
            modalTitle: 'Prenotazioni Salvate',
            modalEmpty: 'Nessuna prenotazione salvata',
            modalCount: 'Totale prenotazioni: ',
            reviewTitle: 'Riepilogo Prenotazione',
            reviewParking: 'Tipologia',
            reviewVehicle: 'Veicolo',
            reviewDates: 'Date',
            reviewCustomer: 'Cliente',
            reviewPhone: 'Telefono',
            reviewEmail: 'Email',
            reviewNotes: 'Note',
            reviewTotal: 'Totale',
            reviewBack: 'Torna indietro',
            reviewConfirm: 'Conferma',
            reviewParkingHourly: 'Orario',
            reviewParkingDaily: 'Giornaliero',
            reviewVehicleMoto: 'Moto e scooter',
            reviewVehiclePiccola: 'Auto compatte',
            reviewVehicleGrande: 'Auto medie e grandi',
            reviewVehicleLusso: 'Veicoli extra-large',
            reviewDateError: 'Seleziona correttamente data e orari',
            reviewTimeError: 'Orario partenza deve essere successivo (o uguale per overnight)',
            qrLabel: 'Scansiona per verificare la prenotazione',
            recapParking: 'Tipo',
            recapVehicle: 'Veicolo',
            recapDates: 'Date',
            labelPlateModel: 'Targa',
            rateMoto: { hourly: '\u20ac2/h, max \u20ac10', daily: '\u20ac15/notte' },
            ratePiccola: { hourly: '\u20ac3/h, max \u20ac20', daily: '\u20ac25/notte' },
            rateGrande: { hourly: '\u20ac4/h, max \u20ac25', daily: '\u20ac30/notte' },
            rateLusso: { hourly: '\u20ac5/h, max \u20ac40', daily: '\u20ac50/notte' },
            rateFirstHour: '1\u00ba ora',
            rateNextHours: 'seguenti',
            ratePerHour: '/h',
            ratePerNight: '/notte',
            rateMaxDay: 'max',
            sizePiccola: '',
            sizeGrande: ''
        },
        en: {
            headerTitle: 'Accosta ccà',
            headerSub: 'Book Your Space',
            parkingHourly: 'Hourly',
            parkingDaily: 'Daily',
            vehicleMoto: 'Motorcycles and scooters',
            vehiclePiccola: 'Compact cars',
            vehicleGrande: 'Medium and large cars',
            vehicleLusso: 'Extra-large vehicles',
            sizePiccola: '',
            sizeGrande: '',
            vehicleSelect: 'Select vehicle type',
            labelDate: 'Date',
            labelArrival: 'Arrival',
            labelDeparture: 'Departure',
            labelArrivalDate: 'Arrival date',
            labelArrivalTime: 'Arrival time',
            labelDepartureDate: 'Departure date',
            labelDepartureTime: 'Departure time',
            placeholderName: 'Full Name',
            placeholderPhone: 'Number',
            labelPhone: 'Phone',
            placeholderEmail: 'Email',
            placeholderPlateModel: 'Licence plate (e.g. AB123CD)',
            placeholderNote: 'Notes (optional)',
            privacyCheck: 'I have read and accept the <a href="/en-privacy-policy/" target="_blank">Privacy Policy</a>',
            errorPrivacy: 'You must accept the Privacy Policy to continue.',
            tooltipPlateModel: 'Make and model are already selected in the previous step. Enter only the licence plate.',
            errorName: 'Please enter your name',
            errorPhone: 'Please enter a valid number',
            errorEmail: 'Please enter a valid email',
            errorPlateModel: 'Please enter the licence plate',
            preventivoLabel: 'Estimated total',
            submitBtn: 'Next',
            backToStep1: 'Go back',
            newBooking: 'New Booking',
            successTitle: 'Booking Confirmed!',
            successMsg1: 'Thank you for your booking.',
            successMsg2: 'Find your booking code below:',
            successMsg3: ' You will receive a confirmation email',
            successMsg4: 'shortly with all the details.',
            detailPlaceholder: 'Select details',
            detailSelectDateHourly: 'Select date and times',
            detailSelectDateDaily: 'Select arrival and departure dates',
            detailDepartureAfter: 'Departure date must be after arrival',
            alertSelectVehicle: 'Please select a vehicle type.',
            alertDateHourly: 'Select date and parking times.',
            alertTimeOrder: 'Departure time must be after arrival.',
            alertDates: 'Select arrival and departure dates.',
            alertDateOrder: 'Departure date must be after arrival.',
            testBtn: 'Bookings',
            modalTitle: 'Saved Bookings',
            modalEmpty: 'No bookings saved',
            modalCount: 'Total bookings: ',
            reviewTitle: 'Booking Summary',
            reviewParking: 'Type',
            reviewVehicle: 'Vehicle',
            reviewDates: 'Dates',
            reviewCustomer: 'Customer',
            reviewPhone: 'Phone',
            reviewEmail: 'Email',
            reviewNotes: 'Notes',
            reviewTotal: 'Total',
            reviewBack: 'Go back',
            reviewConfirm: 'Confirm',
            reviewParkingHourly: 'Hourly',
            reviewParkingDaily: 'Daily',
            reviewVehicleMoto: 'Motorcycles and scooters',
            reviewVehiclePiccola: 'Compact cars',
            reviewVehicleGrande: 'Medium and large cars',
            reviewVehicleLusso: 'Extra-large vehicles',
            reviewDateError: 'Please select date and times correctly',
            reviewTimeError: 'Departure time must be after arrival (or overnight)',
            qrLabel: 'Scan to verify booking',
            recapParking: 'Type',
            recapVehicle: 'Vehicle',
            recapDates: 'Dates',
            labelPlateModel: 'Licence plate',
            rateMoto: { hourly: '\u20ac2/h, max \u20ac10', daily: '\u20ac15/night' },
            ratePiccola: { hourly: '\u20ac3/h, max \u20ac20', daily: '\u20ac25/night' },
            rateGrande: { hourly: '\u20ac4/h, max \u20ac25', daily: '\u20ac30/night' },
            rateLusso: { hourly: '\u20ac5/h, max \u20ac40', daily: '\u20ac50/night' },
            rateFirstHour: '1st hour',
            rateNextHours: 'following',
            ratePerHour: '/h',
            ratePerNight: '/night',
            rateMaxDay: 'max'
        }
    };

    // ============================================
    //  STATO LINGUA CORRENTE
    // ============================================
    let currentLang = 'it';

    // ============================================
    //  SISTEMA DI TRADUZIONE
    // ============================================
    let savedHoursWarnings = null;
    function hoursInterval() {
        const get = id => document.getElementById(id)?.value || '';
        if (parkingType === 'hourly') {
            const date = get('hourlyDate'), start = get('hourlyStart'), end = get('hourlyEnd');
            return {date_in:date,time_in:start,date_out:date && start && end && end<=start ? window.GPBookingHours.nextDay(date) : date,time_out:end};
        }
        return {date_in:get('dailyArrivalDate'),time_in:get('dailyArrivalTime'),date_out:get('dailyDepartureDate'),time_out:get('dailyDepartureTime')};
    }
    function hoursBox(id, warnings) {
        const box=document.getElementById(id);
        if (!box || !window.GP_HOURS || !window.GPBookingHours) return;
        box.replaceChildren(); box.hidden=!warnings.length;
        if (!warnings.length) return;
        const text=window.GP_HOURS.text[currentLang==='en'?'en':'it'];
        const title=document.createElement('strong'); title.textContent=text.title; box.appendChild(title);
        window.GPBookingHours.lines(warnings,currentLang,window.GP_HOURS).forEach(line=>{
            const p=document.createElement('p'); p.textContent=line; box.appendChild(p);
        });
        const note=document.createElement('p'); note.textContent=text.notice; box.appendChild(note);
    }
    function updateHoursWarnings() {
        if (!window.GP_HOURS || !window.GPBookingHours) return;
        const warnings=window.GPBookingHours.evaluate(hoursInterval(),window.GP_HOURS);
        hoursBox('gpHoursStep1',warnings); hoursBox('gpHoursSummary',warnings); hoursBox('gpHoursReview',warnings);
        const saved=savedHoursWarnings || [];
        hoursBox('gpHoursSuccess',saved);
        const title=document.querySelector('#successScreen [data-i18n="successTitle"]');
        if (title) title.textContent=saved.length ? window.GP_HOURS.text[currentLang==='en'?'en':'it'].received : I18N[currentLang].successTitle;
        const msg3=document.querySelector('#successScreen [data-i18n="successMsg3"]'),msg4=document.querySelector('#successScreen [data-i18n="successMsg4"]');
        if (msg3) msg3.textContent=saved.length ? (currentLang==='en'?'You will receive a booking summary email':'Riceverai un’email di riepilogo') : I18N[currentLang].successMsg3;
        if (msg4) msg4.textContent=saved.length ? (currentLang==='en'?'Please arrange access outside opening hours with the garage.':'Concorda con il garage l’accesso fuori orario.') : I18N[currentLang].successMsg4;
    }

    function translatePage(lang) {
        currentLang = lang;
        const t = I18N[lang];
        if (window.GPVehiclePicker) window.GPVehiclePicker.translate(lang);

        const brand=window.GP_BRAND || {};
        t.headerTitle=brand.name || 'Accosta ccà';
        // Aggiorna tutti gli elementi con data-i18n
        document.querySelectorAll('[data-i18n]').forEach(el => {
            const key = el.getAttribute('data-i18n');
            if (t[key] !== undefined) {
                if (key==='headerTitle') el.textContent=t[key]; else el.innerHTML = t[key];
            }
        });

        // Aggiorna tutti i placeholder
        document.querySelectorAll('[data-i18n-ph]').forEach(el => {
            const key = el.getAttribute('data-i18n-ph');
            if (t[key] !== undefined) {
                el.placeholder = t[key];
            }
        });

        // Aggiorna la lingua del documento
        document.documentElement.lang = lang === 'it' ? 'it' : lang;

        // Ricalcola il prezzo con la nuova lingua
        calculatePrice();
        updateVehicleRates();

        // Se siamo in Step 2, aggiorna il recap
        if (document.getElementById('recapParkingType')) {
            updateRecap();
        }

        // Aggiorna testo tooltip
        const tooltip = document.querySelector('.info-tooltip');
        if (tooltip && t.tooltipPlateModel !== undefined) {
            tooltip.textContent = t.tooltipPlateModel;
        }
        
        // Aggiorna testo e icona del toggle veicolo se selezionato
        const vehicleToggleText = document.getElementById('vehicleToggleText');
        const vehicleSelectedIcon = document.getElementById('vehicleSelectedIcon');
        if (vehicleToggleText && vehicleSelectedIcon && vehicleWasSelected && vehicleType) {
            const vehicleNames = { moto: t.vehicleMoto, piccola: t.vehiclePiccola, grande: t.vehicleGrande, lusso: t.vehicleLusso };
            vehicleToggleText.textContent = vehicleNames[vehicleType] || '';
            if (window.GP_VEHICLE_ICONS && window.GP_VEHICLE_ICONS[vehicleType]) {
                vehicleSelectedIcon.src = window.GP_VEHICLE_ICONS[vehicleType];
                vehicleSelectedIcon.alt = vehicleNames[vehicleType] || '';
            }
        }
    }

    // ============================================
    //  MAPPA TARIFFE (v2.4.0: 4 categorie)
    // ============================================
    const TARIFFE = {
        hourly: {
            moto:     { pricePerHour: 2.00,  maxPrice24h: 10.00 },
            piccola:  { pricePerHour: 3.00,  maxPrice24h: 20.00 },
            grande:   { pricePerHour: 4.00,  maxPrice24h: 25.00 },
            lusso:    { pricePerHour: 5.00,  maxPrice24h: 40.00 }
        },
        daily: {
            moto:     { pricePerDay: 15.00 },
            piccola:  { pricePerDay: 25.00 },
            grande:   { pricePerDay: 30.00 },
            lusso:    { pricePerDay: 50.00 }
        }
    };
    if (window.GP_RATES) Object.entries(window.GP_RATES).forEach(([vehicle, rate]) => {
        TARIFFE.hourly[vehicle] = {pricePerHour:rate.hour,maxPrice24h:rate.cap};
        TARIFFE.daily[vehicle] = {pricePerDay:rate.day};
    });


    // ============================================
    //  VARIABILI DI STATO
    // ============================================
    let parkingType = 'daily';
    let vehicleType = null;
    let vehicleWasSelected = false;
    let calculatedPrice = 0;
    let priceDetails = '';
    let pendingRequestKey = null;
    let pendingRequestSignature = null;

    // ============================================
    //  AUTO-DETECT LINGUA
    // ============================================
    function getCookie(name) {
        const match = document.cookie.match(new RegExp('(^| )' + name + '=([^;]+)'));
        return match ? match[2] : null;
    }

    function detectBrowserLanguage() {
        // 1. Check URL for /en prefix
        var path = window.location.pathname;
        if (path.indexOf('/en') === 0 || path === '/en') {
            return 'en';
        }

        // 2. Browser detection
        var lang = navigator.language || navigator.userLanguage || 'it';
        var code = lang.toLowerCase().substring(0, 2);
        if (I18N[code]) return code;
        return 'it';
    }

    // ============================================
    //  AGGIORNA TARIFFE VISIVE
    // ============================================
    function updateVehicleRates() {
        const t = I18N[currentLang];
        const rates = TARIFFE[parkingType];
        const rateMoto = document.getElementById('rateMoto');
        const ratePiccola = document.getElementById('ratePiccola');
        const rateGrande = document.getElementById('rateGrande');
        const rateLusso = document.getElementById('rateLusso');

        const piccoloRate = t.ratePiccola[parkingType];
        const grandeRate = t.rateGrande[parkingType];

        if (ratePiccola) ratePiccola.textContent = `${piccoloRate} • ${t.sizePiccola}`;
        if (rateGrande) rateGrande.textContent = `${grandeRate} • ${t.sizeGrande}`;

        if (parkingType === 'hourly') {
            if (rateMoto) rateMoto.textContent = `${t.rateMoto.hourly}`;
            if (rateLusso) rateLusso.textContent = `${t.rateLusso.hourly}`;
        } else {
            if (rateMoto) rateMoto.textContent = `${t.rateMoto.daily}`;
            if (rateLusso) rateLusso.textContent = `${t.rateLusso.daily}`;
        }
    }

    // ============================================
    //  INIZIALIZZAZIONE
    // ============================================
    document.addEventListener('DOMContentLoaded', () => {
        const parts = new Intl.DateTimeFormat('en-CA', {timeZone:'Europe/Rome',year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date());
        const part = name => parts.find(p => p.type === name).value;
        const today = part('year') + '-' + part('month') + '-' + part('day');
        const elHourly = document.getElementById('hourlyDate');
        const elDailyArr = document.getElementById('dailyArrivalDate');
        const elDailyDep = document.getElementById('dailyDepartureDate');
        if (elHourly) elHourly.min = today;
        if (elDailyArr) elDailyArr.min = today;
        if (elDailyDep) elDailyDep.min = today;

        // Popola nonce CSRF
        const nonceField = document.getElementById('gpNonce');
        if (nonceField && window.GP_NONCE) {
            nonceField.value = window.GP_NONCE;
        }

        // Auto-detect lingua
        const detectedLang = detectBrowserLanguage();
        translatePage(detectedLang);
        document.getElementById('langDropdownBtn').textContent = detectedLang.toUpperCase();

        // Language dropdown toggle
        const langBtn = document.getElementById('langDropdownBtn');
        const langDropdown = document.getElementById('langDropdown');

        langBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            langDropdown.classList.toggle('open');
        });

        // Language selection
        document.querySelectorAll('#langDropdown button').forEach(btn => {
            btn.addEventListener('click', () => {
                translatePage(btn.dataset.lang);
                langBtn.textContent = btn.textContent;
                langDropdown.classList.remove('open');
            });
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', () => {
            langDropdown.classList.remove('open');
        });

        // Country code: quando "Altro", nascondi select e mostra input custom (come noleggio)
        const ccSelect = document.getElementById('countryCode');
        const ccInput = document.getElementById('clientCustomCode');
        if (ccSelect && ccInput) {
            ccSelect.addEventListener('change', function() {
                if (this.value === 'custom') {
                    this.style.display = 'none';
                    ccInput.style.display = 'inline-block';
                    if (!ccInput.value) ccInput.value = '+';
                    ccInput.focus();
                    ccInput.setSelectionRange(ccInput.value.length, ccInput.value.length);
                } else {
                    this.style.display = 'inline-block';
                    ccInput.style.display = 'none';
                }
            });
        }

        // Toggle parking type
        document.querySelectorAll('.toggle-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.toggle-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                parkingType = btn.dataset.type;
                if (window.GPVehiclePicker) window.GPVehiclePicker.setParkingType(parkingType);
                updateDateSections();
                updateVehicleRates();
                calculatePrice();
            });
        });

        // Vehicle toggle button
        const vehicleToggleBtn = document.getElementById('vehicleToggleBtn');
        const vehicleSelectGrid = document.getElementById('vehicleSelectGrid');

        vehicleToggleBtn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            const isOpen = vehicleSelectGrid.classList.contains('open');
            vehicleSelectGrid.classList.toggle('open');
            vehicleToggleBtn.classList.toggle('active');
        });

        // Vehicle type - click sull'intera card
        document.querySelectorAll('.vehicle-card').forEach(card => {
            card.addEventListener('click', () => {
                const type = card.dataset.type;
                if (window.GPVehiclePicker && !window.GPVehiclePicker.canChoose(type)) return;
                document.querySelectorAll('.vehicle-card').forEach(c => c.classList.remove('active'));
                card.classList.add('active');
                vehicleType = type;
                vehicleWasSelected = true;

                // Aggiorna testo e icona del toggle button con il veicolo selezionato
                const t = I18N[currentLang];
                const vehicleNames = { moto: t.vehicleMoto, piccola: t.vehiclePiccola, grande: t.vehicleGrande, lusso: t.vehicleLusso };
                if (vehicleToggleBtn) {
                    const textEl = vehicleToggleBtn.querySelector('.vehicle-toggle-text');
                    const iconEl = vehicleToggleBtn.querySelector('.vehicle-selected-icon');
                    if (textEl) {
                        textEl.textContent = vehicleNames[type] || 'Seleziona veicolo';
                    }
                    if (iconEl && window.GP_VEHICLE_ICONS && window.GP_VEHICLE_ICONS[type]) {
                        iconEl.src = window.GP_VEHICLE_ICONS[type];
                        iconEl.alt = vehicleNames[type] || '';
                    }
                }

                updateVehicleRates();
                calculatePrice();

                // Chiudi il grid dopo la selezione
                setTimeout(() => {
                    vehicleSelectGrid.classList.remove('open');
                    vehicleToggleBtn.classList.remove('active');
                }, 300);
            });
        });

        document.querySelectorAll('.vehicle-card').forEach(card => card.addEventListener('keydown', e => {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); card.click(); }
        }));
        if (window.GPVehiclePicker) window.GPVehiclePicker.init(type => {
            vehicleType = null; vehicleWasSelected = false;
            document.querySelectorAll('.vehicle-card').forEach(c => c.classList.remove('active'));
            if (type) document.querySelector('.vehicle-card[data-type="' + type + '"]').click();
            else calculatePrice();
        }, currentLang);

        // Chiudi il toggle quando si clicca fuori
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.vehicle-toggle-btn') && !e.target.closest('.vehicle-select-grid')) {
                vehicleSelectGrid.classList.remove('open');
                if (vehicleToggleBtn) vehicleToggleBtn.classList.remove('active');
            }
        });

        // Inputs trigger
        const dateIds = ['hourlyDate', 'dailyArrivalDate', 'dailyDepartureDate'];
        const timeIds = ['hourlyStart', 'hourlyEnd', 'dailyArrivalTime', 'dailyDepartureTime'];

        dateIds.forEach(id => {
            const el = document.getElementById(id);
            el.addEventListener('change', calculatePrice);
            el.addEventListener('change', updateHoursWarnings);
            el.addEventListener('input', updateHoursWarnings);
            el.addEventListener('click', () => {
                if (typeof el.showPicker === 'function') el.showPicker();
            });
        });

        timeIds.forEach(id => {
            const el = document.getElementById(id);
            el.addEventListener('change', calculatePrice);
            el.addEventListener('change', updateHoursWarnings);
            el.addEventListener('input', updateHoursWarnings);
        });

        // Plate uppercase on input (combined field)
        const plateModelInput = document.getElementById('clientPlateModel');
        if (plateModelInput) {
            plateModelInput.addEventListener('input', (e) => {
                const parts = e.target.value.split(' - ');
                if (parts.length > 0) {
                    e.target.value = parts[0].toUpperCase() + (parts.length > 1 ? ' - ' + parts.slice(1).join(' - ') : '');
                }
            });
        }

        // First calculation
        calculatePrice();
        updateVehicleRates();

        // Tooltip info icon toggle
        const infoIcon = document.querySelector('.gp-info-trigger');
        if (infoIcon) {
            infoIcon.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                const tooltip = document.querySelector('.info-tooltip');
                if (tooltip) {
                    tooltip.classList.toggle('show');
                }
            });

            // Close tooltip when clicking outside
            document.addEventListener('click', (e) => {
                if (!e.target.closest('.info-icon') && !e.target.closest('.info-tooltip')) {
                    const tooltip = document.querySelector('.info-tooltip');
                    if (tooltip) tooltip.classList.remove('show');
                }
            });
        }
    });

    // ============================================
    //  DATE SECTIONS VISIBILITY
    // ============================================
    function updateDateSections() {
        updateHoursWarnings();
        if (parkingType === 'hourly') {
            document.getElementById('hourlySection').classList.remove('hidden');
            document.getElementById('dailySection').classList.add('hidden');
        } else {
            document.getElementById('hourlySection').classList.add('hidden');
            document.getElementById('dailySection').classList.remove('hidden');
        }
    }

    // ============================================
    //  CALCOLO PREVENTIVO
    // ============================================
    function calculatePrice() {
        // Se gli elementi del form non esistono (es. modale edit), esci
        if (parkingType === 'hourly') {
            const hourlyDate = document.getElementById('hourlyDate');
            const hourlyStart = document.getElementById('hourlyStart');
            const hourlyEnd = document.getElementById('hourlyEnd');
            if (!hourlyDate || !hourlyStart || !hourlyEnd) return;
        } else {
            const dailyArrivalDate = document.getElementById('dailyArrivalDate');
            const dailyDepartureDate = document.getElementById('dailyDepartureDate');
            if (!dailyArrivalDate || !dailyDepartureDate) return;
        }

        const t = I18N[currentLang];

        // Se nessun veicolo selezionato, calcola 0
        if (!vehicleType) {
            updatePreventivo(0, t.detailSelectDateHourly);
            return;
        }

        const tariff = TARIFFE[parkingType][vehicleType];

        if (parkingType === 'hourly') {
            const date = document.getElementById('hourlyDate').value;
            const start = document.getElementById('hourlyStart').value;
            const end = document.getElementById('hourlyEnd').value;

            if (!date || !start || !end) {
                updatePreventivo(0, t.detailSelectDateHourly);
                return;
            }

            const [startH, startM] = start.split(':').map(Number);
            const [endH, endM] = end.split(':').map(Number);
            let hours = endH + endM / 60 - startH - startM / 60;

            if (hours <= 0) hours = 24 + hours;
            hours = Math.ceil(hours);

            if (vehicleType === 'moto' || vehicleType === 'piccola' || vehicleType === 'grande' || vehicleType === 'lusso') {
                calculatedPrice = hours * tariff.pricePerHour;
                priceDetails = `${hours}h \u00d7 \u20ac${tariff.pricePerHour.toFixed(2)}/h`;
            }

            calculatedPrice = Math.min(calculatedPrice, tariff.maxPrice24h);
            priceDetails += ` \u2192 max \u20ac${tariff.maxPrice24h.toFixed(2)}`;

        } else {
            const arrivalDate = document.getElementById('dailyArrivalDate').value;
            const departureDate = document.getElementById('dailyDepartureDate').value;
            const departureTime = document.getElementById('dailyDepartureTime')?.value;

            if (!arrivalDate || !departureDate) {
                updatePreventivo(0, t.detailSelectDateDaily);
                return;
            }

            const [ay, am, ad] = arrivalDate.split('-').map(Number);
            const [dy, dm, dd] = departureDate.split('-').map(Number);
            const arrivalDateObj = new Date(ay, am - 1, ad);
            const departureDateObj = new Date(dy, dm - 1, dd);

            if (departureDateObj <= arrivalDateObj) {
                updatePreventivo(0, t.detailDepartureAfter);
                return;
            }

            const pricePerDay = window.GPVehiclePicker?.nightlyRate() ?? tariff.pricePerDay;
            const pricePerHour = 2;
            const hourlyMax = 10;

            // Dati orari per dettagli precisi
            const [depH, depM] = departureTime.split(':').map(Number);
            const [arrH, arrM] = document.getElementById('dailyArrivalTime').value.split(':').map(Number);
            const depDecimal = depH + depM / 60;
            const arrDecimal = arrH + arrM / 60;

            // Giorni pieni (24h esatte)
            const fullDays = Math.round((Date.UTC(dy, dm - 1, dd) - Date.UTC(ay, am - 1, ad)) / 86400000);
            let dailyTotal = fullDays * pricePerDay;

            // Overflow (solo se orario partenza > orario arrivo)
            // Regola: checkout ≤ 11:00 → gratis. Checkout > 11:00 → overflow = checkout - arrivo - 1h
            let overflowCost = 0;
            let overflowStart = '';
            let overflowEnd = '';
            let billableHours = 0;

            if (departureTime) {
                const excess = window.GPBookingHours.dailyExcess(departureDate, arrH * 60 + arrM, depH * 60 + depM, window.GP_HOURS);
                const freeUntil = excess.freeUntil / 60;
                billableHours = excess.hours;
                overflowCost = excess.cost;
                overflowStart = String(Math.floor(freeUntil) % 24).padStart(2, '0') + ':' + String(Math.round((freeUntil % 1) * 60)).padStart(2, '0');
                overflowEnd = departureTime;
            }

            calculatedPrice = dailyTotal + overflowCost;
            priceDetails = `${fullDays}gg \u00d7 \u20ac${pricePerDay.toFixed(2)}/gg`;
            if (overflowCost > 0) {
                priceDetails += ` + ${billableHours}h \u00d7 \u20ac${pricePerHour.toFixed(2)}/h (max \u20ac${hourlyMax.toFixed(2)}): \u20ac${overflowCost.toFixed(2)}`;
            }
        }

        updatePreventivo(calculatedPrice, priceDetails);
    }

    function updatePreventivo(price, details) {
        calculatedPrice = price;
        priceDetails = details;
        const t = I18N[currentLang];
        const priceElStep1 = document.getElementById('preventivoPriceStep1');
        const priceElStep2 = document.getElementById('preventivoPriceStep2');
        const detailsElStep1 = document.getElementById('preventivoDetailsStep1');
        const detailsElStep2 = document.getElementById('preventivoDetailsStep2');

        if (price > 0) {
            const formatted = `\u20ac ${price.toFixed(2).replace('.', ',')}`;
            if (priceElStep1) {
                priceElStep1.textContent = formatted;
                priceElStep1.classList.remove('price-empty');
            }
            if (priceElStep2) {
                priceElStep2.textContent = formatted;
                priceElStep2.classList.remove('price-empty');
            }
            if (detailsElStep1) detailsElStep1.textContent = details;
            if (detailsElStep2) detailsElStep2.textContent = details;
        } else {
            if (priceElStep1) {
                priceElStep1.textContent = t.detailPlaceholder;
                priceElStep1.classList.add('price-empty');
            }
            if (priceElStep2) {
                priceElStep2.textContent = t.detailPlaceholder;
                priceElStep2.classList.add('price-empty');
            }
            if (detailsElStep1) detailsElStep1.textContent = '';
            if (detailsElStep2) detailsElStep2.textContent = '';
        }
    }

    // ============================================
    //  SCROLL AL FORM (mobile-friendly)
    // ============================================
    function smoothScrollToForm() {
        const formWrapper = document.querySelector('.gp-booking-wrapper');
        if (formWrapper) {
            const headerHeight = document.querySelector('.site-header')?.offsetHeight || 0;
            const top = formWrapper.getBoundingClientRect().top + window.scrollY - headerHeight - 20;
            window.scrollTo({ top: top, behavior: 'smooth' });
        }
    }

    // ============================================
    //  NAVIGAZIONE STEP
    // ============================================
        // ============================================
    //  AGGIORNA RECUP (Step 2 recap) - riutilizzabile
    // ============================================
    function updateRecap() {
        const t = I18N[currentLang];

        // Popola recap (usa I18N[currentLang] dinamico)
        const vehicleNames = {
            moto: I18N[currentLang].reviewVehicleMoto,
            piccola: I18N[currentLang].reviewVehiclePiccola,
            grande: I18N[currentLang].reviewVehicleGrande,
            lusso: I18N[currentLang].reviewVehicleLusso
        };
        const parkingNames = {
            hourly: I18N[currentLang].reviewParkingHourly,
            daily: I18N[currentLang].reviewParkingDaily
        };

        document.getElementById('recapParkingType').textContent = parkingNames[parkingType];
        document.getElementById('recapVehicleType').textContent = window.GPVehiclePicker?.model() || vehicleNames[vehicleType] || '';

        let dateStr = '';
        if (parkingType === 'hourly') {
            const date = document.getElementById('hourlyDate').value;
            const start = document.getElementById('hourlyStart').value;
            const end = document.getElementById('hourlyEnd').value;
            dateStr = `${date} ${start} \u2192 ${end}`;
        } else {
            const arrivalDate = document.getElementById('dailyArrivalDate').value;
            const arrivalTime = document.getElementById('dailyArrivalTime').value;
            const departureDate = document.getElementById('dailyDepartureDate').value;
            const departureTime = document.getElementById('dailyDepartureTime').value;
            dateStr = `${arrivalDate} ${arrivalTime} \u2192 ${departureDate} ${departureTime}`;
        }
        document.getElementById('recapDates').textContent = dateStr;
        updateHoursWarnings();
    }

    window.goToStep2 = function() {
        const t = I18N[currentLang];

        if (window.GPVehiclePicker && !window.GPVehiclePicker.validate()) return;

        // Validazione: veicolo obbligatorio
        if (!vehicleWasSelected) {
            alert(t.alertSelectVehicle);
            return;
        }

        // Validazione Step 1
        if (parkingType === 'hourly') {
            const date = document.getElementById('hourlyDate');
            const start = document.getElementById('hourlyStart');
            const end = document.getElementById('hourlyEnd');
            if (!date.value || !start.value || !end.value) {
                if (!date.value) date.classList.add('error');
                if (!start.value) start.classList.add('error');
                if (!end.value) end.classList.add('error');
                alert(t.alertDateHourly);
                return;
            }
            if (start.value === end.value) {
                start.classList.add('error');
                end.classList.add('error');
                alert(t.alertTimeOrder);
                return;
            }
        } else {
            const arrivalDate = document.getElementById('dailyArrivalDate');
            const departureDate = document.getElementById('dailyDepartureDate');
            if (!arrivalDate.value || !departureDate.value) {
                if (!arrivalDate.value) arrivalDate.classList.add('error');
                if (!departureDate.value) departureDate.classList.add('error');
                alert(t.alertDates);
                return;
            }
            const depParts = departureDate.value.split('-').map(Number);
            const arrParts = arrivalDate.value.split('-').map(Number);
            if (new Date(depParts[0], depParts[1] - 1, depParts[2]) <= new Date(arrParts[0], arrParts[1] - 1, arrParts[2])) {
                departureDate.classList.add('error');
                alert(t.alertDateOrder);
                return;
            }
        }

        // Aggiorna recap dinamicamente
        updateRecap();

        // Nascondi step 1, mostra step 2
        document.getElementById('step1Form').style.display = 'none';
        document.getElementById('step2Form').style.display = 'block';
        document.getElementById('reviewScreen').classList.remove('active');

        // Scroll al form
        setTimeout(() => {
            smoothScrollToForm();
        }, 100);
    }

    window.goToStep1 = function() {
        document.getElementById('step2Form').style.display = 'none';
        document.getElementById('step1Form').style.display = 'block';
        document.getElementById('reviewScreen').classList.remove('active');

        setTimeout(() => {
            smoothScrollToForm();
        }, 100);
    }

    // ============================================
    //  VALIDAZIONE STEP 2
    // ============================================
    function validateStep2() {
        const t = I18N[currentLang];
        let isValid = true;

        const name = document.getElementById('clientName');
        const email = document.getElementById('clientEmail');
        const phone = document.getElementById('clientPhone');
        const plateModel = document.getElementById('clientPlateModel');
        const privacy = document.getElementById('bookingPrivacy');

        // Reset errori
        [name, email, phone, plateModel].forEach(input => input.classList.remove('error'));
        document.querySelectorAll('.error-msg').forEach(msg => msg.classList.remove('visible'));

        if (!privacy || !privacy.checked) {
            document.getElementById('errorPrivacy').textContent = t.errorPrivacy;
            document.getElementById('errorPrivacy').classList.add('visible');
            isValid = false;
        } else {
            document.getElementById('errorPrivacy').classList.remove('visible');
        }

        if (!name.value.trim()) {
            name.classList.add('error');
            document.getElementById('errorName').textContent = t.errorName;
            document.getElementById('errorName').classList.add('visible');
            isValid = false;
        }

        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email.value.trim())) {
            email.classList.add('error');
            document.getElementById('errorEmail').textContent = t.errorEmail;
            document.getElementById('errorEmail').classList.add('visible');
            isValid = false;
        }

        const phoneClean = phone.value.trim().replace(/[\s\-\(\)]/g, '');
        const phoneRegex = /^[0-9]{6,15}$/;
        if (!phoneClean || !phoneRegex.test(phoneClean)) {
            phone.classList.add('error');
            document.getElementById('errorPhone').textContent = t.errorPhone;
            document.getElementById('errorPhone').classList.add('visible');
            isValid = false;
        }

        if (!plateModel.value.trim()) {
            plateModel.classList.add('error');
            document.getElementById('errorPlateModel').textContent = t.errorPlateModel;
            document.getElementById('errorPlateModel').classList.add('visible');
            isValid = false;
        }

        return isValid;
    }

    // ============================================
    //  FUNZIONI UTILITÀ
    // ============================================
    function getFullPhone() {
        const ccSelect = document.getElementById('countryCode');
        const ccInput = document.getElementById('clientCustomCode');
        const code = (ccSelect.style.display === 'none') ? (ccInput ? ccInput.value : '+39') : ccSelect.value;
        return code + (document.getElementById('clientPhone').value || '');
    }

    // ============================================
    //  CONFERMA PRENOTAZIONE
    // ============================================
    function bookingFailureDetail(message) {
        if (currentLang !== 'en') return message;
        const translations = {
            'Identificativo richiesta non valido.': 'Invalid booking request. Please reload the page.',
            'Errore di sicurezza. Ricarica la pagina.': 'Security check failed. Please reload the page.',
            'Il tentativo precedente contiene dati diversi. Avvia una nuova prenotazione.': 'The previous attempt contains different details. Please start a new booking.',
            'Troppo veloce. Attendi un minuto.': 'Too many attempts. Please wait one minute.',
            'Impossibile salvare la prenotazione. Riprova.': 'Unable to save the booking. Please try again.',
            'Data non valida.': 'Invalid date.',
            'Orario non valido.': 'Invalid time.',
            'Email non valida.': 'Invalid email address.',
            'Telefono non valido.': 'Invalid phone number.',
            'Conferma la lettura della Privacy Policy.': 'Please confirm that you have read the Privacy Policy.',
            'Categoria veicolo o tariffa non valida.': 'Invalid vehicle category or parking option.',
            'Orario inesistente durante il cambio di ora.': 'This time does not exist due to the daylight saving time change.',
            'Periodo non valido: controlla arrivo e partenza.': 'Invalid stay: check arrival and departure dates and times. Arrival must be in the future, departure after arrival, and the stay no longer than 366 days.',
            'L’orario di arrivo è già trascorso. Scegli una data e un orario futuri.': 'The arrival time has already passed. Please choose a future date and time.',
            'La tariffa oraria copre al massimo 24 ore.': 'Hourly parking is available for stays of up to 24 hours.',
            'Per un veicolo non conosciuto contattaci su WhatsApp per continuare la prenotazione.': 'Contact us on WhatsApp to continue your booking when the vehicle is unknown.',
            'La tariffa non corrisponde al modello scelto. Ricarica la pagina e verifica il preventivo.': 'The price does not match the selected model. Reload the page and check your quote.',
            'La tariffa giornaliera richiede almeno un giorno.': 'Daily parking requires at least one day.',
            'Il catalogo veicoli è stato aggiornato. Ricarica la pagina e verifica il preventivo.': 'The vehicle catalogue has changed. Reload the page and check your quote.',
            'La categoria non corrisponde al modello scelto. Ricarica la pagina e verifica il preventivo.': 'The category does not match the selected model. Reload the page and check your quote.',
            'Modello non disponibile. Ricarica la pagina.': 'This model is unavailable. Please reload the page.',
            'Seleziona i posti omologati del veicolo.': 'Select the approved seating capacity.',
            'Categoria 7 posti da verificare: contattaci su WhatsApp oppure usa Non trovo / Non conosco il modello.': 'We need to check the 7-seat category. Contact us on WhatsApp or use I cannot find / do not know the model.'
        };
        if (translations[message]) return translations[message];
        const fields = {name:'name',email:'email',phone:'phone number',plate:'licence plate',model:'vehicle model',vehicle_type:'vehicle category',parking_type:'parking option',date_in:'arrival date',date_out:'departure date',time_in:'arrival time',time_out:'departure time',note:'notes',_gp_nonce:'security token',request_key:'request identifier'};
        for (const prefix of ['Campo non valido: ', 'Campo mancante o troppo lungo: ']) {
            if (message.startsWith(prefix)) return 'Please check the following field: ' + (fields[message.slice(prefix.length)] || 'booking details') + '.';
        }
        return 'Please check your booking details and try again.';
    }

    async function confirmBooking() {
        if (window.GPVehiclePicker && !window.GPVehiclePicker.validate()) return;
        if (!validateStep2()) return;

        const btn = document.getElementById('submitBtn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner"></span> Salvataggio...';

        try {
        // Genera codice prenotazione
        let code = ''; // Assigned only by the server.

        // Prepara i dati da inviare
        const elHourlyStart = document.getElementById('hourlyStart');
        const elHourlyEnd = document.getElementById('hourlyEnd');
        const elDailyArrTime = document.getElementById('dailyArrivalTime');
        const elDailyDepTime = document.getElementById('dailyDepartureTime');

        let date_in, time_in, date_out, time_out;
        if (parkingType === 'hourly') {
            date_in = document.getElementById('hourlyDate').value;
            time_in = elHourlyStart ? elHourlyStart.value : '10:00';
            date_out = document.getElementById('hourlyDate').value;
            time_out = elHourlyEnd ? elHourlyEnd.value : '12:00';
            if (time_out <= time_in) {
                const next = new Date(date_in + 'T00:00:00Z');
                next.setUTCDate(next.getUTCDate() + 1);
                date_out = next.toISOString().slice(0, 10);
            }
        } else {
            date_in = document.getElementById('dailyArrivalDate').value;
            time_in = elDailyArrTime ? elDailyArrTime.value : '10:00';
            date_out = document.getElementById('dailyDepartureDate').value;
            time_out = elDailyDepTime ? elDailyDepTime.value : '10:00';
        }

        // Fallback sicuro
        if (!time_in || time_in === 'undefined') time_in = '10:00';
        if (!time_out || time_out === 'undefined') time_out = '10:00';


        const plate = document.getElementById('clientPlateModel').value.trim().toUpperCase();
        const model = window.GPVehiclePicker ? window.GPVehiclePicker.model() : '';

        const formData = new URLSearchParams({
            action: 'gp_save_booking',
            ...(window.GPVehiclePicker ? window.GPVehiclePicker.payload() : {}),
            _gp_nonce: window.GP_NONCE || '',
            email: document.getElementById('clientEmail').value,
            phone: getFullPhone(),
            date_in: date_in,
            time_in: time_in,
            date_out: date_out,
            time_out: time_out,
            price: calculatedPrice,
            price_details: priceDetails,
            vehicle_type: vehicleType,
            parking_type: parkingType,
            name: document.getElementById('clientName').value,
            plate: plate,
            model: model,
            note: document.getElementById('clientNote').value,
            lang: currentLang || 'it',
            privacy: document.getElementById('bookingPrivacy').checked ? '1' : ''
        });

        const signature = formData.toString();
        if (!pendingRequestKey || pendingRequestSignature !== signature) {
            pendingRequestKey = crypto.randomUUID ? crypto.randomUUID() : Array.from(crypto.getRandomValues(new Uint8Array(20)), b => b.toString(16).padStart(2,'0')).join('');
            pendingRequestSignature = signature;
        }
        formData.set('request_key', pendingRequestKey);

        // Timeout 15s per evitare "carica all'infinito"
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 15000);

        try {
            const response = await fetch(window.GP_AJAX_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData,
                signal: controller.signal
            });
            // WordPress returns validation errors as JSON with HTTP 400/403/429.
            // Read that response before checking the status, so its explanation is shown.
            const result = await response.json().catch(() => null);
            if (!result || typeof result.success !== 'boolean') {
                throw new Error('Server error: ' + response.status);
            }

            if (response.ok && result.success) {
                code = result.data.code;
                savedHoursWarnings = result.data.hours_warning || [];
                updateHoursWarnings();
                updatePreventivo(Number(result.data.price), result.data.price_details);
                // Mostra schermata successo
                document.getElementById('bookingCode').textContent = code;
                document.getElementById('step2Form').style.display = 'none';
                document.getElementById('step1Form').style.display = 'none';
                document.querySelector('.lang-switcher-wrapper').style.display = 'none';
                document.getElementById('successScreen').style.display = 'block';

                // Genera QR Code
                generateQRCode(code);

                // Mostra testo di cancellazione nella lingua corretta
                document.getElementById('cancelTextIT').style.display = 'none';
                document.getElementById('cancelTextEN').style.display = 'none';
                document.getElementById('cancelTextFR').style.display = 'none';
                document.getElementById('cancelTextES').style.display = 'none';
                if (currentLang === 'en') {
                    document.getElementById('cancelTextEN').style.display = 'block';
                } else if (currentLang === 'fr') {
                    document.getElementById('cancelTextFR').style.display = 'block';
                } else if (currentLang === 'es') {
                    document.getElementById('cancelTextES').style.display = 'block';
                } else {
                    document.getElementById('cancelTextIT').style.display = 'block';
                }
            } else {
                const detail = typeof result.data === 'string' ? bookingFailureDetail(result.data) : '';
                alert((currentLang === 'en' ? 'Booking not completed: ' : 'Prenotazione non completata: ') + (detail || (currentLang === 'en' ? 'Please check your details and try again.' : 'Controlla i dati e riprova.')));
                btn.disabled = false;
                btn.innerHTML = '<span data-i18n="reviewConfirm">Conferma</span>';
            }
        } catch (e) {
            let msg = currentLang === 'en' ? 'Unable to connect to the server. Please try again.' : 'Errore di connessione al server. Riprova.';
            if (e.name === 'AbortError') {
                msg = currentLang === 'en' ? 'The server is taking too long to respond. Please try again or contact the garage.' : 'Timeout: il server non risponde. Riprova o contatta il parcheggio.';
            } else if (e.message && e.message.includes('Server error')) {
                msg = currentLang === 'en' ? 'Unexpected server response. Please try again or contact the garage.' : 'Risposta inattesa del server. Riprova o contatta il parcheggio.';
            }
            alert(msg);
        } finally {
            clearTimeout(timeout);
            btn.disabled = false;
            btn.innerHTML = '<span data-i18n="reviewConfirm">Conferma</span>';
        }
        } catch (e) {
            alert('Errore: ' + (e.message || 'Verifica la console del browser (F12)'));
            btn.disabled = false;
            btn.innerHTML = '<span data-i18n="reviewConfirm">Conferma</span>';
        }
    }

    // ============================================
    //  RESET FORM
    // ============================================
    function resetForm() {
        // RIACTIVA il pulsante Conferma (era disabilitato dopo il salvataggio)
        const confirmBtn = document.getElementById('submitBtn');
        if (confirmBtn) {
            confirmBtn.disabled = false;
            confirmBtn.innerHTML = '<span data-i18n="reviewConfirm">Conferma</span>';
        }

        // Nascondi QR code
        const qrContainer = document.getElementById('qrcode');
        if (qrContainer) qrContainer.innerHTML = '';

        // Torna al form step 1
        pendingRequestKey = null; pendingRequestSignature = null; savedHoursWarnings = null;
        document.getElementById('successScreen').style.display = 'none';
        document.getElementById('step1Form').style.display = 'block';
        document.getElementById('step2Form').style.display = 'none';
        document.getElementById('reviewScreen').classList.remove('active');
        document.querySelector('.lang-switcher-wrapper').style.display = 'flex';
        const bookingHeaderP = document.querySelector('.booking-header p');
        if (bookingHeaderP) bookingHeaderP.style.display = 'block';

        // Resetta tutti i campi input
        document.getElementById('clientName').value = '';
        document.getElementById('clientEmail').value = '';
        document.getElementById('clientPhone').value = '';
        document.getElementById('clientPlateModel').value = '';
        document.getElementById('clientNote').value = '';

        // Reset checkbox privacy
        const privacyCheck = document.getElementById('bookingPrivacy');
        if (privacyCheck) privacyCheck.checked = false;

        // Reset prefisso telefono a +39
        const _ccs = document.getElementById('countryCode');
        const _cci = document.getElementById('clientCustomCode');
        if (_ccs) { _ccs.value = '+39'; _ccs.style.display = 'inline-block'; }
        if (_cci) { _cci.style.display = 'none'; _cci.value = '+'; }

        // Reset orari ai default
        document.getElementById('hourlyStart').value = '10:00';
        document.getElementById('hourlyEnd').value = '12:00';
        document.getElementById('dailyArrivalTime').value = '10:00';
        document.getElementById('dailyDepartureTime').value = '10:00';

        // Reset prezzo e dettagli preventivo a zero
        calculatedPrice = 0;
        priceDetails = '';
        updatePreventivo(0, I18N[currentLang].detailPlaceholder);

        // Reset vehicle type (moto selezionato di default ma senza mostrare nel toggle)
        vehicleType = 'moto';
        vehicleWasSelected = false;
        if (window.GPVehiclePicker) window.GPVehiclePicker.reset();
        document.querySelectorAll('.vehicle-card').forEach(card => card.classList.remove('active'));

        // Reset toggle button text
        const toggleBtn = document.getElementById('vehicleToggleBtn');
        if (toggleBtn) {
            const textEl = toggleBtn.querySelector('.vehicle-toggle-text');
            const iconEl = toggleBtn.querySelector('.vehicle-selected-icon');
            if (textEl) textEl.textContent = I18N[currentLang].vehicleSelect;
            if (iconEl) {
                iconEl.src = '';
                iconEl.alt = '';
            }
        }

        // Reset parking type a Giornaliero (default)
        parkingType = 'daily';
        document.querySelectorAll('.toggle-btn').forEach(btn => btn.classList.remove('active'));
        document.querySelector('.toggle-btn[data-type="daily"]').classList.add('active');
        updateDateSections();
        updateVehicleRates();

        // Reset date
        document.getElementById('hourlyDate').value = '';
        document.getElementById('dailyArrivalDate').value = '';
        document.getElementById('dailyDepartureDate').value = '';
        updateHoursWarnings();

        // Rimuovi errori
        document.querySelectorAll('.error').forEach(el => el.classList.remove('error'));
        document.querySelectorAll('.error-msg').forEach(el => el.classList.remove('visible'));
    }

    // ============================================
    //  BOOKINGS IN MEMORIA (array globale)
    // ============================================
    let savedBookings = [];

    // ============================================
    //  MODALE PRENOTAZIONI
    // ============================================
    function openModal() {
        renderBookings();
        document.getElementById('modalOverlay').classList.add('open');
    }

    function closeModal() {
        document.getElementById('modalOverlay').classList.remove('open');
    }

    function renderBookings() {
        const container = document.getElementById('modalBookings');
        const stats = document.getElementById('modalStats');
        const t = I18N[currentLang];

        if (!savedBookings || savedBookings.length === 0) {
            container.innerHTML = `<div class="modal-empty">${t.modalEmpty}</div>`;
            stats.textContent = '';
            return;
        }

        let html = '';
        savedBookings.forEach((b, index) => {
            html += `
                <div class="modal-booking-item">
                    <div class="code">${b.code}</div>
                    <div class="detail">
                        <span class="detail-label">${t.reviewDates}:</span>
                        <span class="detail-value">${b.dateIn} ${b.timeIn} \u2192 ${b.dateOut} ${b.timeOut}</span>
                    </div>
                    <div class="detail">
                        <span class="detail-label">${t.reviewPhone}:</span>
                        <span class="detail-value">${b.phone || 'N/D'}</span>
                    </div>
                    <div class="detail">
                        <span class="detail-label">${t.reviewEmail}:</span>
                        <span class="detail-value">${b.email || 'N/D'}</span>
                    </div>
                    <div class="detail">
                        <span class="detail-label">${t.reviewTotal}:</span>
                        <span class="detail-value" style="color: #0066cc; font-weight: 700;">\u20ac ${b.price.toFixed(2).replace('.', ',')}</span>
                    </div>
                </div>
            `;
        });

        container.innerHTML = html;
        stats.textContent = `${t.modalCount}${savedBookings.length}`;
    }

    // ============================================
    //  UTILITY
    // ============================================
    function parseDBDate(d) {
        if (!d || d === '0000-00-00') return 'N/D';
        var p = d.split('-').map(Number);
        return new Date(p[0], p[1] - 1, p[2]).toLocaleDateString('it-IT');
    }

    // ============================================
    //  QR CODE
    // ============================================
    function generateQRCode(code) {
        const qrContainer = document.getElementById('qrcode');
        qrContainer.innerHTML = '';

        const bookingUrl = (window.GP_VERIFY_URL || window.location.origin + '/prenotazione/') + '?code=' + encodeURIComponent(code) + '&lang=' + currentLang;

        const link = document.createElement('a');
        link.href = bookingUrl;
        link.textContent = currentLang === 'en' ? 'Open your booking code' : 'Apri il codice della prenotazione';
        link.style.cssText = 'display:inline-block;padding:14px 20px;background:#214A62;color:white;border-radius:6px;font-weight:700';
        qrContainer.appendChild(link);
    }
