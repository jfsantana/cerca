<?php
declare(strict_types=1);

/** Fotos reales de la landing. Se re-codifican con GD (quita EXIF/GPS) y se guardan en la BD. */
final class LandingPhotos
{
    /** slot => [etiqueta, sugerencia de qué fotografiar] */
    public const SLOTS = [
        'hero_1'   => ['Portada · foto principal', 'Una persona o niño mostrando su pulsera/llavero CERCA, o un adulto acercando el teléfono al tag.'],
        'hero_2'   => ['Portada · foto izquierda', 'Un adulto mayor con su llavero, en un momento cotidiano.'],
        'hero_3'   => ['Portada · foto derecha', 'Una mascota con su medalla.'],
        'people_1' => ['Galería 1 · Niños', 'Niño o niña con su pulsera, jugando o con su familia.'],
        'people_2' => ['Galería 2 · Adultos mayores', 'Adulto mayor con su llavero o medalla.'],
        'people_3' => ['Galería 3 · Condición especial', 'Persona con condición especial acompañada, tranquila y a gusto.'],
        'people_4' => ['Galería 4 · Mascotas', 'Mascota con su medalla.'],
        'people_5' => ['Galería 5 · Adultos', 'Adulto con su tag o escaneándolo con el teléfono.'],
    ];
    private const MAX_BYTES = 8 * 1024 * 1024;
    private const MAX_SIDE = 1400;

    /** @return array<string,array> slot => fila sin los bytes de la imagen */
    public static function all(): array
    {
        try {
            return array_column(Db::all('SELECT slot, alt_text, caption, consent_ok, UNIX_TIMESTAMP(updated_at) v FROM landing_photos WHERE consent_ok = 1'), null, 'slot');
        } catch (Throwable) {
            return [];   // migración 005 aún no aplicada
        }
    }

    public static function url(string $slot, int|string $v): string
    {
        return web_path('media.php') . '?p=' . rawurlencode($slot) . '&v=' . (int) $v;
    }

    /** Procesa y guarda la subida. @return string|null mensaje de error */
    public static function save(string $slot, array $file, string $alt, string $caption, bool $consent, ?int $adminId): ?string
    {
        if (!isset(self::SLOTS[$slot])) { return 'Espacio de foto no válido.'; }
        if (!$consent) { return 'Confirma que cuentas con la autorización de la persona (o de su tutor) para publicar la foto.'; }
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) { return 'No se recibió la imagen.'; }
        if ($file['size'] > self::MAX_BYTES) { return 'La imagen pesa más de 8 MB.'; }
        $raw = (string) file_get_contents($file['tmp_name']);
        $info = @getimagesizefromstring($raw);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) { return 'Formato no permitido (usa JPG, PNG o WebP).'; }
        if ($info[0] * $info[1] > 40_000_000) { return 'La imagen es demasiado grande en píxeles.'; }
        $im = @imagecreatefromstring($raw);
        if (!$im) { return 'No se pudo leer la imagen.'; }
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {   // respeta la orientación antes de quitar el EXIF
            $ex = @exif_read_data('data://image/jpeg;base64,' . base64_encode($raw));
            $rot = match ((int) ($ex['Orientation'] ?? 1)) { 3 => 180, 6 => -90, 8 => 90, default => 0 };
            if ($rot) { $im = imagerotate($im, $rot, 0) ?: $im; }
        }
        [$w, $h] = [imagesx($im), imagesy($im)];
        if (max($w, $h) > self::MAX_SIDE) {
            $k = self::MAX_SIDE / max($w, $h);
            $im = imagescale($im, (int) round($w * $k), (int) round($h * $k)) ?: $im;
        }
        ob_start(); imagejpeg($im, null, 84); $jpg = (string) ob_get_clean();
        imagedestroy($im);
        Db::run('REPLACE INTO landing_photos (slot, image_mime, image_data, alt_text, caption, consent_ok, updated_by) VALUES (?,?,?,?,?,1,?)',
            [$slot, 'image/jpeg', $jpg, mb_substr($alt, 0, 200), mb_substr($caption, 0, 160), $adminId]);
        return null;
    }
}
