# Checklist della release 3.8.1

- Identità originaria rimossa da codice, moduli, email e documentazione pubblica.
- Logo Accosta ccà e dati attività configurabili da amministratore con nonce.
- Nessuna chiave API, password, database o wp-config.php nei pacchetti.
- Asset e avvisi vendor conservati.
- Motore tariffario e protocollo GP conservati: verificare le condizioni commerciali prima dell'uso su una nuova attività.
- Controlli offline in tools/check-public-plugin.py; report escluso dai commit in release/check-results.json.
- Prima dell'uso operativo: collaudare un sito WordPress di prova con posta controllata, frontend mobile, cron e bridge HTTPS. Non dichiarare recapito SMTP o integrazione end-to-end verificati dai soli test offline.

Il plugin ZIP si installa da WordPress; lo ZIP sorgenti è per sviluppo e redistribuzione.
