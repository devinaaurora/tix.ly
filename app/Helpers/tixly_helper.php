<?php

use App\Libraries\AppSettings;
use App\Models\ActivityLogModel;

if (! function_exists('rupiah')) {
    function rupiah($value, bool $free = true): string
    {
        $value = (float) $value;
        if ($free && $value <= 0) {
            return 'Gratis';
        }

        return 'Rp' . number_format($value, 0, ',', '.');
    }
}

if (! function_exists('tgl')) {
    /** Format tanggal Indonesia, contoh: Sab, 14 Feb 2027 */
    function tgl(?string $date, bool $withDay = true, bool $withTime = false): string
    {
        if (! $date) {
            return '-';
        }
        $ts     = strtotime($date);
        $hari   = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $bulan  = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $out    = ($withDay ? $hari[(int) date('w', $ts)] . ', ' : '') . date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);

        return $withTime ? $out . ' · ' . date('H:i', $ts) : $out;
    }
}

if (! function_exists('jam')) {
    function jam(?string $time): string
    {
        return $time ? substr($time, 0, 5) : '-';
    }
}

if (! function_exists('auth_user')) {
    /** Data user yang sedang login (disimpan di session). */
    function auth_user(?string $key = null)
    {
        $user = is_cli() ? null : session('auth_user');
        if ($key === null) {
            return $user;
        }

        return $user[$key] ?? null;
    }
}

if (! function_exists('is_role')) {
    function is_role(string ...$roles): bool
    {
        return in_array(auth_user('role'), $roles, true);
    }
}

if (! function_exists('manage_url')) {
    /** URL area pengelola sesuai role (admin / organizer). */
    function manage_url(string $path = ''): string
    {
        $prefix = auth_user('role') === 'organizer' ? 'organizer' : 'admin';

        return site_url(trim($prefix . '/' . ltrim($path, '/'), '/'));
    }
}

if (! function_exists('home_url_for_role')) {
    function home_url_for_role(?string $role): string
    {
        return match ($role) {
            'admin'     => site_url('admin/dashboard'),
            'organizer' => site_url('organizer/dashboard'),
            'officer'   => site_url('officer/scan'),
            default     => site_url('customer/dashboard'),
        };
    }
}

if (! function_exists('log_activity')) {
    /** NFR-015: catat aktivitas penting. */
    function log_activity(string $activity, string $description = '', ?int $userId = null): void
    {
        try {
            (new ActivityLogModel())->insert([
                'user_id'     => $userId ?? auth_user('id'),
                'activity'    => $activity,
                'description' => mb_substr($description, 0, 255),
                'ip_address'  => is_cli() ? '127.0.0.1' : service('request')->getIPAddress(),
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Gagal mencatat activity log: ' . $e->getMessage());
        }
    }
}

if (! function_exists('app_setting')) {
    function app_setting(string $key, $default = null)
    {
        return AppSettings::get($key, $default);
    }
}

if (! function_exists('status_badge')) {
    /** Badge status bergaya "stempel". */
    function status_badge(?string $status): string
    {
        $map = [
            'pending'   => ['Menunggu', 'stamp-peach'],
            'paid'      => ['Lunas', 'stamp-blue'],
            'expired'   => ['Kedaluwarsa', 'stamp-muted'],
            'cancelled' => ['Dibatalkan', 'stamp-muted'],
            'refunded'  => ['Refund', 'stamp-ink'],
            'failed'    => ['Gagal', 'stamp-danger'],
            'valid'     => ['Valid', 'stamp-blue'],
            'used'      => ['Terpakai', 'stamp-ink'],
            'success'   => ['Berhasil', 'stamp-blue'],
            'rejected'  => ['Ditolak', 'stamp-danger'],
            'draft'     => ['Draft', 'stamp-muted'],
            'published' => ['Tayang', 'stamp-blue'],
            'archived'  => ['Arsip', 'stamp-muted'],
            'active'    => ['Aktif', 'stamp-blue'],
            'inactive'  => ['Nonaktif', 'stamp-muted'],
            'open'      => ['Dijual', 'stamp-blue'],
            'upcoming'  => ['Segera', 'stamp-peach'],
            'closed'    => ['Ditutup', 'stamp-muted'],
            'soldout'   => ['Habis', 'stamp-danger'],
        ];
        [$label, $class] = $map[$status] ?? [ucfirst((string) $status), 'stamp-muted'];

        return '<span class="stamp ' . $class . '">' . esc($label) . '</span>';
    }
}

if (! function_exists('poster_url')) {
    function poster_url(?string $poster): string
    {
        return $poster ? base_url('uploads/posters/' . $poster) : base_url('assets/img/poster-placeholder.svg');
    }
}

if (! function_exists('role_label')) {
    function role_label(?string $role): string
    {
        return [
            'admin'     => 'Super Admin',
            'organizer' => 'Event Organizer',
            'officer'   => 'Ticket Officer',
            'customer'  => 'Customer',
        ][$role] ?? (string) $role;
    }
}

if (! function_exists('initials')) {
    function initials(?string $name): string
    {
        $parts = preg_split('/\s+/', trim((string) $name));
        $out   = '';
        foreach (array_slice($parts, 0, 2) as $p) {
            $out .= mb_strtoupper(mb_substr($p, 0, 1));
        }

        return $out ?: '?';
    }
}

if (! function_exists('ui_theme')) {
    /** Tema tampilan aplikasi. Versi final memakai tema terang. */
    function ui_theme(): string
    {
        return 'light';
    }
}
