<?php
if (!defined('ABSPATH')) exit;

class GP_Barcode {
    public static function png($code) {
        if (!function_exists('imagepng') || !preg_match('/^[A-Z0-9-]{3,40}$/D', $code)) return null;
        $patterns = json_decode(file_get_contents(GP_PLUGIN_DIR . 'assets/barcode-code39.json'), true);
        $image = imagecreatetruecolor((strlen($code) + 2) * 26 + 40, 120);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        imagefill($image, 0, 0, $white);
        $x = 20;
        foreach (str_split('*' . $code . '*') as $char) {
            foreach (str_split($patterns[$char]) as $i => $width) {
                $w = $width === 'w' ? 4 : 2;
                if ($i % 2 === 0) imagefilledrectangle($image, $x, 10, $x + $w - 1, 109, $black);
                $x += $w;
            }
            $x += 2;
        }
        ob_start(); imagepng($image); $png = ob_get_clean(); imagedestroy($image);
        return $png;
    }

    public static function embed($mailer) {
        if (!preg_match('/data-gp-barcode="([^"]+)"/', $mailer->Body, $match)) return;
        try { $png = self::png(html_entity_decode($match[1], ENT_QUOTES, 'UTF-8')); }
        catch (Throwable $e) { $png = null; }
        if ($png) $mailer->addStringEmbeddedImage($png, 'gp-booking-qr', 'prenotazione.png', 'base64', 'image/png');
        else $mailer->Body = preg_replace('/<img[^>]+data-gp-barcode="[^"]+"[^>]*>/', '', $mailer->Body);
    }
}
