<?php
declare(strict_types=1);

/** Acuerdos legales versionados (BD) y registro de aceptaciones por cliente. */
final class Legal
{
    /** Alias público (URL) => código del documento. */
    public const PAGES = ['terminos' => 'terms', 'privacidad' => 'privacy', 'uso-aceptable' => 'aup', 'datos-sensibles' => 'health'];
    /** Casillas del registro: nombre del campo => documentos que cubre. */
    public const CHECKS = ['accept_terms' => ['terms', 'aup'], 'accept_privacy' => ['privacy'], 'accept_health' => ['health']];

    private static ?array $cache = null;

    /** Versión vigente de cada documento: código => fila. */
    public static function current(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            foreach (Db::all('SELECT * FROM legal_documents WHERE is_current = 1 ORDER BY id') as $r) { self::$cache[$r['code']] = $r; }
        }
        return self::$cache;
    }

    public static function url(string $code): string
    {
        $alias = array_search($code, self::PAGES, true);
        return web_path('legal.php') . '?d=' . urlencode($alias === false ? $code : $alias);
    }

    /** Sustituye las variables del texto ({{empresa}}, {{correo}}, {{sitio}}). */
    public static function fill(string $body): string
    {
        return strtr($body, [
            '{{empresa}}' => Settings::get('company_name', 'Venecode'),
            '{{correo}}' => Settings::get('contact_email', 'venecode.contact@gmail.com'),
            '{{sitio}}' => Settings::get('company_url', 'https://venecode.com'),
        ]);
    }

    /** Convierte el texto plano del documento en HTML seguro: «# » = título, «- » = viñeta, línea en blanco = párrafo. */
    public static function html(string $body): string
    {
        $out = ''; $list = false; $para = [];
        $flush = static function () use (&$out, &$para): void {
            if ($para) { $out .= '<p>' . implode('<br>', $para) . '</p>'; $para = []; }
        };
        foreach (explode("\n", self::fill(str_replace("\r\n", "\n", $body))) as $line) {
            $line = rtrim($line);
            if (str_starts_with($line, '- ')) {
                $flush();
                if (!$list) { $out .= '<ul>'; $list = true; }
                $out .= '<li>' . e(substr($line, 2)) . '</li>';
                continue;
            }
            if ($list) { $out .= '</ul>'; $list = false; }
            if ($line === '') { $flush(); }
            elseif (str_starts_with($line, '# ')) { $flush(); $out .= '<h2>' . e(substr($line, 2)) . '</h2>'; }
            else { $para[] = e($line); }
        }
        $flush();
        return $out . ($list ? '</ul>' : '');
    }

    /** Documentos vigentes que el cliente aún no aceptó. */
    public static function pending(int $customerId): array
    {
        $done = array_column(Db::all('SELECT document_id FROM legal_acceptances WHERE customer_id = ?', [$customerId]), 'document_id', 'document_id');
        return array_values(array_filter(self::current(), static fn (array $d): bool => !isset($done[$d['id']])));
    }

    /** Registra la aceptación de los documentos vigentes indicados (o todos): fecha, versión, huella del texto, huella de conexión. */
    public static function record(int $customerId, ?array $codes = null): int
    {
        $n = 0;
        foreach (self::current() as $code => $d) {
            if ($codes !== null && !in_array($code, $codes, true)) { continue; }
            $st = Db::run('INSERT IGNORE INTO legal_acceptances (customer_id, document_id, body_sha256, ip_hash, user_agent) VALUES (?,?,?,?,?)',
                [$customerId, $d['id'], hash('sha256', $d['title'] . "\n" . $d['body']), ip_hash(), mb_substr(clean_line((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 255) ?: null]);
            $n += $st->rowCount();
        }
        return $n;
    }

    /** Valida que se hayan marcado todas las casillas del registro. */
    public static function checksOk(array $post): bool
    {
        foreach (array_keys(self::CHECKS) as $f) { if (!isset($post[$f])) { return false; } }
        return self::current() !== [];
    }
}
