(function () {
    'use strict';
    const copy={
        it:{title:'Qual è il tuo veicolo?',car:'Autovetture',moto:'Motocicli',unknown:'Non trovo il modello / Non so quale auto mi daranno',brand:'Marca',model:'Modello / versione',search:'Cerca il modello…',chooseBrand:'Seleziona la marca',chooseModel:'Seleziona il modello',seats:'Posti omologati',chooseSeats:'Seleziona i posti',base:'Fino a 5 posti (6 se previsti)',seven:'7 posti',eight:'8 / 9 posti',whatsapp:'Continua su WhatsApp',message:'Ciao! Vorrei prenotare un parcheggio, ma non conosco il modello del veicolo o non lo trovo nell’elenco. Potete aiutarmi a continuare la prenotazione?',modalTitle:'Ti aiutiamo a prenotare',modalText:'Non trovi la tua o non ne conosci il modello? Per continuare con la prenotazione, contattaci su WhatsApp, verifichiamo insieme il veicolo e la tariffa.',back:'Torna alla scelta del veicolo',missing:'Seleziona marca, modello e, quando richiesto, i posti omologati.',empty:'Non trovi il modello? Premi il pulsante qui sotto e ti aiutiamo su WhatsApp.',unavailable:'Catalogo non disponibile. Contattaci su WhatsApp per prenotare.',night:'Tariffa a notte: '},
        en:{title:'Which vehicle are you parking?',car:'Cars',moto:'Motorcycles',unknown:'I cannot find the model / I do not know my rental car',brand:'Make',model:'Model / version',search:'Search models…',chooseBrand:'Select the make',chooseModel:'Select the model',seats:'Approved seating capacity',chooseSeats:'Select seating capacity',base:'Up to 5 seats (6 where available)',seven:'7 seats',eight:'8 / 9 seats',whatsapp:'Continue on WhatsApp',message:'Hello! I would like to book parking, but I do not know the vehicle model or cannot find it in the list. Could you help me continue my booking?',modalTitle:'Let us help you book',modalText:'Cannot find your car or do not know its model? To continue your booking, contact us on WhatsApp and we will check the vehicle and the price together.',back:'Back to vehicle selection',missing:'Select the make, model and, where required, the approved seating capacity.',empty:'Cannot find the model? Use the button below and we will help you on WhatsApp.',unavailable:'Catalogue unavailable. Contact us on WhatsApp to book.',night:'Nightly rate: '}
    };
    let lang='it',root,mode='catalog',parkingMode='daily',selected=null,tariff=null,seats='',emit=()=>{};
    const rows=Array.isArray(window.GP_CATALOG?.rows)?window.GP_CATALOG.rows:[];
    const rates=window.GP_CATALOG?.tariffs||{};
    const el=id=>document.getElementById(id),t=()=>copy[lang];
    const combos={};
    const normalize=value=>value.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLocaleLowerCase().trim();
    function combobox(inputId,selectId,listId,wrapperId,isModel=false){
        const input=el(inputId),select=el(selectId),list=el(listId),wrapper=el(wrapperId);
        let matches=[],active=-1;
        function close(){list.hidden=true;input.setAttribute('aria-expanded','false');input.removeAttribute('aria-activedescendant');active=-1;}
        function choose(item,focus=true){
            select.value=item.value;input.value=item.textContent;
            select.dispatchEvent(new Event('change',{bubbles:true}));
            close();if(focus)input.focus();close();
        }
        function highlight(index){
            if(!matches.length)return;
            active=(index+matches.length)%matches.length;
            [...list.querySelectorAll('[role="option"]')].forEach((button,i)=>button.classList.toggle('gp-combo-highlight',i===active));
            const node=el(listId+'-'+active);input.setAttribute('aria-activedescendant',node.id);node.scrollIntoView({block:'nearest'});
        }
        function open(query=''){
            if(input.disabled)return;
            matches=[...select.options].filter(o=>o.value&&normalize(o.textContent).includes(normalize(query)));
            active=-1;input.removeAttribute('aria-activedescendant');
            list.replaceChildren();
            matches.forEach((item,i)=>{
                const button=document.createElement('button');button.type='button';button.tabIndex=-1;button.id=listId+'-'+i;
                button.setAttribute('role','option');button.setAttribute('aria-selected',String(item.value===select.value));
                button.textContent=item.textContent;button.addEventListener('click',()=>choose(item));list.appendChild(button);
            });
            if(!matches.length){
                const empty=document.createElement('p');empty.className='gp-combo-empty';empty.setAttribute('role','status');
                empty.textContent=lang==='en'?'No matches. Contact us on WhatsApp using the button below.':'Nessun risultato. Puoi contattarci su WhatsApp dal pulsante qui sotto.';list.appendChild(empty);
            }
            list.hidden=false;input.setAttribute('aria-expanded','true');
        }
        input.addEventListener('focus',()=>{open();input.select();});
        input.addEventListener('click',()=>open());
        input.addEventListener('input',()=>{
            select.value='';select.dispatchEvent(new Event('change',{bubbles:true}));open(input.value);
        });
        input.addEventListener('keydown',event=>{
            if(event.isComposing)return;
            if(event.key==='ArrowDown'||event.key==='ArrowUp'){
                event.preventDefault();if(list.hidden)open(input.value===select.selectedOptions[0]?.textContent?'':input.value);
                highlight(active<0?(event.key==='ArrowDown'?0:matches.length-1):active+(event.key==='ArrowDown'?1:-1));
            }else if(event.key==='Enter'){
                event.preventDefault();if(list.hidden)open(input.value);else if(matches.length)choose(matches[active<0?0:active]);
            }else if(event.key==='Escape'){event.preventDefault();close();
            }else if(event.key==='Tab'){
                const exact=[...select.options].find(o=>o.value&&normalize(o.textContent)===normalize(input.value));
                if(exact&&select.value!==exact.value)choose(exact,false);close();
            }
        });
        wrapper.addEventListener('focusout',event=>{if(!wrapper.contains(event.relatedTarget))close();});
        document.addEventListener('pointerdown',event=>{if(!wrapper.contains(event.target))close();});
        return {
            sync(){
                close();input.value=select.value?select.selectedOptions[0].textContent:'';
                input.disabled=isModel&&!el('gpVehicleBrand').value;
                input.placeholder=lang==='en'?(isModel?(input.disabled?'Select a make first':'Type or select the model'):'Type or select the make'):(isModel?(input.disabled?'Seleziona prima la marca':'Scrivi o seleziona il modello'):'Scrivi o seleziona la marca');
            },close
        };
    }
    function option(value,text){const o=document.createElement('option');o.value=value;o.textContent=text;return o;}
    function models(){
        const previous=el('gpVehicleModel').value;
        const matches=rows.filter(r=>r.brand===el('gpVehicleBrand').value);
        el('gpVehicleModel').replaceChildren(option('',t().chooseModel),...matches.map(r=>option(r.id,r.model+(r.variant?' — '+r.variant:''))));
        if(matches.some(r=>r.id===previous))el('gpVehicleModel').value=previous;
        el('gpModelEmpty').hidden=matches.length>0||!el('gpVehicleBrand').value;
        combos.model?.sync();
    }
    function refresh(){
        selected=rows.find(r=>r.id===el('gpVehicleModel').value)||null;seats=el('gpVehicleSeats').value;
        let key=mode==='moto'?'moto':'';
        if(mode==='catalog'&&selected){
            if(selected.configuration_tariffs){
                const choices=Object.entries(selected.configuration_tariffs);
                key=choices.length===1?choices[0][1]:(selected.configuration_tariffs[seats]||'');
            }else if(selected.max_seats>=7){
                if(seats==='base'&&!(selected.min_seats>=7))key=selected.tariff_key;
                if(seats==='7'&&!(selected.min_seats>=8))key=selected.seven_tariff_key||'posti_7';
                if(seats==='8-9'&&selected.max_seats>=8)key='posti_8_9';
            }else key=selected.tariff_key;
        }
        tariff=key&&rates[key]?{...rates[key],key}:null;
        el('gpCatalogFields').hidden=mode!=='catalog';
        el('gpVehicleUnknown').hidden=mode==='moto';
        el('gpBookingFields').hidden=mode==='unknown';
        el('gpVehicleSeatsGroup').hidden=mode!=='catalog'||!selected||(selected.configuration_tariffs?Object.keys(selected.configuration_tariffs).length<2:selected.max_seats<7);
        el('gpVehicleHint').textContent=tariff&&parkingMode==='daily'?t().night+new Intl.NumberFormat(lang==='en'?'en-GB':'it-IT',{style:'currency',currency:'EUR'}).format(tariff.day):rows.length?'':t().unavailable;
        root.querySelectorAll('[data-mode]').forEach(b=>{b.classList.toggle('active',b.dataset.mode===mode);b.setAttribute('aria-pressed',String(b.dataset.mode===mode));});
        // Retain legacy nodes only for the existing hourly calculation; never show categories/sizes.
        el('vehicleToggleBtn').hidden=true;el('vehicleSelectGrid').hidden=true;
        emit(tariff?.vehicle_type||'');
    }
    function seatingOptions(){
        selected=rows.find(r=>r.id===el('gpVehicleModel').value)||null;
        const options=[option('',t().chooseSeats)];
        if(selected?.configuration_tariffs){
            for(const configuration of Object.keys(selected.configuration_tariffs)) options.push(option(configuration,configuration==='base'?t().base:configuration==='7'?t().seven:t().eight));
        }else if(selected?.max_seats>=7){
            if(!(selected.min_seats>=7))options.push(option('base',t().base));
            if(!(selected.min_seats>=8))options.push(option('7',t().seven));
            if(selected.max_seats>=8)options.push(option('8-9',t().eight));
        }
        el('gpVehicleSeats').replaceChildren(...options);
        if(options.length===2)el('gpVehicleSeats').value=options[1].value;
    }
    function translate(next){
        lang=next==='en'?'en':'it';
        for(const scope of [root,el('gpUnknownDialog')])scope.querySelectorAll('[data-vtext]').forEach(n=>n.textContent=t()[n.dataset.vtext]);
        const brand=el('gpVehicleBrand').value,oldSeats=el('gpVehicleSeats').value;
        el('gpVehicleBrand').replaceChildren(option('',t().chooseBrand),...Array.from(new Set(rows.map(r=>r.brand))).sort((a,b)=>a.localeCompare(b)).map(b=>option(b,b)));
        el('gpVehicleBrand').value=brand;combos.brand?.sync();models();seatingOptions();
        if([...el('gpVehicleSeats').options].some(o=>o.value===oldSeats))el('gpVehicleSeats').value=oldSeats;
        const contact=window.GP_BRAND || {}; const link=el('gpVehicleWhatsapp');
        if(contact.contact_url){link.href=contact.contact_url+(contact.is_whatsapp?'?text=':'?body=')+encodeURIComponent(t().message);link.hidden=false;link.textContent=lang==='en'?'Contact us':'Contattaci';if(!contact.is_whatsapp)el('gpUnknownDialog').querySelector('[data-vtext=modalText]').textContent=lang==='en'?'Contact us to check your vehicle and price together.':'Contattaci per verificare insieme il veicolo e la tariffa.';}
        else {link.removeAttribute('href');link.hidden=true;el('gpUnknownDialog').querySelector('[data-vtext=modalText]').textContent=lang==='en'?'Contact the parking facility using the contact details on this website.':'Contatta la struttura tramite i recapiti presenti sul sito.';}
        refresh();
    }
    function resume(){mode='catalog';refresh();}
    function unknown(){
        mode='unknown';el('gpVehicleModel').value='';combos.model?.sync();combos.brand?.close();seatingOptions();refresh();
        const dialog=el('gpUnknownDialog');if(!dialog.open)dialog.showModal();
    }
    window.GPVehiclePicker={
        init(callback,currentLang){
            root=el('gpVehiclePicker');if(!root)return;emit=callback;
            combos.brand=combobox('gpBrandInput','gpVehicleBrand','gpBrandOptions','gpBrandCombo');
            combos.model=combobox('gpModelInput','gpVehicleModel','gpModelOptions','gpModelCombo',true);
            root.querySelectorAll('[data-mode]').forEach(b=>b.addEventListener('click',()=>{mode=b.dataset.mode;refresh();}));
            el('gpVehicleUnknown').addEventListener('click',unknown);
            el('gpVehicleBrand').addEventListener('change',()=>{el('gpVehicleModel').value='';models();seatingOptions();refresh();});
            el('gpVehicleModel').addEventListener('change',()=>{seatingOptions();refresh();});
            el('gpVehicleSeats').addEventListener('change',refresh);
            el('gpUnknownBack').addEventListener('click',()=>el('gpUnknownDialog').close());
            el('gpUnknownDialog').addEventListener('close',resume);
            translate(currentLang);
        },
        translate(next){if(root)translate(next);},
        setParkingType(type){parkingMode=type;if(root)refresh();},
        canChoose(type){return !!tariff&&type===tariff.vehicle_type&&mode!=='unknown';},
        validate(){const valid=!!tariff&&mode!=='unknown';if(!valid){if(mode==='unknown')unknown();else{el('gpVehicleHint').textContent=t().missing;root.scrollIntoView({behavior:'smooth',block:'center'});}}return valid;},
        nightlyRate(){return tariff?Number(tariff.day):null;},
        payload(){return{vehicle_selection:mode,catalog_vehicle_id:mode==='catalog'&&selected?selected.id:'',catalog_seats:mode==='catalog'?seats:'',catalog_version:window.GP_CATALOG?.version||'',catalog_tariff_key:tariff?.key||''};},
        model(){return mode==='catalog'&&selected?[selected.brand,selected.model,selected.variant].filter(Boolean).join(' ').toUpperCase().slice(0,50):mode==='moto'?(lang==='en'?'MOTORCYCLE':'MOTOCICLO'):'';},
        reset(){mode='catalog';parkingMode='daily';el('gpVehicleBrand').value='';el('gpVehicleModel').value='';combos.brand?.sync();models();seatingOptions();refresh();}
    };
})();
