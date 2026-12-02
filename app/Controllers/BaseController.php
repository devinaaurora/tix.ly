<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 *
 * Extend this class in any new controllers:
 * ```
 *     class Home extends BaseController
 * ```
 *
 * For security, be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */

    protected $helpers = ['tixly', 'form', 'url', 'text'];

    /** Lempar 404 dengan pesan ramah. */
    protected function notFound(string $msg = 'Halaman tidak ditemukan')
    {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound($msg);
    }

    /** Label ramah untuk nama field pada pesan validasi. */
    private const LABELS = [
        'name' => 'Nama', 'email' => 'Email', 'phone' => 'No. HP', 'password' => 'Password', 'password_confirm' => 'Konfirmasi password',
        'current_password' => 'Password saat ini', 'customer_name' => 'Nama pemesan', 'customer_email' => 'Email pemesan', 'customer_phone' => 'No. HP pemesan',
        'agree' => 'Persetujuan', 'event_name' => 'Nama acara', 'category_id' => 'Kategori', 'description' => 'Deskripsi', 'event_date' => 'Tanggal acara',
        'start_time' => 'Jam mulai', 'end_time' => 'Jam selesai', 'venue' => 'Venue', 'city' => 'Kota', 'address' => 'Alamat', 'poster' => 'Poster',
        'ticket_name' => 'Nama tiket', 'price' => 'Harga', 'quota' => 'Kuota', 'max_per_order' => 'Maks per pesanan', 'sale_start' => 'Mulai dijual',
        'sale_end' => 'Selesai dijual', 'status' => 'Status', 'role_id' => 'Role', 'category_name' => 'Nama kategori', 'icon' => 'Ikon',
        'app_name' => 'Nama aplikasi', 'support_email' => 'Email bantuan', 'admin_fee' => 'Biaya admin', 'expiry_minutes' => 'Batas waktu bayar',
        'method' => 'Metode pembayaran', 'booking_code' => 'Kode booking', 'event_id' => 'Acara', 'tagline' => 'Tagline',
    ];

    protected function validate($rules, array $messages = []): bool
    {
        if (is_array($rules)) {
            foreach ($rules as $field => $r) {
                if (is_string($r) && isset(self::LABELS[$field])) {
                    $rules[$field] = ['label' => self::LABELS[$field], 'rules' => $r];
                }
            }
        }

        return parent::validate($rules, $messages);
    }

    /** Validasi singkat; kembali ke form dengan input & error bila gagal. */
    protected function failValidation()
    {
        return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
    }

    /**
     * @param CLIRequest|IncomingRequest $request
     *
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Load here all helpers you want to be available in your controllers that extend BaseController.
        // Caution: Do not put the this below the parent::initController() call below.
        // $this->helpers = ['form', 'url'];

        // Caution: Do not edit this line.
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.
        // $this->session = service('session');
    }
}
