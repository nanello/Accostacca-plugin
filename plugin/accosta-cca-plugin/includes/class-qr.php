<?php
if (!defined('ABSPATH')) exit;

/** QR generation never sends a booking token to another host. */
class GP_QR {
    public static function png($url) {
        if (!function_exists('imagepng')) return null;
        require_once GP_PLUGIN_DIR . 'assets/vendor/qrcode-generator.php';
        $qr = \AccostaQR\QRCode::getMinimumQRCode($url, \AccostaQR\QR_ERROR_CORRECT_LEVEL_L);
        $image = $qr->createImage(4, 4);
        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);
        return $png;
    }

    public static function embed($mailer) {
        if (!preg_match('/data-gp-qr-url="([^"]+)"/', $mailer->Body, $match)) return;
        $url = html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
        // Accept only our own generated verification links.
        if (strpos($url, home_url('/prenotazione/')) !== 0) return;
        try { $png = self::png($url); } catch (Throwable $e) { $png = null; }
        if ($png) $mailer->addStringEmbeddedImage($png, 'gp-booking-qr', 'prenotazione.png', 'base64', 'image/png');
        else $mailer->Body = preg_replace('/<img[^>]+data-gp-qr-url="[^"]+"[^>]*>/', '', $mailer->Body);
    }
}
