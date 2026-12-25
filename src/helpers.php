<?php
declare(strict_types=1);

function config(string $key, mixed $default = null): mixed
{
    return $GLOBALS['config'][$key] ?? $default;
}

function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** URL absoluta dentro de la app. base_url('admin/') */
function base_url(string $path = ''): string
{
    $base = Settings::get('site_url') ?: config('url', '');
    return rtrim((string) $base, '/') . '/' . ltrim($path, '/');
}

/** Ruta relativa a la raíz web (funciona aunque la app esté en subcarpeta). */
function web_path(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $dir = dirname($script);
        if (str_ends_with($dir, '/admin') || str_ends_with($dir, '/cuenta')) { $dir = dirname($dir); }
        $base = rtrim($dir === '.' ? '' : $dir, '/');
    }
    return $base . '/' . ltrim($path, '/');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['_csrf'] ?? '';
    $have = $_SESSION['csrf'] ?? '';
    // Un token vacío nunca es válido (antes, sin token en la sesión, un POST sin token pasaba).
    if (!is_string($sent) || $sent === '' || !is_string($have) || $have === '' || !hash_equals($have, $sent)) {
        http_response_code(403);
        exit('Sesión expirada. Recarga la página e inténtalo de nuevo.');
    }
}

function flash(?string $msg = null, string $type = 'ok'): ?array
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function money(float|string $amount, string $currency = 'USD'): string
{
    return number_format((float) $amount, 2, ',', '.') . ' ' . $currency;
}

/** Teléfono a formato internacional: +584122852922. Devuelve null si es inválido. */
function normalize_phone(string $raw, string $defaultCc = '58'): ?string
{
    $digits = preg_replace('/\D/', '', $raw) ?? '';
    if (str_starts_with(trim($raw), '+')) {
        // ya trae código de país
    } elseif (str_starts_with($digits, '00')) {
        $digits = substr($digits, 2);
    } elseif (str_starts_with($digits, '0')) {
        $digits = $defaultCc . substr($digits, 1);   // 0412... -> 58412...
    } elseif (strlen($digits) === 10) {
        $digits = $defaultCc . $digits;               // 412... -> 58412...
    }
    return (strlen($digits) >= 10 && strlen($digits) <= 15) ? '+' . $digits : null;
}

function phone_display(string $e164): string
{
    if (preg_match('/^\+58(\d{3})(\d{3})(\d{4})$/', $e164, $m)) {
        return "+58 {$m[1]} {$m[2]} {$m[3]}";
    }
    return $e164;
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $out = '';
    foreach (array_slice($parts, 0, 2) as $p) { $out .= mb_strtoupper(mb_substr($p, 0, 1)); }
    return $out ?: '?';
}

/** IP del visitante. X-Forwarded-For solo se acepta si la conexión viene de un proxy declarado en TRUSTED_PROXIES. */
function client_ip(): string
{
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    $trusted = (array) config('trusted_proxies', []);
    if ($trusted && in_array($remote, $trusted, true) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $chain = array_map('trim', explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']));
        for ($i = count($chain) - 1; $i >= 0; $i--) {
            if (!in_array($chain[$i], $trusted, true) && filter_var($chain[$i], FILTER_VALIDATE_IP)) { return $chain[$i]; }
        }
    }
    return $remote;
}

/** Huella de la IP (HMAC con APP_KEY): sirve para límites y estadísticas sin guardar la IP en claro. */
function ip_hash(?string $ip = null): string
{
    return hash_hmac('sha256', $ip ?? client_ip(), (string) (config('app_key') ?: config('root')));
}

/** Leyenda del precio de un plan por ficha: «18,00 USD por ficha · paquete completo de 4 fichas: 72,00 USD». Vacía si el plan no es por ficha. */
function plan_bundle_note(array $p): string
{
    if (empty($p['price_per_profile'])) { return ''; }
    return 'Paquete completo de ' . (int) $p['max_profiles'] . ' fichas: ' . money(Billing::planTotal($p), $p['currency']) . ' (se paga completo aunque registres menos; las demás las agregas después)';
}

/** Texto de una sola línea: quita saltos de línea y caracteres de control (evita inyección en vCard, correos y logs). */
function clean_line(string $v): string
{
    return trim((string) preg_replace('/[\x00-\x1F\x7F\x{2028}\x{2029}]+/u', ' ', $v));
}

/**
 * Detecta errores comunes al escribir un correo (gmail.colm, gmial.com, hotmal.com…) o dominios que no existen.
 * Devuelve el aviso en español o null si el correo parece correcto. Se asume ya validado con FILTER_VALIDATE_EMAIL.
 */
function email_typo_hint(string $email): ?string
{
    $domain = mb_strtolower((string) substr(strrchr($email, '@') ?: '', 1));
    if ($domain === '') { return null; }
    $known = ['gmail.com', 'hotmail.com', 'hotmail.es', 'outlook.com', 'outlook.es', 'yahoo.com', 'yahoo.es', 'icloud.com',
        'live.com', 'msn.com', 'aol.com', 'mail.com', 'me.com', 'proton.me', 'protonmail.com', 'gmx.com', 'yandex.com'];
    if (in_array($domain, $known, true)) { return null; }
    foreach ($known as $k) {
        if (levenshtein($domain, $k) <= 2) {
            return '¿Quisiste escribir «' . substr($email, 0, -strlen($domain)) . $k . '»? El dominio «' . $domain . '» parece un error de tipeo.';
        }
    }
    if (function_exists('checkdnsrr') && !checkdnsrr($domain . '.', 'MX') && !checkdnsrr($domain . '.', 'A')) {
        return 'El dominio «' . $domain . '» no existe. Revisa que el correo esté bien escrito.';
    }
    return null;
}

/** Texto de varias líneas: conserva \n pero quita \r y demás caracteres de control. */
function clean_text(string $v): string
{
    return trim((string) preg_replace('/[\x00-\x08\x0B-\x1F\x7F]+/u', '', str_replace("\r\n", "\n", $v)));
}

function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function log_error(string $msg): void
{
    @file_put_contents(APP_ROOT . '/storage/logs/app.log', '[' . date('c') . '] ' . $msg . PHP_EOL, FILE_APPEND);
}
