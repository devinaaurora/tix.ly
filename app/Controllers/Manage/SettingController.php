<?php

namespace App\Controllers\Manage;

use App\Libraries\AppSettings;

/** Settings: konfigurasi aplikasi (biaya admin, batas waktu bayar, persetujuan acara). */
class SettingController extends ManageBaseController
{
    public function index()
    {
        return $this->render('settings', ['title' => 'Pengaturan', 's' => AppSettings::all()]);
    }

    public function update()
    {
        if (! $this->validate([
            'app_name'       => 'required|max_length[40]',
            'tagline'        => 'permit_empty|max_length[120]',
            'support_email'  => 'required|valid_email',
            'admin_fee'      => 'required|is_natural',
            'expiry_minutes' => 'required|is_natural_no_zero|less_than_equal_to[1440]',
        ])) {
            return $this->failValidation();
        }
        $p = $this->request->getPost();
        AppSettings::save([
            'app_name'         => trim($p['app_name']),
            'tagline'          => trim($p['tagline'] ?? ''),
            'support_email'    => trim($p['support_email']),
            'admin_fee'        => (int) $p['admin_fee'],
            'expiry_minutes'   => (int) $p['expiry_minutes'],
            'require_approval' => ! empty($p['require_approval']),
        ]);
        log_activity('settings.update', 'Memperbarui pengaturan aplikasi');

        return redirect()->back()->with('success', 'Pengaturan disimpan.');
    }
}
