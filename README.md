# Sanggar Harmoni

Website event satu halaman yang bisa dipakai berulang untuk konser Natal, halalbihalal Lebaran, Paskah, 17 Agustus,
anniversary, dan acara lain. Penonton membukanya lewat HP sebelum dan selama acara sebagai **buku program digital**:
susunan acara, lagu beserta lirik dan maknanya, serta profil para pengisi acara. Kalau dibutuhkan, penonton juga bisa
**memilih kursi dan memesan tiket**, gratis atau berbayar. Semua isi dan tampilan diatur lewat halaman admin, tanpa
menyentuh kode. Tampilan dirancang untuk HP lebih dulu (mobile-first).

> **English summary.** Sanggar Harmoni is a reusable, mobile-first one-page event site with its own admin CMS, built with
> Laravel 12. One live event at a time with drafts, preview and publish, seven seasonal themes with SVG ornaments,
> custom themes and tab icons, event templates, revision history, a built-in QR code generator, email OTP password
> reset, and optional ticketing: editable seat maps with categories and prices, free or paid orders through
> Midtrans Snap, QR e-tickets, and camera check-in. No Node.js build step. 38 automated tests.

Dikembangkan untuk penyelenggara acara yang sedang berjalan. Repositori publik ini memakai nama, logo, dan data contoh
rekaan; identitas penyelenggara aslinya tidak disertakan.

| Natal | Lebaran | Anniversary | Paskah |
|---|---|---|---|
| ![Tema Natal](docs/tangkapan/hero-natal.png) | ![Tema Lebaran](docs/tangkapan/hero-lebaran.png) | ![Tema Anniversary](docs/tangkapan/hero-anniversary.png) | ![Tema Paskah](docs/tangkapan/hero-paskah.png) |

| Program | Lagu & makna | Pilih kursi | E-tiket |
|---|---|---|---|
| ![Program](docs/tangkapan/program.png) | ![Lagu dan makna](docs/tangkapan/lagu.png) | ![Pilih kursi](docs/tangkapan/tiket-pilih-kursi.png) | ![E-tiket](docs/tangkapan/tiket-etiket.png) |

| Editor admin | Tema & warna |
|---|---|
| ![Editor admin](docs/tangkapan/editor.png) | ![Tema dan warna](docs/tangkapan/editor-tema.png) |

| Tiket dan pesanan | Editor denah |
|---|---|
| ![Tiket dan pesanan](docs/tangkapan/tiket-admin.png) | ![Editor denah](docs/tangkapan/denah-editor.png) |

| Daftar event | Check-in |
|---|---|
| ![Daftar event](docs/tangkapan/admin-event.png) | ![Check-in](docs/tangkapan/tiket-checkin.png) |

## Fitur utama

- **Banyak event, satu yang tayang**: buat dari kosong, dari template, atau salin event lama. Draft, pratinjau,
  tayangkan, dan hentikan tayang (website kembali ke "Segera hadir").
- **Isi halaman lengkap**: hero video (MP4 atau YouTube) dan poster, tata tertib, program per sesi, tentang acara,
  lagu dan makna (lirik bisa dibuka-tutup), komposer, choir, konduktor, solois, anggota per suara, pengiring,
  kontak, media sosial, dan sponsor. Section bisa diurutkan (seret) dan disembunyikan.
- **7 tema bawaan** dengan ornamen SVG: Natal emas, Natal merah, Lebaran zamrud, Paskah terang, Anniversary Jepang,
  Merdeka, Imlek merah. Warna, font, ornamen, dan kekuatan ornamen bisa diubah lalu disimpan sebagai **Tema saya**.
- **Ikon tab** mengikuti ornamen tema (bintang, ketupat, salib, lentera, bendera, bunga mei), atau pilih bentuk, warna, dan gambar sendiri.
- **7 template event** siap pakai: Konser Natal Messiah, Konser Lagu Natal, Halalbihalal Lebaran, Konser Paskah,
  Konser Kemerdekaan, Anniversary, Perayaan Imlek.
- **Riwayat**: 30 simpanan terakhir per event, bisa dipulihkan.
- **Tiket dan pilih kursi** (bisa dinyalakan per event): denah grid yang bisa diedit, kategori dan harga, gratis atau
  berbayar lewat Midtrans, e-tiket ber-QR lewat email, daftar pesanan, unduh CSV, dan check-in dengan kamera.
- **QR code** alamat website, bisa diunduh sebagai SVG (untuk cetak) atau PNG.
- **Foto otomatis diperkecil** ke WebP saat diunggah.
- **Satu akun admin**, login dengan username. **Lupa password** lewat kode 6 angka ke email akun
  (berlaku 15 menit, kirim ulang tiap 1 menit).
- **Halaman error bertema** (404, 419, 429, 500, 503, dan cadangan 4xx/5xx).

## Alur event

```
Event baru ──▶ Edit ──Simpan──▶ Draft ──Pratinjau──▶ cek tampilan
 (kosong /                        │
  template /                      └──Tayangkan──▶ Tayang di website
  salin event)                                      │
                                                    └──Hentikan tayang──▶ "Segera hadir"
```

Isi yang tayang disimpan terpisah dari draft (`published_data`), jadi mengedit event yang sedang tayang tidak langsung
mengubah website sampai ditayangkan lagi.

## Tiket

| Bagian | Isi |
|---|---|
| Denah | Menu **Denah**. Atur jumlah baris dan kursi per baris, buat kategori (VIP, Reguler, Balkon, dll) dengan warna, lalu klik atau seret di grid untuk mengisi kursi. Lorong dibuat dengan kuas **Lorong**; klik huruf baris atau nomor kolom untuk mengisi satu baris atau kolom. Nomor kursi dihitung otomatis per baris. Satu denah bisa dipakai berulang untuk banyak event. |
| Pengaturan per event | Fitur tiket aktif, pemesanan dibuka/ditutup, **Gratis** atau **Berbayar**, harga per kategori, maksimal kursi per pesanan, teks tombol, catatan untuk pemesan. |
| Pemesanan | Tombol tiket muncul di hero halaman acara. Penonton memilih kursi di `/tiket`, mengisi nama, email, dan HP. Gratis langsung terkonfirmasi; berbayar menahan kursi 15 menit sambil menunggu pembayaran Midtrans Snap (QRIS, VA, e-wallet, kartu). |
| E-tiket | Satu QR per kursi, dikirim lewat email. Link e-tiket memakai token rahasia. |
| Pesanan | Pencarian dan filter status, rekap terjual per kategori, pendapatan, denah kursi terisi, kirim ulang e-tiket, batalkan (kursi dilepas), unduh CSV. |
| Check-in | Scan QR dengan kamera HP (Chrome Android) atau ketik kode tiket. Setiap tiket hanya bisa dipakai sekali. |

```
Pilih kursi ──▶ Isi data ──┬── Gratis ───────────────────────────────▶ Terkonfirmasi ──▶ e-tiket + email
                           └── Berbayar ──▶ Menunggu bayar (15 menit) ──┬─ lunas ──▶ Lunas ──▶ e-tiket + email
                                                                        └─ habis ──▶ Kedaluwarsa, kursi dilepas
```

- Satu kursi hanya bisa dipesan satu kali per event, dijaga oleh unique index `order_seats(concert_id, seat)`,
  jadi dua orang yang memesan bersamaan tidak bisa mendapat kursi yang sama.
- Denah disalin ke event saat dipilih, jadi mengubah denah tidak mengubah event yang sudah berjalan.
  Denah event dikunci setelah ada pesanan aktif.
- Pesanan kedaluwarsa dilepas otomatis setiap kali halaman tiket atau admin dibuka, tanpa cron.
- Status pembayaran dicek dua arah: notifikasi Midtrans (`POST /tiket/midtrans/notifikasi`, tanda tangan SHA512
  diverifikasi lalu dicocokkan ke API status) dan pengecekan ulang saat halaman e-tiket dibuka.
- Pembayaran yang masuk setelah kursinya telanjur dipesan orang lain ditandai **Perlu refund**.
- Mode berbayar tidak bisa dibuka sebelum kunci Midtrans diisi.

## Teknologi

- **Laravel 12**, PHP 8.2, MySQL / MariaDB
- Blade, CSS dan JavaScript tanpa build step (tanpa Node.js), Alpine.js dan SortableJS disimpan lokal
- Pembuat QR code sendiri (tanpa pustaka eksternal), GD untuk WebP dan PNG
- Midtrans Snap lewat HTTP client Laravel (tanpa SDK tambahan)
- PHPUnit: 38 pengujian otomatis

## Arsitektur singkat

- Satu baris tabel `concerts` per event: `data` (draft, JSON) dan `published_data` (versi tayang). Hanya satu
  event yang `is_live`.
- Semua input dibersihkan lewat `App\Support\ConcertDefaults::normalize()` sebelum disimpan, jadi struktur data
  selalu lengkap dan aman ditampilkan.
- Halaman penonton dirender dari Blade plus `public/assets/js/main.js`. Warna tema dipasang sebagai CSS variable.
- Template event berupa file JSON di `resources/templates`, bukan di database, jadi selalu tersedia.
- Tiket: `venues` (denah), kolom `concerts.tickets` (pengaturan + salinan denah), `orders` (pesanan) dan
  `order_seats` (satu baris per kursi, kode tiket untuk QR).

```
app/Support/ConcertDefaults.php          struktur data, template, tema, ornamen, font, pembersih input
app/Support/ConcertPage.php              render halaman penonton (tayang dan pratinjau)
app/Support/QrCode.php                   pembuat QR code (SVG dan PNG)
app/Support/Seating.php                  denah: normalisasi, label baris, penomoran kursi
app/Support/Ticketing.php                pesanan: tahan kursi, lunas, lepas, rekap, email e-tiket
app/Support/Midtrans.php                 Snap token, cek status, verifikasi notifikasi
app/Models                               Concert, ConcertRevision, Setting, User, Venue, Order, OrderSeat
app/Http/Controllers                     halaman penonton, tiket, dan admin (login, lupa password, akun,
                                         event, editor, denah, tiket, check-in)
app/Mail                                 email kode lupa password dan e-tiket
app/Console/Commands                     admin:akun dan event:template
resources/templates/*.json               7 template event
resources/views                          halaman penonton, tiket, admin, email, error
public/assets                            CSS, JS, video, poster
tests                                    pengujian otomatis
```

## Menjalankan di komputer sendiri

Kebutuhan: PHP 8.2+ (ekstensi `gd`, `zip`, dan `fileinfo`), Composer 2, MySQL/MariaDB. Tidak butuh Node.js.

> Di XAMPP, buka `C:\xampp\php\php.ini` lalu pastikan baris `extension=gd`, `extension=zip`, dan `extension=fileinfo`
> **tidak** diawali `;`. Mulai ulang Apache setelah mengubahnya.

```bash
git clone https://github.com/evantralala/sanggar-harmoni.git
cd sanggar-harmoni
composer install
cp .env.example .env
php artisan key:generate
```

Buat database kosong `sanggar_harmoni` (collation `utf8mb4_unicode_ci`), lalu sesuaikan `.env`:

```env
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
DB_DATABASE=sanggar_harmoni
DB_USERNAME=root
DB_PASSWORD=
MAIL_MAILER=log
ADMIN_USERNAME=admin
ADMIN_EMAIL=emailmu@example.com
ADMIN_PASSWORD=isi-sandi-minimal-8-karakter
```

```bash
php artisan migrate --seed
php artisan serve
```

Buka `http://127.0.0.1:8000` (menampilkan "Segera hadir") dan `http://127.0.0.1:8000/admin`. Seeder membuat akun admin
dari `.env` dan menambahkan ketujuh template ke daftar Event sebagai draft. Tayangkan salah satunya untuk melihat
halaman acara. Untuk mengulang dari bersih: `php artisan migrate:fresh --seed`.

Kode lupa password di lokal (`MAIL_MAILER=log`) muncul di baris terakhir `storage/logs/laravel.log`.

```bash
php artisan test
```

### Midtrans (untuk tiket berbayar)

1. Daftar di [dashboard.midtrans.com](https://dashboard.midtrans.com), ambil **Server Key** dan **Client Key** Sandbox
   di Settings → Access Keys.
2. Isi di `.env`:
   ```env
   MIDTRANS_SERVER_KEY=SB-Mid-server-xxxx
   MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxx
   MIDTRANS_PRODUCTION=false
   ```
3. Di dashboard Midtrans, Settings → Payment → Notification URL, isi `https://domain-anda/tiket/midtrans/notifikasi`.
4. Untuk Production, ganti kunci dan set `MIDTRANS_PRODUCTION=true`.

Di lokal, Midtrans tidak bisa mengirim notifikasi ke laptop, tetapi status tetap diperbarui saat halaman e-tiket dibuka.

## Perintah yang sering dipakai

| Perintah | Kegunaan |
|---|---|
| `php artisan migrate` | Menjalankan migration baru |
| `php artisan migrate:fresh --seed` | Membuat ulang semua tabel (**semua isi hilang**), lalu membuat akun admin dan template |
| `php artisan admin:akun` | Membuat atau mereset akun admin (username, email, password) lewat terminal |
| `php artisan event:template` | Memunculkan lagi template di daftar Event kalau terhapus. Aman dijalankan berulang |
| `php artisan optimize:clear` | Membersihkan cache config, route, dan view |
| `php artisan test` | Menjalankan pengujian otomatis |

## Deploy ke shared hosting

1. Upload project ke folder di luar `public_html` (tanpa `vendor`, `.env`, `storage`, `docs`).
2. Arahkan `public_html` ke folder `public` project, misalnya dengan symlink:
   `ln -s ~/nama-folder/public ~/public_html` (pindahkan dulu `public_html` bawaan).
3. Buat `.env` dengan `APP_ENV=production`, `APP_DEBUG=false`, data database, `MAIL_*` SMTP, dan `MIDTRANS_*`.
4. Jalankan:
   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan key:generate
   php artisan migrate --seed --force
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
5. `public/.htaccess` sudah memaksa HTTPS (kecuali localhost) dan mengatur cache gambar, video, CSS, dan JS.

Tidak butuh cron. Cadangan database lewat phpMyAdmin (**Export**) atau fitur backup hosting.

## Aturan penting

- Hanya satu event yang tayang. Event yang tayang tidak bisa dihapus sebelum dihentikan tayangnya.
- Event yang punya pesanan lunas atau terkonfirmasi tidak bisa dihapus.
- Semua isi lewat `ConcertDefaults::normalize()`; jangan simpan data event tanpa melewatinya.
- Lirik lagu hanya disertakan untuk karya yang sudah domain publik.
- Jangan jalankan `migrate:fresh` di server setelah ada isi asli atau pesanan tiket.

## Pembuat

Dibuat oleh **[evantralala](https://github.com/evantralala)** sebagai proyek magang, dengan bantuan asisten AI
Claude (Anthropic) untuk penulisan kode dan pengujian.
