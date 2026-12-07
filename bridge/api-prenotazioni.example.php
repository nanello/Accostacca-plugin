<?php
/** Accosta ccà desktop bridge. Copy to the WordPress web root as api-prenotazioni.php. */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
function ac_bridge_error($status,$message) {http_response_code($status);echo json_encode(['errore'=>$message]);exit;}
if (($_SERVER['HTTPS']??'')!=='on' && (string)($_SERVER['SERVER_PORT']??'')!=='443') ac_bridge_error(403,'HTTPS richiesto.');
$method=$_SERVER['REQUEST_METHOD']??'';
if (!in_array($method,['GET','POST'],true)) ac_bridge_error(405,'Metodo non consentito.');
$secret=getenv('ACCOSTA_API_KEY');
if (!is_string($secret) || strlen($secret)<32) ac_bridge_error(503,'Collegamento non configurato.');
$provided=$_SERVER['HTTP_X_API_KEY']??'';
if (!is_string($provided) || strlen($provided)>512 || !hash_equals($secret,$provided)) ac_bridge_error(401,'Chiave API non valida.');
$origin=$_SERVER['HTTP_ORIGIN']??'';
if ($origin) {
    $allowed=getenv('ACCOSTA_ALLOWED_ORIGIN');
    if (!$allowed || !hash_equals($allowed,$origin)) ac_bridge_error(403,'Origine non consentita.');
    header('Access-Control-Allow-Origin: '.$allowed);
}
// Authentication happens before bootstrapping WordPress or touching its database.
if (!defined('DISABLE_WP_CRON')) define('DISABLE_WP_CRON',true);
require __DIR__.'/wp-load.php';
if (!class_exists('AC_Brand') || !class_exists('GP_Reception')) ac_bridge_error(503,'Plugin Accosta ccà non attivo.');
GP_Reception::handle();
