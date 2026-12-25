<?php
declare(strict_types=1);

/** Bloques de texto editables (tabla site_content). */
final class Content
{
    private static ?array $cache = null;

    public static function get(string $key, string $default = ''): string
    {
        if (self::$cache === null) {
            try {
                self::$cache = array_column(Db::all('SELECT content_key, body FROM site_content'), 'body', 'content_key');
            } catch (Throwable) {
                self::$cache = [];
            }
        }
        return self::$cache[$key] ?? $default;
    }
}
