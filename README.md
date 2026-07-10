# Otomate

MVP bengkel berbasis Laravel untuk alur admin, mekanik, owner, dan customer.

## Stack

- Laravel
- Filament admin panel
- MySQL / SQLite untuk development
- Vite + Tailwind

## Setup Singkat

```bash
cp .env.example .env
composer install
npm install
php artisan key:generate
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

## URL Akses

- Root publik: `http://127.0.0.1:8000/`
- Admin / Owner panel: `http://127.0.0.1:8000/admin/login`
- Mekanik / Customer login: `http://127.0.0.1:8000/login`

Catatan:

- `/` langsung redirect ke `/login`
- user yang sudah login dari `/login` akan diarahkan ke dashboard sesuai role
- `mekanik` dan `customer` tidak login lewat `/admin/login`
- kalau database lokal belum sinkron, jalankan ulang `php artisan migrate:fresh --seed`

## Seed Credentials

Semua akun seed memakai password yang sama:

```txt
password
```

Daftar akun:

| Role | Email | Login URL |
| --- | --- | --- |
| Owner | `owner@example.test` | `/admin/login` |
| Admin | `admin@example.test` | `/admin/login` |
| Mekanik | `mekanik@example.test` | `/login` |
| Customer | `customer@example.test` | `/login` |

## Data Demo Seeder

Setelah `php artisan migrate:fresh --seed`, data demo ini juga tersedia:

- Customer: `Customer Demo`
- Telepon: `08123456789`
- Kendaraan: `Honda Beat`
- Plat nomor: `B 1234 CD`

## Seeder Operasional Realistis

Untuk dataset bisnis yang lebih berat dan saling terkait, jalankan seeder opsional ini setelah seed default:

```bash
php artisan db:seed --class=Database\\Seeders\\RealisticOperationalSeeder
```

Karakteristik dataset:

- horizon data `24 bulan`
- default sekitar `700` service beserta booking, payment, transaction, reminder, dan problem case
- mencakup data `done`, `on progress`, `ready for pickup`, `cancelled`, `rejected`, `failed`, `expired`, `void`, dan stok kritis

Kalau perlu volume lebih kecil untuk lokal/dev cepat, override config lewat env:

```bash
WORKSHOP_DEMO_OPERATIONAL_MONTHS=6
WORKSHOP_DEMO_SERVICE_TARGET=120
WORKSHOP_DEMO_CUSTOMER_TARGET=70
WORKSHOP_DEMO_LOGIN_CUSTOMER_TARGET=10
```

## Fitur Lanjutan Yang Sudah Aktif

- Reminder service berbasis rule dan histori service
- Booking service customer dengan validasi bentrok slot
- Konfirmasi, reject, cancel, dan konversi booking ke service
- Workflow booking customer ke mekanik dengan assignment admin dan status kerja detail
- Payment digital minimal dengan `qris_dinamis` dan `virtual_account`
- Review service oleh customer, plus list review untuk admin/owner

## Workflow Booking Customer -> Mekanik

Status booking dan pemilik update-nya:

| Status | Diperbarui oleh | Keterangan |
| --- | --- | --- |
| `requested` | Customer | Customer memilih kendaraan, tanggal, jam, dan keluhan; customer tidak memilih mekanik. |
| `confirmed` | Admin | Admin memvalidasi kapasitas slot sebelum konfirmasi. |
| `assigned` | Admin | Admin assign booking yang sudah `confirmed` ke mekanik aktif. |
| `checked_in` | Mekanik assigned | Customer datang dan unit diterima. |
| `inspection` | Mekanik assigned | Pemeriksaan awal dilakukan. |
| `in_progress` | Mekanik assigned | Pengerjaan service berjalan. |
| `ready_for_pickup` | Mekanik assigned | Unit sudah siap diambil customer. |
| `done` | Mekanik assigned | Booking/service benar-benar selesai. |
| `rejected` | Admin | Booking ditolak saat review. |
| `cancelled` | Customer | Booking dibatalkan sebelum lanjut. |

Aturan operasional ringkas:

- Customer tidak memilih mekanik saat booking; untuk scheduling customer memilih tanggal dan jam, sementara kendaraan dan keluhan tetap wajib diisi.
- Kapasitas slot dibaca dari env `WORKSHOP_BOOKING_SLOT_CAPACITY`.
- Customer dapat melihat status detail booking beserta catatan admin pada halaman detail booking.

## Operasional Reminder

- Command manual: `php artisan reminders:generate-service`
- Scheduler lokal: `php artisan schedule:work`
- Cron production minimal:

```bash
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

- Scheduler akan menjalankan `reminders:generate-service` setiap hari

## Catatan Payment Digital

- Metode manual lama tetap didukung: `cash`, `transfer`, `qris_statis`
- Metode digital baru: `qris_dinamis`, `virtual_account`
- Payment digital akan dibuat sebagai `pending`, menyimpan `provider` dan `reference`, lalu baru menjadi `paid` setelah sinkronisasi manual dari halaman invoice
- Sinkronisasi status invoice saat ini mendukung `paid`, `failed`, dan `expired`

## Verifikasi

```bash
php artisan test
npm run build
```
