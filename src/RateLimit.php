<?php
declare(strict_types=1);

/** Límite de intentos por ventana de tiempo, guardado en la BD (no depende de la cookie del atacante). */
final class RateLimit
{
    /** Registra un intento y devuelve false si ya se superó el máximo en la ventana. */
    public static function attempt(string $bucket, string $subject, int $max, int $windowSec): bool
    {
        $k = hash_hmac('sha256', $bucket . '|' . mb_strtolower($subject), (string) (config('app_key') ?: config('root')));
        if (random_int(1, 100) === 1) { Db::run('DELETE FROM rate_limits WHERE created_at < DATE_SUB(NOW(), INTERVAL 2 DAY)'); }
        $n = (int) Db::val('SELECT COUNT(*) FROM rate_limits WHERE bucket = ? AND k = ? AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)', [$bucket, $k, $windowSec]);
        if ($n >= $max) { return false; }
        Db::run('INSERT INTO rate_limits (bucket, k) VALUES (?, ?)', [$bucket, $k]);
        return true;
    }

    /** Cuenta sin registrar (para consultar el estado). */
    public static function count(string $bucket, string $subject, int $windowSec): int
    {
        $k = hash_hmac('sha256', $bucket . '|' . mb_strtolower($subject), (string) (config('app_key') ?: config('root')));
        return (int) Db::val('SELECT COUNT(*) FROM rate_limits WHERE bucket = ? AND k = ? AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)', [$bucket, $k, $windowSec]);
    }

    /** Respuesta 429 estándar. */
    public static function deny(string $msg = 'Demasiadas solicitudes. Intenta de nuevo en unos minutos.'): never
    {
        http_response_code(429);
        header('Retry-After: 600');
        header('Content-Type: text/plain; charset=utf-8');
        exit($msg);
    }
}
