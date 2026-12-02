<?php

namespace App\Libraries;

/**
 * Pengaturan aplikasi yang dapat diubah Super Admin dari halaman Settings.
 * Disimpan di writable/tixly_settings.json (bukan di version control).
 */
class AppSettings
{
    private static ?array $cache = null;

    public static function defaults(): array
    {
        return [
            'app_name'         => 'tix.ly',
            'tagline'          => 'Pesan tiketnya di sini, tunjukkan QR-nya di pintu masuk.',
            'support_email'    => 'halo@tixly.test',
            'admin_fee'        => (int) env('payment.adminFee', 5000),
            'expiry_minutes'   => (int) env('payment.expiryMinutes', 15),
            'require_approval' => true,
        ];
    }

    private static function path(): string
    {
        return WRITEPATH . 'tixly_settings.json';
    }

    public static function all(): array
    {
        if (self::$cache === null) {
            $saved       = is_file(self::path()) ? (json_decode((string) file_get_contents(self::path()), true) ?: []) : [];
            self::$cache = array_merge(self::defaults(), $saved);
        }

        return self::$cache;
    }

    public static function get(string $key, $default = null)
    {
        return self::all()[$key] ?? $default;
    }

    public static function save(array $values): void
    {
        $data = array_merge(self::all(), array_intersect_key($values, self::defaults()));
        file_put_contents(self::path(), json_encode($data, JSON_PRETTY_PRINT));
        self::$cache = $data;
    }
}
