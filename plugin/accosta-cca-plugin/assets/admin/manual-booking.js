document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('gp-manual-booking');
    if (!form) return;
    const field = name => form.elements.namedItem(name);
    const total = document.getElementById('gp-manual-total');
    let timer, sequence = 0;
    async function preview(seq) {
        if (field('manual_tariff_key').value === 'personalizzato') {
            total.textContent = field('price').value ? `Totale fisso: € ${Number(field('price').value).toFixed(2)}` : 'Inserisci l’importo fisso.';
            return;
        }
        const body = new FormData(form);
        body.set('action', 'gp_manual_quote'); body.set('nonce', GP_MANUAL.nonce);
        try {
            const response = await fetch(GP_MANUAL.url, {method:'POST', body, credentials:'same-origin'});
            const result = await response.json();
            if (seq !== sequence) return;
            total.textContent = result.success ? `Totale previsto: € ${result.data.price} — ${result.data.price_details}` : String(result.data || 'Completa date e orari.');
        } catch (_) { if (seq === sequence) total.textContent = 'Anteprima non disponibile. Il totale sarà verificato al salvataggio.'; }
    }
    function schedule() {
        clearTimeout(timer); const seq = ++sequence;
        const selected = field('manual_tariff_key').value;
        const custom = selected === 'personalizzato';
        field('vehicle_type').value = custom ? 'personalizzato' : GP_MANUAL.tariffs[selected].vehicle_type;
        field('phone').required = !custom;
        field('model').required = custom;
        field('price').required = custom;
        field('price').disabled = !custom;
        document.getElementById('gp-fixed-price').hidden = !custom;
        total.textContent = custom ? 'Importo fisso concordato.' : 'Calcolo del totale…';
        timer = setTimeout(() => preview(seq), 250);
    }
    form.addEventListener('input', event => {
        if (['plate','model'].includes(event.target.name)) event.target.value = event.target.value.toUpperCase();
        schedule();
    });
    form.addEventListener('change', schedule);
    schedule();
});
