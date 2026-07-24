# Paku-IT — Sistem Informasi Layanan IT Internal

[![CI](https://github.com/username/paku-it/actions/workflows/ci.yml/badge.svg)](https://github.com/username/paku-it/actions/workflows/ci.yml)
[![Laravel](https://img.shields.io/badge/Laravel-12.0-FF2D20?style=flat-square&logo=laravel&logoColor=white)](https://laravel.com)
[![Filament](https://img.shields.io/badge/Filament-3.2-FFAA00?style=flat-square&logo=laravel&logoColor=white)](https://filamentphp.com)
[![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?style=flat-square&logo=php&logoColor=white)](https://php.net)
[![PHPStan](https://img.shields.io/badge/PHPStan-Level%205-blue?style=flat-square)](https://phpstan.org)
[![License](https://img.shields.io/badge/License-MIT-green?style=flat-square)](LICENSE)

---

## Deskripsi

**Paku-IT** adalah sistem informasi layanan IT internal yang dibangun dengan **Laravel 12** + **Filament 3**. Dirancang untuk mengelola operasional IT secara terintegrasi:

- IT Helpdesk (tiket dukungan + SLA + rating kepuasan)
- Inventaris Perangkat IT
- Peminjaman Kendaraan Dinas Operasional (KDO)
- Knowledge Management (artikel/basis pengetahuan)
- Manajemen User dengan RBAC

---

## Fitur Utama

### IT Helpdesk
- Tiket otomatis dengan nomor unik `TKT-YYYYMMDD-XXXX`
- SLA tracking per prioritas (Critical/High/Medium/Low)
- Workflow: Open → In Progress → Waiting User → Resolved → Closed
- Rating kepuasan dari pelapor (bintang 1-5 + feedback)
- Auto-close tiket 3 hari setelah resolved tanpa rating
- Close tiket hanya oleh pelapor (via rating) — admin hanya bisa resolve
- Chat/respons dalam tiket + audit log perubahan
- Notifikasi async (queued) ke admin dan pelapor
- Laporan statistik: avg rating, distribusi, rating per handler

### Inventaris Perangkat
- CRUD perangkat (Laptop, Desktop, All-in-One, Workstation, Printer)
- Atribut dinamis yang bisa dikustomisasi admin
- Import/Export Excel
- Tracking garansi, IP, hostname, spesifikasi hardware
- Penugasan perangkat ke user + unit organisasi

### Peminjaman KDO
- Booking dengan validasi ketersediaan real-time
- Blocking: user tidak bisa pinjam >1 KDO di hari yang sama
- Pengembalian hanya bisa dilakukan minimal di hari peminjaman (bukan sebelumnya)
- Kalender visual ketersediaan kendaraan
- Tracking odometer + BBM + kondisi pengembalian
- Format 24 jam untuk jam keberangkatan
- Nomor Surat Tugas dengan format otomatis `ST-xxx/WPJ.09/KPP.0908/YYYY`

### Knowledge Management
- Artikel dengan rich text editor + Spatie Media Library
- Kategori, auto-slug, view counter
- Status: Draft, Published, Archived
- Halaman publik artikel (tanpa login)

### Manajemen User & Keamanan
- Login dengan NIP (9 digit) — tanpa user enumeration
- Google SSO (OAuth 2.0)
- Two-Factor Authentication (2FA)
- Role-Based Access Control via FilamentShield
- Password revealable di form login
- Rate limiting (5 percobaan)

---

## Tech Stack

| Layer | Teknologi |
|-------|-----------|
| Backend | PHP 8.2+, Laravel 12, Filament 3.2 |
| Database | MySQL 8.0 |
| Frontend | Tailwind CSS, Alpine.js, Livewire 3, Vite 6 |
| Auth | Filament Breezy + Socialite (Google SSO) + Sanctum |
| RBAC | Spatie Permission + FilamentShield |
| Settings | Spatie Laravel Settings |
| Code Quality | PHPStan Level 5 (Larastan), Laravel Pint |
| Testing | Pest 3 |
| CI | GitHub Actions (pint + phpstan + test) |

---

## Arsitektur

### Struktur Modular Filament

```
app/Filament/Modules/
├── Helpdesk/
│   ├── Resources/TicketResource/
│   │   ├── Pages/
│   │   ├── Schemas/TicketForm.php
│   │   ├── Tables/TicketTable.php
│   │   ├── Tables/Concerns/{Columns,Filters,Actions}.php
│   │   ├── Infolists/TicketInfolist.php
│   │   └── Widgets/TicketChatWidget.php, TicketRatingWidget.php
│   └── Pages/TicketReport.php, ManageSlaSettings.php
├── Inventaris/
│   └── Resources/DeviceResource/, UnitResource/, DeviceAttributeResource/
├── KendaraanDinas/
│   ├── Resources/VehicleResource/, VehicleBookingResource/
│   └── Pages/VehicleCalendar.php
├── KnowledgeManagement/
│   └── Resources/ArticleResource/, CategoryResource/
├── ManajemenUser/
│   └── Resources/UserResource/, RoleResource/
└── Pengaturan/
    └── Pages/ManageModuleSettings.php, ManageNavigationSettings.php
```

### Pola Resource Tipis

Resource hanya berisi deklarasi — form/table/infolist didelegasikan ke class modular:

```php
class DeviceResource extends Resource implements HasShieldPermissions
{
    use HasModuleNavigationGate;

    public static function form(Form $form): Form
    {
        return DeviceForm::configure($form);
    }

    public static function table(Table $table): Table
    {
        return DeviceTable::configure($table);
    }
}
```

### Navigation Gating

Visibilitas menu dikontrol secara sentral via `ModuleNavigationRegistry`:
- `ModuleSettings` — toggle modul (enable_helpdesk, enable_inventory, dll)
- `NavigationSettings` — toggle per halaman (show_helpdesk_tickets, show_vehicle_calendar, dll)

Resource/Page/Widget cukup deklarasi `$moduleNavigationKey` — tidak perlu cek manual.

### Policy Pattern

```php
class DevicePolicy
{
    use HasSuperAdminBypass;      // super_admin bypass semua
    use ChecksPolicyPermissions;  // canPerform($user, 'permission')

    public function forceDelete(): bool { return $this->denyUnsupportedAbility(); }
}
```

---

## Instalasi

### Prasyarat
- PHP >= 8.2 (ext: mbstring, pdo_mysql, sqlite3)
- Composer 2.x
- Node.js >= 18 & NPM
- MySQL >= 8.0

### Setup

```bash
git clone https://github.com/username/paku-it.git
cd paku-it

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Edit `.env` sesuai database lokal, lalu:

```bash
php artisan migrate --seed
php artisan shield:generate --all --panel=admin
php artisan storage:link
npm run build
```

### Menjalankan

```bash
composer run dev
```

Akses: `http://localhost:8000/admin`

---

## Quality Assurance

### Menjalankan Verifikasi

```bash
# Code style
./vendor/bin/pint --test

# Static analysis
./vendor/bin/phpstan analyse --memory-limit=1G

# Tests
php artisan test
```

### CI Pipeline

Setiap push/PR ke `main`/`develop` otomatis menjalankan:
1. `pint --test` — code style
2. `phpstan analyse` — static analysis level 5
3. `php artisan test --parallel` — 226 tests

### Test Coverage

| Area | Tests |
|------|-------|
| Models (Ticket, Device, Vehicle, Article, VehicleBooking) | ✅ |
| Ticket Rating (canBeRated, unique constraint, auto-close) | ✅ |
| Auto-close command (3 hari, skip rated, custom days) | ✅ |
| Policy/Authorization (super_admin, admin, member) | ✅ |
| Auth (login page render, guest blocking, branding) | ✅ |
| Observers (cache clearing, status tracking, assignment) | ✅ |

---

## Performa

### Optimasi yang Diterapkan

- **Single-query widget stats** — Dashboard widget menggunakan 1 aggregated query (bukan 7-9 COUNT terpisah)
- **Queued notifications** — Notifikasi tiket/booking dikirim via queue, tidak memblokir response
- **O(1) calendar lookup** — Kalender KDO menggunakan hashmap per-tanggal, bukan nested loop
- **Eager loading** — Semua Resource memuat relasi yang dipakai di table/infolist
- **Database indexes** — 3 migration khusus menambahkan composite index pada kolom yang sering di-filter
- **Navigation badge caching** — Badge count di-cache 2 menit per user
- **Admin ID caching** — Daftar admin di-cache 10 menit untuk cache invalidation

### Scheduler

```bash
# Tambahkan ke crontab:
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

Job terjadwal:
- `tickets:auto-close` — daily 06:00, close tiket resolved >3 hari tanpa rating

---

## Konfigurasi Modul

Modul dapat di-toggle on/off dari UI admin (Pengaturan → Modul Layanan):

| Setting | Fungsi |
|---------|--------|
| `enable_helpdesk_tickets` | Aktifkan modul Helpdesk |
| `enable_vehicle_booking` | Aktifkan modul KDO |
| `enable_inventory` | Aktifkan modul Inventaris |
| `enable_blog` | Aktifkan modul Knowledge Management |
| `enable_user_management` | Aktifkan modul Manajemen User |

Halaman per-modul bisa disembunyikan secara granular di Pengaturan → Manajemen Halaman.

---

## API

Dokumentasi API otomatis tersedia di `/docs/api` (powered by Scramble).

Autentikasi menggunakan Laravel Sanctum (Bearer Token).

---

## Konvensi Pengembangan

Lihat [`AGENTS.md`](AGENTS.md) untuk panduan lengkap:
- Struktur modul dan naming convention
- Checklist menambah Resource/Page/Widget baru
- Policy pattern dan Shield workflow
- Prinsip desain UI

---

## Lisensi

[MIT License](LICENSE)

---

## Acknowledgments

Dibangun di atas [Kaido Kit](https://github.com/siubie/kaido-kit) — FilamentPHP Starter Kit.

---

*Terakhir diperbarui: Juni 2026*
