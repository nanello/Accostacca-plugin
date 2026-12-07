# Accosta ccà Plugin

<img src="plugin/accosta-cca-plugin/assets/accosta-logo.png" alt="Accosta ccà" width="420">

Plugin WordPress per prenotazioni di parcheggio, catalogo veicoli, calendario, inserimento manuale e notifiche IT/EN. Versione pubblica **3.8.1**, derivata dalla base 3.8.0 con identità aziendale rimossa e personalizzabile. GPL-3.0-only.

## Installazione

1. Scaricare `Accosta-cca-plugin-3.8.1.zip` e installarlo da **WordPress → Plugin → Aggiungi plugin → Carica plugin**.
2. Attivare una sola versione del plugin che usa il protocollo GP. Non attivare contemporaneamente la base e questo fork.
3. Aprire **Prenotazioni Garage → Dati attività** e configurare nome, indirizzo, telefono, WhatsApp con prefisso internazionale, email pubblica e destinatario delle notifiche.
4. Link mappa, servizi e recensioni sono facoltativi: senza URL il relativo collegamento viene omesso. È incluso il logo Accosta ccà; si può impostare l'URL del proprio logo.
5. Se il mittente email è vuoto viene conservato quello configurato da WordPress/SMTP; il destinatario notifiche, se vuoto, usa l'email amministratore WordPress. I destinatari interni non vengono esposti nella configurazione JavaScript pubblica.

## Pagine e shortcode

- Modulo prenotazione: `[prenota_parcheggio]`.
- Pagina con slug **prenotazione**: `[verifica_prenotazione]`, necessaria per i link `/prenotazione/?code=...`.
- Calendario frontend riservato agli amministratori: `[calendario_garage]`.
- Preventivo noleggio: `[custom_rental_request]` oppure `[en_custom_rental_request]`.

Tema e pagine del sito non sono inclusi. Configurare il fuso orario WordPress, la pagina privacy, la posta e WordPress Cron o un cron server. GD serve per generare immagini QR/codici a barre nelle email; gli asset browser sono inclusi.

## Funzioni e condizioni

La modifica 3.8.1 riguarda identità e contatti, non il motore tariffario della base: restano categorie, prezzi iniziali, eccedenza giornaliera di 2 €/ora fino a 10 €, tolleranza, checkout mattutino e chiusure festive. Il catalogo pubblico mantiene la propria gestione di veicoli e prezzi. Le condizioni vanno verificate per la propria attività; non viene dichiarata una personalizzazione completa di tutte le politiche commerciali.

Restano coda notifiche con ritentativi, conferma al cliente, riepilogo al personale, chiusura con coupon di 5 € per una successiva sosta di almeno due notti e richiesta recensione se il link è configurato. La registrazione del pagamento non viene annullata per un errore email. “Sent” indica accettazione del trasporto, non garantisce il recapito finale.

## Desktop e bridge

Compatibile con il protocollo prenotazioni del desktop Accosta ccà 1.2.0. In modalità prenotazioni locali il desktop non usa questo plugin.

`bridge/api-prenotazioni.example.php` è un **esempio senza chiavi incorporate**: copiarlo nella radice WordPress come `api-prenotazioni.php`, configurare la variabile ambiente `ACCOSTA_API_KEY` e usare HTTPS. Vedere `docs/BRIDGE.md`. `.env.example` è documentazione, non viene caricato automaticamente.

La chiave viene verificata prima di caricare WordPress. Senza configurazione il bridge rifiuta le richieste. Non caricare su GitHub chiavi reali o wp-config.php. I prefissi tecnici GP e i codici esistenti sono mantenuti per compatibilità e non sono dati aziendali.

## Sviluppo e verifiche

```text
python tools/check-public-plugin.py --php /percorso/php
python tools/package-plugin.py
```

Richiede Python, PHP CLI e Node.js. Controlli offline: sintassi PHP/JS e script inline, bootstrap con funzioni WordPress simulate, dati aziendali, destinatari e mittente email, link opzionali, autorizzazione/nonce delle impostazioni e autenticazione del bridge. Nessun database reale o invio email nei test.

Questi controlli non sostituiscono un collaudo completo su una nuova installazione WordPress o una verifica SMTP. I file e i database operativi non vengono modificati da questa preparazione.

## Struttura e pubblicazione

- `plugin/accosta-cca-plugin/`: plugin installabile e risorse.
- `bridge/`: esempio API desktop senza credenziali.
- `tests/`, `tools/`, `docs/`: controlli, packaging e istruzioni.
- `release/`: pacchetti locali esclusi da Git, da allegare alla release **v3.8.1**.

Repo consigliata: **accostacca-plugin**, separata dalla repo desktop **accostacca**. Il codice è GPLv3; le risorse terze conservano gli avvisi inclusi. Nessun dato di clienti, database o configurazione privata è incluso.

## Software desktop e compatibilità

Il progetto complementare è [Accosta ccà per Windows](https://github.com/nanello/accostacca). Per usare soltanto il modulo WordPress non è necessario installare il desktop.

- [Repo desktop](https://github.com/nanello/accostacca)
- [Installer e release desktop](https://github.com/nanello/accostacca/releases)
- [Tabella di compatibilità e modalità di utilizzo](docs/COMPATIBILITA.md)
