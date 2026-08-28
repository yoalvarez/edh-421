# Dokumentasi Sistem IT Service Desk — Paku-IT (Employee Digital Hub)

> **Nama Sistem:** Employee Digital Hub (EDH)  
> **Versi Stack:** Laravel 12 · Filament 3.2 · PHP 8.2+ · MySQL 8.0  
> **Sasaran Pengguna:** Pegawai internal KPP Pratama (±120 pengguna)  
> **Akses:** Jaringan intranet kantor (LAN / localhost)

---

## Daftar Isi

1. [Gambaran Umum Sistem](#1-gambaran-umum-sistem)
2. [Arsitektur & Tech Stack](#2-arsitektur--tech-stack)
3. [Modul IT Helpdesk — Layanan Tiket](#3-modul-it-helpdesk--layanan-tiket)
   - 3.1 [Alur Hidup Tiket](#31-alur-hidup-tiket)
   - 3.2 [Kategori & Prioritas Tiket](#32-kategori--prioritas-tiket)
   - 3.3 [SLA (Service Level Agreement)](#33-sla-service-level-agreement)
   - 3.4 [Sistem Chat & Audit Log](#34-sistem-chat--audit-log)
   - 3.5 [Rating Kepuasan (CSAT)](#35-rating-kepuasan-csat)
   - 3.6 [Laporan Tiket](#36-laporan-tiket)
4. [Modul Knowledge Management](#4-modul-knowledge-management)
   - 4.1 [Manajemen Artikel](#41-manajemen-artikel)
   - 4.2 [Knowledge Base Widget (Dashboard User)](#42-knowledge-base-widget-dashboard-user)
5. [Executive Dashboard](#5-executive-dashboard)
   - 5.1 [KPI Utama](#51-kpi-utama)
   - 5.2 [Intelligent Insights Widget](#52-intelligent-insights-widget)
   - 5.3 [Grafik & Visualisasi](#53-grafik--visualisasi)
   - 5.4 [Agent Leaderboard](#54-agent-leaderboard)
   - 5.5 [Kontrol Akses Executive Dashboard](#55-kontrol-akses-executive-dashboard)
6. [Manajemen Pengguna & RBAC](#6-manajemen-pengguna--rbac)
7. [Struktur Database](#7-struktur-database)
8. [Performa & Optimasi](#8-performa--optimasi)
9. [Ringkasan Fitur per Modul](#9-ringkasan-fitur-per-modul)

---

## 1. Gambaran Umum Sistem

Sistem ini adalah platform IT Service Desk internal berbasis web yang menggantikan proses manual (WhatsApp / tatap muka / kertas) dalam pengelolaan layanan IT. Sistem dibangun menggunakan **Laravel 12** + **Filament 3** dengan pendekatan modular.

### Masalah yang Dipecahkan

| Masalah Sebelumnya | Solusi yang Ditawarkan |
|--------------------|------------------------|
| Laporan kerusakan tidak terstruktur (WA/lisan) | Sistem tiket berbasis nomor unik yang terlacak |
| Data aset IT tersebar di spreadsheet terpisah | Inventaris terpusat terintegrasi dengan tiket |
| Tidak ada rekam jejak penanganan | Audit log otomatis setiap perubahan status |
| Akuntabilitas rendah, tidak ada SLA | SLA tracking per prioritas dengan alert breach |
| Pegawai tidak bisa pantau progres | Portal self-service dengan status tiket real-time |

### Modul Utama

| Modul | Deskripsi |
|-------|-----------|
| **IT Helpdesk** | Sistem tiket lengkap dengan SLA, chat, audit log, dan CSAT |
| **Inventaris Perangkat** | Manajemen aset IT dengan atribut dinamis |
| **Knowledge Management** | Basis pengetahuan artikel IT untuk pegawai |
| **Executive Dashboard** | Analitik manajemen: KPI, grafik tren, leaderboard |
| **Peminjaman KDO** | Booking kendaraan dinas operasional |
| **Manajemen User** | RBAC, Google SSO, 2FA |

---

## 2. Arsitektur & Tech Stack

### Stack Teknologi

| Layer | Teknologi |
|-------|-----------|
| Backend | PHP 8.2+, Laravel 12 |
| Admin Panel | Filament 3.2 (TALL Stack) |
| Frontend | Tailwind CSS, Alpine.js, Livewire 3 |
| Database | MySQL 8.0 |
| Build Tool | Vite 6 |
| Autentikasi | Filament Breezy + Socialite (Google OAuth) + Sanctum |
| Otorisasi | Spatie Permission + FilamentShield |
| Queue | Laravel Queue (database driver) |
| Pengaturan | Spatie Laravel Settings |
| Ekspor | CSV/PDF via stream response |
| Kualitas Kode | PHPStan Level 5 (Larastan), Laravel Pint |
| Testing | Pest 3 (226 test cases) |
| CI/CD | GitHub Actions |

### Pola Arsitektur: Resource Tipis (Thin Resource)

Setiap Filament Resource hanya berisi deklarasi — logika form, table, dan infolist didelegasikan ke class modular tersendiri:

```
app/Filament/Modules/
├── Helpdesk/
│   ├── Resources/TicketResource/
│   │   ├── Schemas/TicketForm.php         <- definisi form input
│   │   ├── Tables/TicketTable.php         <- definisi kolom & filter tabel
│   │   ├── Infolists/TicketInfolist.php   <- tampilan detail tiket
│   │   └── Widgets/TicketChatWidget.php   <- live chat per tiket
│   └── Pages/
│       ├── TicketReport.php               <- halaman laporan
│       └── ManageSlaSettings.php          <- konfigurasi SLA
├── KnowledgeManagement/
│   └── Resources/ArticleResource/
│       └── CategoryResource/
├── ManajemenUser/
│   └── Resources/UserResource/, RoleResource/
└── Pengaturan/
    └── Pages/ManageModuleSettings.php
```

### Navigation Gating

Visibilitas seluruh menu dikontrol secara sentral melalui `ModuleNavigationRegistry`. Admin dapat menyalakan/mematikan modul dari halaman **Pengaturan -> Modul Layanan** tanpa menyentuh kode:

| Toggle Setting | Modul yang Dikontrol |
|---------------|----------------------|
| `enable_helpdesk_tickets` | Modul IT Helpdesk |
| `enable_blog` | Modul Knowledge Management |
| `enable_inventory` | Modul Inventaris Perangkat |
| `enable_vehicle_booking` | Modul KDO |
| `enable_user_management` | Modul Manajemen User |

---

## 3. Modul IT Helpdesk — Layanan Tiket

### 3.1 Alur Hidup Tiket

Setiap tiket mengikuti workflow status yang ketat:

```
OPEN (Baru masuk)
  -> IN PROGRESS (Admin menugaskan ke teknisi)
     -> WAITING FOR USER (Menunggu respons user, SLA pause)
     -> PENDING VENDOR (Menunggu sparepart, SLA pause)
  -> RESOLVED (Teknisi mengisi resolution notes)
     -> CLOSED (User memberi rating / auto-close 3 hari)
```

**Aturan penting:**
- Nomor tiket otomatis dengan format: `TKT-YYYYMMDD-XXXX` (contoh: `TKT-20260727-0001`)
- Nomor tiket dibuat dalam transaksi database dengan `lockForUpdate()` untuk mencegah duplikasi (race condition safe)
- Tiket hanya bisa ditutup oleh **pelapor** (via pemberian rating) — admin hanya bisa me-resolve
- Auto-close: tiket yang sudah Resolved selama >3 hari tanpa rating akan ditutup otomatis oleh scheduler harian (06:00)
- Tiket dapat di-**reopen** — rating lama dihapus otomatis agar user bisa menilai ulang
- Status **Waiting for User** dan **Pending Vendor** mempause perhitungan SLA

### 3.2 Kategori & Prioritas Tiket

**Kategori Layanan (5 kategori):**

| Kode | Label | Warna |
|------|-------|-------|
| `hardware` | Hardware | Merah (danger) |
| `software` | Software & Sistem | Biru (info) |
| `network` | Jaringan & Infrastruktur | Kuning (warning) |
| `account_access` | Akun & Hak Akses | Primer |
| `general_support` | Bantuan Umum (Lainnya) | Abu (gray) |

**Level Prioritas (4 level):**

| Prioritas | Label | Batas Waktu |
|-----------|-------|-------------|
| `critical` | Kritis | Dikonfigurasi admin (mis. 4 jam) |
| `high` | Tinggi | Dikonfigurasi admin (mis. 8 jam) |
| `medium` | Sedang | Dikonfigurasi admin (mis. 24 jam) |
| `low` | Rendah | Dikonfigurasi admin (mis. 72 jam) |

> SLA per prioritas dikonfigurasi via halaman **Pengaturan -> SLA Helpdesk** tanpa perlu menyentuh kode.

### 3.3 SLA (Service Level Agreement)

SLA diimplementasikan melalui tabel terpisah `ticket_sla` yang berelasi 1:1 dengan setiap tiket.

**Mekanisme SLA:**

1. Saat tiket dibuat, record `ticket_sla` otomatis dibuat dengan `sla_due_at` = waktu sekarang + jam SLA sesuai prioritas
2. Kolom `sla_paused_at` mencatat kapan SLA berhenti dihitung (saat status Waiting/Pending)
3. Kolom `sla_breach_sent_at` mencatat kapan notifikasi breach pertama kali dikirim
4. `isSlaOverdue()` — metode helper pada model Ticket untuk mengecek apakah tiket sudah melewati SLA

**Tampilan SLA:**
- Badge merah pada tabel tiket jika sudah melewati SLA
- Ditampilkan pada detail tiket beserta countdown waktu tersisa
- Executive Dashboard menampilkan SLA Compliance Rate keseluruhan dalam persentase

### 3.4 Sistem Chat & Audit Log

**Chat Tiket (`ticket_responses`):**

Setiap tiket memiliki fitur percakapan dua arah antara pelapor dan teknisi:

| Tipe Pesan | Terlihat Oleh |
|------------|---------------|
| Pesan biasa | Pelapor + Admin |
| **Internal Note** (`is_internal_note = true`) | Admin/teknisi saja |

**Fitur chat:**
- Lampiran foto/file pada tiket (disimpan sebagai base64 di kolom `file_data`)
- Livewire component untuk update real-time (polling-based)

**Audit Log (`ticket_audit_logs`):**

Setiap perubahan pada tiket — status, prioritas, penugasan, resolusi — tercatat otomatis oleh `TicketObserver`:

```
Kolom: ticket_id | user_id | action | field_name | old_values (JSON) | new_values (JSON)
```

Audit log dapat dilihat via tab **Riwayat Perubahan** pada halaman detail tiket (RelationManager).

### 3.5 Rating Kepuasan (CSAT)

Sistem rating dirancang untuk mengukur kepuasan pengguna setelah tiket diselesaikan:

- **Skala:** Bintang 1–5 + komentar teks bebas (feedback)
- **Kapan muncul:** Hanya pada tiket berstatus **Resolved** yang belum pernah dinilai
- **Siapa yang bisa menilai:** Hanya pelapor (user) — bukan admin
- **Efek pemberian rating:** Tiket otomatis berpindah ke status **Closed**
- **Relasi:** 1 tiket = 1 rating (unique constraint di database)
- **Reopen:** Jika tiket di-reopen, rating lama dihapus sehingga user bisa menilai ulang

Rating digunakan sebagai input utama untuk:
- Rata-rata CSAT per agent (Agent Leaderboard)
- Tren kepuasan bulanan (grafik CSAT Trend di Executive Dashboard)
- KPI global rata-rata kepuasan (Executive KPI Widget)

### 3.6 Laporan Tiket

Halaman **Laporan Tiket** (`TicketReport`) tersedia khusus untuk super admin dengan filter periode:

| Filter Periode | Rentang |
|----------------|---------|
| Mingguan | 7 hari terakhir |
| Bulanan | Bulan berjalan |
| Triwulanan | 3 bulan |
| Tahunan | Tahun berjalan |
| Kustom | Pilih tanggal bebas |

**Data yang ditampilkan:**

- **Statistik umum:** Total tiket, tiket open/resolved/closed, rata-rata waktu penyelesaian
- **Distribusi kategori:** Breakdown tiket per kategori layanan
- **Distribusi prioritas:** Breakdown tiket per level prioritas
- **Top Reporters:** Pegawai dengan tiket terbanyak
- **Top Handlers:** Teknisi dengan tiket terselesaikan terbanyak
- **Agent Workload:** Beban kerja tiap agen aktif saat ini
- **Rating Statistics:** Distribusi rating (bintang 1–5), rata-rata skor

**Ekspor:**
- Format **CSV** (UTF-8 BOM compatible dengan Excel)
- Kolom: No. Tiket, Tanggal, Pelapor, Kategori, Prioritas, Status, Batas SLA, Status SLA, Teknisi, Waktu Penyelesaian
- Menggunakan **streaming response** untuk efisiensi memori (tidak memuat semua data ke RAM sekaligus)

---

## 4. Modul Knowledge Management

### 4.1 Manajemen Artikel

Modul Knowledge Management menyediakan basis pengetahuan IT yang dapat dikelola admin dan dibaca oleh seluruh pegawai.

**Atribut Model `Article`:**

| Field | Keterangan |
|-------|------------|
| `title` | Judul artikel |
| `slug` | URL-friendly, dibuat otomatis dari judul |
| `content` | Konten artikel (rich text / HTML) |
| `status` | `draft` / `published` / `archived` |
| `published_at` | Waktu publikasi (mendukung jadwal terbit) |
| `views` | Counter pembaca, bertambah setiap kali artikel dibuka |
| `category_id` | Kategori artikel (FK ke tabel `categories`) |
| `user_id` | Penulis / admin yang membuat artikel |

**Fitur artikel:**
- **Auto-slug:** Slug URL dibuat otomatis dari judul saat pertama kali disimpan
- **Status workflow:** Draft → Published → Archived
- **Featured image** dengan tiga ukuran konversi otomatis (thumb 150×150, preview 300×300, featured 800×600) menggunakan Spatie Media Library — proses konversi berjalan di background queue
- **Helpful Votes:** Relasi many-to-many `article_user_helpful` — user dapat menandai artikel sebagai "membantu"
- **Halaman publik:** Artikel yang sudah published dapat diakses tanpa login melalui halaman publik
- **View counter:** Setiap buka artikel menambah `views` via `incrementViews()`

**Scope query yang tersedia:**
- `Article::published()` — hanya artikel published dan sudah melewati tanggal terbit
- `Article::draft()` — artikel masih draft
- `Article::archived()` — artikel yang diarsipkan

### 4.2 Knowledge Base Widget (Dashboard User)

Widget `UserKnowledgeBaseWidget` tampil di dashboard pengguna (bukan admin) dan menampilkan **3 artikel terbaru** yang sudah published:

- Hanya muncul jika modul knowledge base aktif (`enable_blog = true` di ModuleSettings)
- Tidak muncul di dashboard admin/super admin
- Artikel dapat dibuka langsung dari dashboard via **slide-over panel** tanpa berpindah halaman
- Menampilkan jumlah "helpful votes" tiap artikel

---

## 5. Executive Dashboard

Executive Dashboard adalah halaman analitik khusus untuk **manajemen (IT Admin & Super Admin)** yang merangkum seluruh performa layanan IT dalam satu tampilan terpadu.

**Akses:** `/admin/executive-dashboard` — hanya user yang `isItAdmin()` dapat mengaksesnya.

Dashboard ini terdiri dari **8 widget** yang disusun dalam layout 2 kolom:

```
┌─────────────────────────────────────────────────────┐
│         ExecutiveInsightsWidget (lebar penuh)        │  <- Insight + rekomendasi otomatis
├───────────────────────────┬─────────────────────────┤
│      ExecutiveKpiWidget   │                         │  <- 4 KPI cards
├───────────────────────────┴─────────────────────────┤
│       TicketTrendChartWidget (lebar penuh)           │  <- Grafik tren tiket masuk
├───────────────────────────┬─────────────────────────┤
│  TicketsByCategoryChart   │  AvgResolutionChart      │  <- Distribusi + waktu penyelesaian
├───────────────────────────┴─────────────────────────┤
│          SlaComplianceChartWidget                    │  <- SLA met vs breached
├───────────────────────────┬─────────────────────────┤
│     CsatTrendChart        │                         │  <- Tren kepuasan bulanan
├───────────────────────────┴─────────────────────────┤
│          AgentLeaderboardWidget (lebar penuh)        │  <- Peringkat kinerja tim IT
└─────────────────────────────────────────────────────┘
```

### 5.1 KPI Utama

`ExecutiveKpiWidget` menampilkan **4 metric kunci** dengan indikator warna otomatis:

| KPI | Logika Pengambilan Data | Indikator Warna |
|-----|------------------------|-----------------|
| **Current Backlog** | COUNT tiket berstatus Open + In Progress | Merah jika >50, biru jika <=50 |
| **Tiket Terselesaikan** | COUNT tiket berstatus Resolved + Closed | Selalu hijau (achievement) |
| **SLA Compliance Rate** | `(total_with_sla - breached) / total_with_sla * 100%` | Hijau >=90%, merah <90% |
| **Rata-rata CSAT** | `AVG(ticket_ratings.score)` skala 1–5 | Hijau >=4.0, kuning <4.0 |

Setiap KPI card juga menampilkan mini sparkline chart sebagai visualisasi tren.

### 5.2 Intelligent Insights Widget

`ExecutiveInsightsWidget` menganalisis data tiket bulan berjalan dan menghasilkan **insight + rekomendasi tindakan** secara otomatis berdasarkan kategori yang mendominasi:

| Kategori Dominan | Insight Otomatis | Rekomendasi |
|-----------------|-----------------|-------------|
| `hardware` | "Bulan ini keluhan Hardware mendominasi dengan X tiket" | Evaluasi vendor maintenance, jadwalkan peremajaan aset |
| `software` | "Permintaan Software & Sistem mendominasi" | Buat Self-Service Portal atau training ulang staf |
| `network` | "Isu Jaringan mendominasi" | Evaluasi SLA ISP atau upgrade bandwidth |
| `account_access` | "Permintaan Akun & Hak Akses mendominasi" | Implementasi SSO atau otomatisasi reset password |
| Lainnya | Insight generik | Pertahankan kualitas, perkuat Knowledge Base |

Insight juga menyertakan **sub-kategori** paling dominan dalam kategori tersebut jika data tersedia.

Widget ini ditampilkan **full width** di bagian paling atas dashboard sebagai headline eksekutif.

### 5.3 Grafik & Visualisasi

**Tren Tiket Masuk (`TicketTrendChartWidget`)**
- Tipe: Bar chart, lebar penuh
- Filter waktu: 7 hari / 30 hari / 6 bulan / 12 bulan
- Data: jumlah tiket per hari (mode harian) atau per bulan (mode bulanan)

**Distribusi per Kategori (`TicketsByCategoryChartWidget`)**
- Tipe: Pie/Doughnut chart
- Data: proporsi tiket berdasarkan 5 kategori layanan pada periode berjalan

**Rata-rata Waktu Penyelesaian (`AverageResolutionTimeChartWidget`)**
- Tipe: Horizontal bar chart
- Data: rata-rata jam penyelesaian per level prioritas (Critical / High / Medium / Low)
- Query: `AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at))` digroup per `priority`

**Kepatuhan SLA (`SlaComplianceChartWidget`)**
- Tipe: Stacked bar chart
- Data: 6 bulan terakhir, setiap bulan dibagi menjadi "SLA Terpenuhi" (hijau) dan "SLA Terlambat" (merah)
- Logika: Tiket dianggap breach jika `resolved_at > sla_due_at` atau `sla_breach_sent_at` terisi

**Tren Kepuasan Pengguna CSAT (`CsatTrendChartWidget`)**
- Tipe: Line chart dengan fill area
- Data: rata-rata skor rating (1–5) per bulan, 6 bulan terakhir
- Sumbu Y: 0–5 dengan step 1 bintang

### 5.4 Agent Leaderboard

`AgentLeaderboardWidget` menampilkan tabel peringkat kinerja seluruh anggota tim IT:

| Kolom | Sumber Data |
|-------|-------------|
| Nama Agent | `users.name` |
| Email | `users.email` |
| **Tiket Terselesaikan** | COUNT tiket assigned ke user dengan status Resolved/Closed |
| **Rata-rata CSAT** | `AVG(ticket_ratings.score)` untuk tiket yang ditangani agent tersebut |

Tabel diurutkan berdasarkan jumlah tiket terselesaikan (descending). Data ditampilkan tanpa paginasi (semua agent tampil sekaligus).

### 5.5 Kontrol Akses Executive Dashboard

- Halaman hanya dapat diakses oleh user dengan role admin / super_admin (`isItAdmin()`)
- Seluruh widget executive hanya tampil di halaman Executive Dashboard — tidak bocor ke halaman lain
- Widget menggunakan `request()->routeIs('filament.admin.pages.executive-dashboard')` sebagai guard

---

## 6. Manajemen Pengguna & RBAC

### Role yang Tersedia

| Role | Hak Akses |
|------|-----------|
| **super_admin** | Akses penuh ke seluruh sistem; dapat mengakses laporan tiket dan konfigurasi SLA |
| **admin** | Akses penuh operasional; dapat menerima, proses, resolve tiket; akses Executive Dashboard |
| **member** | Membuat tiket, memantau tiket sendiri, membaca knowledge base |

### Metode Autentikasi

| Metode | Keterangan |
|--------|------------|
| NIP + Password | Login utama menggunakan 9-digit NIP, tanpa user enumeration |
| Google SSO | OAuth 2.0 via Google Workspace |
| 2FA | Two-Factor Authentication (TOTP) opsional via Filament Breezy |
| Rate Limiting | Maksimal 5 percobaan login gagal |

### Fitur Keamanan Tambahan

- Password dapat ditampilkan/disembunyikan di form login (revealable)
- Hashing password menggunakan bcrypt
- CSRF protection bawaan Laravel
- API Token via Laravel Sanctum untuk integrasi eksternal

---

## 7. Struktur Database

### Tabel Inti

```
users
  id | name | nip (unique, 9 digit) | email | password | avatar_url | timestamps

tickets
  id | ticket_number (unique: TKT-YYYYMMDD-XXXX)
  user_id (FK -> users) | device_id (FK -> devices, nullable)
  assigned_to (FK -> users, nullable)
  category | priority | subject | description
  status | resolution_notes | resolved_at | closed_at
  is_external_device | timestamps

ticket_sla
  id | ticket_id (FK, unique) | sla_due_at
  first_responded_at | sla_paused_at
  sla_warning_sent_at | sla_breach_sent_at | timestamps

ticket_responses
  id | ticket_id (FK) | user_id (FK)
  message | is_internal_note | timestamps

ticket_attachments
  id | ticket_id (FK) | file_name | file_type
  file_size | file_data (longText/base64) | timestamps

ticket_audit_logs
  id | ticket_id (FK) | user_id (FK)
  action | field_name | old_values (JSON) | new_values (JSON) | timestamps

ticket_ratings
  id | ticket_id (FK, unique) | user_id (FK)
  score (1–5) | feedback | timestamps

articles
  id | user_id (FK) | category_id (FK)
  title | slug (unique) | content | status
  published_at | views | timestamps

categories
  id | name | slug | timestamps

article_user_helpful  [pivot table helpful votes]
  article_id | user_id | timestamps

devices
  id | user_id (FK, nullable) | type | hostname | ip_address
  mac_address | os | processor | ram | storage_capacity
  brand | model | serial_number (unique) | purchase_date | warranty_expiry
  condition | status | notes | location | asset_tag (unique) | timestamps

device_attributes
  id | name | slug (unique) | type | options (JSON)
  is_required | is_active | sort_order | timestamps

device_attribute_values
  id | device_id (FK) | device_attribute_id (FK) | value | timestamps
```

### Relasi Antar Tabel

```
users        --(1:N)--> tickets               [satu user bisa buat banyak tiket]
users        --(1:N)--> tickets.assigned_to   [satu agent bisa handle banyak tiket]
users        --(1:1)--> devices               [satu perangkat per pegawai]
tickets      --(1:1)--> ticket_sla            [satu SLA per tiket]
tickets      --(1:1)--> ticket_ratings        [satu rating per tiket]
tickets      --(1:N)--> ticket_responses      [banyak pesan chat per tiket]
tickets      --(1:N)--> ticket_attachments    [banyak lampiran per tiket]
tickets      --(1:N)--> ticket_audit_logs     [banyak log perubahan per tiket]
devices      --(1:N)--> tickets               [riwayat tiket per perangkat]
articles     --(N:N)--> users                 [via article_user_helpful]
devices      --(1:N)--> device_attribute_values
device_attributes --(1:N)--> device_attribute_values
```

---

## 8. Performa & Optimasi

| Teknik | Implementasi |
|--------|--------------|
| **Single aggregated query** | `TicketStatsWidget` menggunakan 1 query `SUM(condition)` menggantikan 8-9 COUNT terpisah |
| **Queued notifications** | Notifikasi tiket dikirim via Laravel Queue — tidak memblokir HTTP response |
| **Navigation badge caching** | Badge count di-cache 2 menit per user (`ticket_badge_{userId}`) |
| **Admin ID caching** | Daftar admin di-cache 10 menit untuk keperluan cache invalidation |
| **Eager loading** | Semua Resource memuat relasi yang dipakai: `with(['user', 'assignedTo', 'device', 'rating'])` |
| **Database indexes** | 3 migration khusus menambahkan composite index pada kolom filter yang sering dipakai |
| **Widget polling** | `TicketStatsWidget` melakukan auto-refresh setiap 60 detik |
| **Lazy loading widget** | `$isLazy = true` pada widget berat — render setelah halaman utama selesai dimuat |
| **Streaming export** | Ekspor CSV menggunakan `response()->stream()` untuk efisiensi memori |

### Scheduler

Job terjadwal yang berjalan otomatis (perlu cron entry `* * * * * php artisan schedule:run`):

| Job | Jadwal | Fungsi |
|-----|--------|--------|
| `tickets:auto-close` | Setiap hari 06:00 | Close tiket Resolved >3 hari tanpa rating |

---

## 9. Ringkasan Fitur per Modul

### IT Helpdesk (Layanan Tiket)

- [x] Nomor tiket otomatis race-condition safe (`TKT-YYYYMMDD-XXXX`)
- [x] 5 kategori layanan, 4 level prioritas
- [x] Workflow 6 status: Open, In Progress, Waiting User, Pending Vendor, Resolved, Closed
- [x] SLA tracking dengan pause/resume, warning & breach notification
- [x] Chat dua arah (pelapor <-> teknisi) dengan internal note
- [x] Lampiran foto/file pada tiket
- [x] Audit log otomatis setiap perubahan via TicketObserver
- [x] Rating kepuasan CSAT bintang 1–5 + komentar
- [x] Auto-close tiket 3 hari setelah resolved tanpa rating
- [x] Reopen tiket dengan reset SLA dan rating
- [x] Laporan tiket dengan filter periode + ekspor CSV
- [x] Navigation badge real-time (tiket open/in progress)
- [x] Konfigurasi SLA per prioritas via UI admin (tanpa kode)

### Knowledge Management

- [x] Artikel dengan rich text, kategorisasi, auto-slug
- [x] 3 status: Draft, Published, Archived
- [x] Featured image dengan 3 ukuran konversi (background queue)
- [x] Helpful votes (user dapat menandai artikel berguna)
- [x] View counter per artikel
- [x] Jadwal terbit (`published_at`)
- [x] Halaman publik tanpa login
- [x] Widget "Artikel Terbaru" di dashboard user (slide-over)

### Executive Dashboard

- [x] 4 KPI cards: Current Backlog, Tiket Terselesaikan, SLA Compliance Rate, Rata-rata CSAT
- [x] Intelligent Insights Widget: insight otomatis + rekomendasi berdasarkan data bulan ini
- [x] Tren tiket masuk (7 hari / 30 hari / 6 bulan / 12 bulan)
- [x] Distribusi tiket per kategori (pie chart)
- [x] Rata-rata waktu penyelesaian per prioritas (horizontal bar chart)
- [x] Kepatuhan SLA 6 bulan (stacked bar: met vs breached)
- [x] Tren kepuasan CSAT 6 bulan (line chart)
- [x] Agent Leaderboard: peringkat kinerja tim IT berdasarkan tiket selesai + CSAT
- [x] Akses eksklusif hanya untuk IT Admin

---

*Dokumentasi ini dibuat berdasarkan analisis codebase aktual pada repositori EDH-421.*
*Terakhir diperbarui: Juli 2026*
