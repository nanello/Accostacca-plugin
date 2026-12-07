# Bridge desktop

1. Attivare il plugin sul sito e verificare HTTPS.
2. Configurare nel processo PHP/server **ACCOSTA_API_KEY** con un segreto casuale lungo almeno 32 caratteri, generato per il singolo sito. Da PHP CLI: `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`.
3. Copiare bridge/api-prenotazioni.example.php nella radice WordPress, accanto a wp-load.php, chiamandolo **api-prenotazioni.php**.
4. Nel desktop scegliere la modalità sito e configurare l'URL HTTPS completo del bridge e la stessa chiave.

La variabile deve essere disponibile a getenv() nel processo PHP del server web, non soltanto nella shell. `.env.example` non viene letto automaticamente e non va usato come file pubblico di credenziali. Il provider hosting deve supportare una configurazione ambiente privata.

Il desktop non invia Origin. Le richieste browser con Origin vengono rifiutate salvo corrispondenza esatta con **ACCOSTA_ALLOWED_ORIGIN**; non usare un CORS aperto. Il bridge richiede HTTPS visto dal server: se si usa un reverse proxy, configurare correttamente HTTPS nel server web, senza fidarsi indiscriminatamente degli header inoltrati dal client.

Risposte attese: 503 senza chiave configurata, 401 senza una chiave corretta, 403 senza HTTPS o con Origin non consentita. L'autenticazione avviene prima del bootstrap WordPress. La chiave concede accesso ai dati delle prenotazioni e va mantenuta privata; non va caricata nella repo o comunicata ai clienti.
