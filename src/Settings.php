<?php
declare(strict_types=1);

/** Configuración editable desde Admin > Configuración (tabla settings). */
final class Settings
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            try {
                self::$cache = array_column(Db::all('SELECT setting_key, value FROM settings'), 'value', 'setting_key');
            } catch (Throwable) {
                self::$cache = [];
            }
        }
        return self::$cache;
    }

    public static function get(string $key, string $default = ''): string
    {
        return (string) (self::all()[$key] ?? $default);
    }

    public static function set(string $key, string $value): void
    {
        Db::run('INSERT INTO settings (setting_key, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)', [$key, $value]);
        self::$cache = null;
    }
}
