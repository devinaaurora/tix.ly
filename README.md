# tix.ly, Online Ticket Booking & Management System

Latihan Web Framework (CodeIgniter 4) · **Devina Balqis Aurora, 5025241034**
Implementasi PRD *Aplikasi TIKETIN CodeIgniter 4* versi 1.0 (2 Desember 2026), dengan nama aplikasi **tix.ly**.

tix.ly adalah aplikasi pemesanan tiket berbasis web: pelanggan mencari acara, memilih tiket, checkout, membayar
(Virtual Account / QRIS / E-Wallet / Transfer Bank), lalu menerima **e-ticket ber-QR Code** yang dipindai petugas saat check-in.
Pengelola (Super Admin & Event Organizer) mendapat dashboard untuk acara, kategori tiket, transaksi, peserta, dan laporan.

## Teknologi

| Komponen | Teknologi |
|---|---|
| Backend | CodeIgniter 4.7, PHP 8.2+ |
| Database | MySQL 8 / MariaDB 10.x |
| Frontend | HTML5, CSS3, JavaScript, Bootstrap 5, Bootstrap Icons |
| Tabel & grafik | DataTables 2, Chart.js 4 |
| QR Code | chillerlan/php-qrcode (generate), html5-qrcode (scan kamera) |
| PDF / Excel | Dompdf, PhpSpreadsheet |
| Payment | tix.ly Pay, simulator payment gateway (webhook ber-signature HMAC-SHA256) |

Tampilan memakai tema terang bergaya kertas grid krem dengan navbar pill mengambang, ornamen bubble dan stiker, serta card slider (coverflow) yang menonjolkan kartu tengah. Ilustrasi poster acara contoh dibuat sesuai isi acaranya. Semua aset frontend (Bootstrap, font Outfit/Plus Jakarta Sans/JetBrains Mono, dsb.) disimpan lokal di `public/assets/vendor`, jadi tidak butuh CDN.

## Tampilan

Berikut beberapa halaman utama tix.ly sebagai gambaran alurnya, mulai dari pengunjung membuka beranda sampai pengelola melihat laporan. Tangkapan layar lainnya ada di folder [`screenshots/`](screenshots).

<table>
  <tr>
    <td width="50%" valign="top"><img src="screenshots/01-beranda.png" alt="Beranda"><br><sub>Beranda dengan slider acara terdekat dan daftar kategori</sub></td>
    <td width="50%" valign="top"><img src="screenshots/48-mobile-beranda.png" alt="Beranda versi mobile"><br><sub>Beranda saat dibuka dari HP</sub></td>
  </tr>
  <tr>
    <td valign="top"><img src="screenshots/05-login.png" alt="Login"><br><sub>Halaman login tanpa navbar</sub></td>
    <td valign="top"><img src="screenshots/10-gateway-virtual-account.png" alt="Simulator pembayaran"><br><sub>Pembayaran virtual account di simulator tix.ly Pay</sub></td>
  </tr>
  <tr>
    <td valign="top"><img src="screenshots/14-detail-e-ticket.png" alt="E-ticket"><br><sub>E-ticket ber-QR yang terbit setelah pembayaran lunas</sub></td>
    <td valign="top"><img src="screenshots/22-scan-berhasil.png" alt="Scan QR berhasil"><br><sub>Petugas memindai QR saat check-in</sub></td>
  </tr>
  <tr>
    <td valign="top"><img src="screenshots/25-dashboard-admin.png" alt="Dashboard admin"><br><sub>Dashboard admin berisi ringkasan penjualan dan grafik</sub></td>
    <td valign="top"><img src="screenshots/34-laporan-penjualan.png" alt="Laporan penjualan"><br><sub>Laporan penjualan yang bisa diekspor ke PDF dan Excel</sub></td>
  </tr>
</table>

## Instalasi (XAMPP / Laragon)

```bash
# 1. Ekstrak lalu masuk ke folder proyek
cd tixly

# 2. Pasang dependensi PHP
composer install

# 3. Buat file .env
cp .env.example .env        # Windows: copy .env.example .env
#    sesuaikan database.default.username / password (XAMPP: root, tanpa password)

# 4. Buat database "tixly" (phpMyAdmin atau CLI)
mysql -u root -e "CREATE DATABASE tixly CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"

# 5. Migrasi tabel + data contoh (akun demo, 12 acara, transaksi, check-in)
php spark migrate
php spark db:seed DatabaseSeeder

# 6. Jalankan
php spark serve
```

Buka **http://localhost:8080**. Ekstensi PHP yang perlu aktif: `intl`, `mbstring`, `gd`, `zip`, `mysqli` (di XAMPP aktifkan `extension=intl`, `extension=gd`, dan `extension=zip` pada `php.ini`).

> Mau pakai Apache XAMPP? Arahkan DocumentRoot / virtual host ke folder `public/`, ubah `app.baseURL` di `.env`,
> dan boleh ganti `payment.simulatorTransport = http` agar simulator mengirim callback lewat HTTP sungguhan.

### Akun demo (password semua: `password123`)

| Role | Email |
|---|---|
| Super Admin | admin@tixly.test |
| Event Organizer | organizer@tixly.test, organizer2@tixly.test |
| Ticket Officer | officer@tixly.test, officer2@tixly.test |
| Customer | customer@tixly.test (Budi Santoso), siti@, andi@, laras@, … `@tixly.test` |

Di halaman login (mode development) ada tombol pintasan untuk mengisi akun demo.

## Perintah CLI

| Perintah | Fungsi |
|---|---|
| `php spark bookings:expire` | Membatalkan booking yang melewati batas bayar & melepas stok. Pasang di cron/Task Scheduler tiap menit (aplikasi juga mengeceknya otomatis saat halaman dibuka). |
| `php spark tixly:selftest` | 17 skenario uji: perhitungan harga/stok, reservasi, kedaluwarsa, callback (signature, idempotency), **booking paralel tanpa overselling**, dan **check-in bersamaan hanya 1 yang berhasil**. |

## Alur pembayaran (simulator)

1. Customer memilih metode di halaman pesanan, lalu `POST /customer/payments` membuat transaksi dan mengarahkan ke `GET /pay/{ref}`.
2. Halaman **tix.ly Pay** (sandbox) menampilkan nomor VA, QRIS, atau instruksi e-wallet.
3. Tombol *Pembayaran berhasil/gagal* menyusun payload notifikasi, menandatanganinya dengan HMAC-SHA256 (`payment.serverKey`), lalu mengirimkannya ke `POST /webhooks/payment`.
4. Webhook memverifikasi signature, mencocokkan booking code dan nominal, memeriksa apakah transisi status sah, lalu menerapkan idempotency (`event_id` yang sama tidak diproses dua kali) dan mencatat ke `payment_logs`.
5. Jika status `paid`, kuantitas pindah dari reserved ke sold, booking jadi **Paid**, e-ticket + QR terbit, dan email dikirim (atau disimpan ke `writable/outbox/` bila SMTP belum diatur).

Contoh uji webhook manual:

```bash
BODY='{"event_id":"evt_1","payment_reference":"PAY-...","booking_code":"TXL-...","status":"paid","amount":205000}'
SIG=$(printf '%s' "$BODY" | openssl dgst -sha256 -hmac "SB-TIXLY-SERVER-KEY-ganti-di-produksi" | awk '{print $2}')
curl -X POST http://localhost:8080/webhooks/payment -H "Content-Type: application/json" -H "X-Tixly-Signature: $SIG" -d "$BODY"
```

## Struktur penting

```
app/
├── Config/Routes.php            # routing sesuai PRD bab 10 (+ method spoofing PUT/DELETE)
├── Filters/                     # AuthFilter, GuestFilter, RoleFilter (RBAC)
├── Controllers/
│   ├── AuthController, HomeController, EventController
│   ├── Customer/                # Booking, Payment, ETicket, Dashboard, Profile
│   ├── Manage/                  # area Admin & Organizer (data otomatis dibatasi per organizer)
│   ├── Officer/ScanController   # pemindai QR & riwayat check-in
│   ├── GatewaySimulatorController, PaymentWebhookController
├── Services/                    # BookingService, PaymentService, TicketService, QRCodeService, ReportService, NotificationService
├── Models/                      # 13 model untuk 13 tabel
├── Database/Migrations, Seeds/  # skema + data contoh (poster ilustrasi digenerate PosterArt)
└── Views/                       # layouts, partials, public, customer, manage, officer, gateway, pdf, emails
database/tixly_schema.sql      # DDL hasil migrasi (referensi ERD)
```

## Keamanan yang diterapkan

- Password menggunakan `password_hash`. Login dibatasi (throttling) per IP.
- CSRF aktif global (kecuali webhook, yang memakai signature). Input divalidasi di server. Query Builder/parameter binding mencegah SQL injection. Output di-escape (`esc()`) untuk mencegah XSS. Secure headers aktif.
- RBAC lewat filter `role:` dan otorisasi kepemilikan data: organizer hanya bisa mengakses acaranya sendiri, officer hanya acara yang ditugaskan.
- Upload poster: validasi MIME/ekstensi/ukuran, nama file diacak, dan eksekusi skrip di folder upload dimatikan.
- Stok dikelola dengan database transaction + `SELECT … FOR UPDATE`. Check-in memakai update atomik bersyarat. QR berisi token acak 160-bit.
- Audit log aktivitas (`activity_logs`) dan log callback (`payment_logs`).

## Screenshot

Semua tangkapan layar aplikasi ada di folder [`screenshots/`](screenshots). Beberapa di antaranya adalah halaman beranda, alur pembayaran lewat simulator, e-ticket, scan QR, dashboard admin, dan hasil `php spark tixly:selftest`.
