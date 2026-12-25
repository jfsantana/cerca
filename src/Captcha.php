<?php
declare(strict_types=1);

/** Captcha propio (imagen con GD, sin servicios externos). La respuesta vive solo en la sesión, es de un solo uso y caduca a los 10 min. */
final class Captcha
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';   // sin 0/O/1/I para evitar confusión
    private const TTL = 600;

    public static function issue(string $form): string
    {
        $code = '';
        for ($i = 0; $i < 5; $i++) { $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)]; }
        $_SESSION['captcha'][$form] = ['h' => hash('sha256', $code . '|' . session_id()), 't' => time(), 'tries' => 0];
        return $code;
    }

    public static function check(string $form, string $answer): bool
    {
        $c = $_SESSION['captcha'][$form] ?? null;
        if (!$c || $c['t'] < time() - self::TTL || $c['tries'] >= 5) { unset($_SESSION['captcha'][$form]); return false; }
        $_SESSION['captcha'][$form]['tries']++;
        $ok = hash_equals($c['h'], hash('sha256', strtoupper(preg_replace('/\s+/', '', $answer)) . '|' . session_id()));
        if ($ok) { unset($_SESSION['captcha'][$form]); }
        return $ok;
    }

    /** Campo HTML del formulario: imagen + caja de texto. */
    public static function field(string $form): string
    {
        $src = e(web_path('captcha.php')) . '?f=' . rawurlencode($form);
        return '<div class="captcha-box"><label for="cap-' . e($form) . '">Verificación: escribe los caracteres de la imagen *</label>'
            . '<div class="captcha-row"><img src="' . $src . '&amp;r=' . time() . '" width="170" height="56" alt="Imagen con 5 caracteres de verificación" data-captcha-src="' . $src . '">'
            . '<button type="button" class="captcha-refresh" data-captcha-refresh aria-label="Cambiar imagen">↻</button>'
            . '<input id="cap-' . e($form) . '" name="captcha" required autocomplete="off" autocapitalize="characters" maxlength="8" inputmode="text" aria-describedby="cap-help-' . e($form) . '"></div>'
            . '<small id="cap-help-' . e($form) . '" class="muted">¿No se lee? Pulsa ↻. Si no puedes completarla, escríbenos por WhatsApp.</small></div>';
    }

    public static function png(string $form): void
    {
        $code = self::issue($form);
        $w = 170; $h = 56;
        $im = imagecreatetruecolor($w, $h);
        imagefilledrectangle($im, 0, 0, $w, $h, imagecolorallocate($im, 238, 244, 232));
        for ($i = 0; $i < 7; $i++) {
            imageline($im, random_int(0, $w), random_int(0, $h), random_int(0, $w), random_int(0, $h), imagecolorallocate($im, random_int(120, 190), random_int(150, 200), random_int(130, 190)));
        }
        for ($i = 0; $i < 120; $i++) { imagesetpixel($im, random_int(0, $w - 1), random_int(0, $h - 1), imagecolorallocate($im, 90, 120, 110)); }
        $x = 12;
        foreach (str_split($code) as $ch) {
            $tile = imagecreatetruecolor(30, 40);
            $bg = imagecolorallocate($tile, 238, 244, 232);
            imagefilledrectangle($tile, 0, 0, 30, 40, $bg);
            $big = imagecreatetruecolor(10, 14);
            imagefilledrectangle($big, 0, 0, 10, 14, $bg);
            imagestring($big, 5, 1, 0, $ch, imagecolorallocate($big, random_int(10, 60), random_int(50, 90), random_int(50, 90)));
            imagecopyresized($tile, $big, 0, 0, 0, 0, 30, 40, 10, 14);   // letra ampliada
            $tile = imagerotate($tile, random_int(-14, 14), $bg) ?: $tile;
            imagecopymerge($im, $tile, $x, random_int(4, 12), 0, 0, imagesx($tile) > 34 ? 34 : imagesx($tile), min(imagesy($tile), $h - 4), 100);
            $x += 29;
            imagedestroy($big);
        }
        header('Content-Type: image/png');
        header('Cache-Control: no-store, max-age=0');
        header('X-Content-Type-Options: nosniff');
        imagepng($im);
    }
}
