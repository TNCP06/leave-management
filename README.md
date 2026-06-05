# Leave Management System (ERP‑BPM)

Sistem **pengajuan & approval cuti** bergaya ERP/BPM, dibangun dengan **Laravel**.
Alur berjenjang: **Staff mengajukan → Supervisor menyetujui → HR finalisasi**, dengan
**jejak audit append‑only**, **state machine** untuk legalitas transisi, dan
pemotongan kuota yang **atomik & aman dari race condition**.

> Repo ini berisi **kode domain/aplikasi** (folder `app/`, `database/`, `routes/web.php`,
> `tests/`, Docker, CI, `composer.json`). File skeleton Laravel standar
> (`bootstrap/app.php`, `config/`, `public/index.php`, `artisan`) **digenerate** oleh
> `composer create-project` — lihat **Setup** di bawah.

---

## Daftar isi
- [Arsitektur singkat](#arsitektur-singkat)
- [Dua pilar korektnes](#dua-pilar-korektnes)
- [Tech stack](#tech-stack)
- [Setup lokal](#setup-lokal)
- [Setup dengan Docker](#setup-dengan-docker)
- [Akun demo](#akun-demo)
- [Testing](#testing)
- [CI](#ci)
- [Peta folder](#peta-folder)
- [Keputusan desain (untuk interview)](#keputusan-desain-untuk-interview)

---

## Arsitektur singkat

Alur request mengalir lewat lapisan dengan tanggung jawab tegas:

```
Route → Controller (tipis)        : HTTP ↔ domain saja
      → Form Request              : validasi FORMAT + authz kasar (Policy)
      → Service                   : logika bisnis (guard + orkestrasi)
      → State Machine (spatie)    : legalitas transisi status
      → Eloquent → MySQL
Service ⟶ Domain Event ⟶ queued Listener ⟶ Notification (setelah commit)
```

Pemisahan kunci yang membedakan ini dari "fat controller":

- **Controller tipis.** Controller hanya menerjemahkan HTTP ke pemanggilan service.
  Tidak ada aturan bisnis di sana.
- **Form Request** menjaga *bentuk* data (tanggal valid, field wajib, lampiran) dan
  otorisasi kasar lewat **Policy**. Aturan yang butuh state DB ada di service.
- **State machine** (`app/States/LeaveRequest`) hanya mendefinisikan transisi yang
  legal. Transisi ilegal (mis. `Draft → Approved`) **otomatis dilempar** — invalid
  state jadi mustahil.
- **Service** (`app/Services/Leave`) memegang *side‑effect*: tulis audit, potong kuota,
  kirim event. Boundary transaksi terlihat jelas di satu tempat.
- **Exception domain** (`app/Exceptions/Leave`) bisa *me‑render dirinya sendiri*
  (JSON untuk API, redirect‑back untuk web), sehingga controller **tidak perlu**
  `try/catch`.

State pengajuan:

```
Draft ─submit→ PendingSupervisor ─approve→ PendingHr ─approve→ Approved
                      │                         │
                      ├─reject→ Rejected        ├─reject→ Rejected
                      └─cancel→ Cancelled       └─cancel→ Cancelled
```

Kuota **hanya dipotong** pada transisi terakhir `PendingHr → Approved`.

---

## Dua pilar korektnes

Engine approval (`LeaveApprovalService`) menjamin dua hal yang krusial untuk ERP/BPM:

1. **Atomicity** — perubahan status, baris audit, dan pemotongan kuota
   **commit bersama atau rollback bersama** dalam satu `DB::transaction`. Tidak ada
   keadaan setengah jadi (mis. status berubah tapi kuota gagal terpotong).
2. **Concurrency** — baris request dikunci dengan `lockForUpdate` selama transaksi, dan
   baris kuota juga dikunci saat dipotong. Dua approval paralel pada pengajuan yang sama
   **tidak bisa** menyebabkan double‑deduct atau saldo minus.

`remaining_days` di tabel `leave_quotas` adalah **generated column**
(`allocated + carried_over − used`), jadi saldo selalu konsisten dan mustahil *drift*.

`total_days` di‑**snapshot** saat submit (dihitung `WorkingDayCalculator`, melewati
akhir pekan & hari libur). Kalau daftar libur berubah belakangan, jumlah hari pengajuan
yang sudah masuk tidak ikut berubah.

---

## Tech stack

- **PHP 8.3**, **Laravel 12** (kompatibel dijalankan di Laravel 13)
- **spatie/laravel-model-states** — state machine
- **MySQL 8** — generated column, CHECK constraint, row lock
- **Redis** — driver queue untuk notifikasi (opsional di lokal)
- **Blade + Tailwind** (auth via **Laravel Breeze**)
- **PHPUnit**, **Laravel Pint**, **Larastan** — test, gaya kode, analisis statis
- **Docker** + **GitHub Actions**

---

## Setup lokal

Karena repo ini berisi kode aplikasi (bukan skeleton lengkap), cara termudah adalah
menempelkannya di atas skeleton Laravel baru:

```bash
# 1. Buat skeleton Laravel kosong di folder lain
composer create-project laravel/laravel skeleton

# 2. Salin file aplikasi dari repo ini ke skeleton
#    (app, database, routes/web.php, tests, docker, .github, composer.json,
#     phpunit.xml, phpstan.neon, pint.json, Dockerfile, docker-compose.yml)
cp -R app database routes tests docker .github composer.json phpunit.xml \
      phpstan.neon pint.json Dockerfile docker-compose.yml .env.example skeleton/

cd skeleton

# 3. Install dependency (termasuk Breeze, Larastan, Pint)
composer install

# 4. Scaffold auth (membuat routes/auth.php, view login/register, dsb.)
php artisan breeze:install blade
npm install && npm run build

# 5. Konfigurasi environment
cp .env.example .env       # sesuaikan kredensial DB MySQL
php artisan key:generate

# 6. Migrasi + data demo
php artisan migrate --seed

# 7. Jalankan worker queue (untuk notifikasi) di terminal terpisah
php artisan queue:work

# 8. Jalankan aplikasi
php artisan serve   # http://localhost:8000
```

> `routes/web.php` memanggil `require __DIR__.'/auth.php'`, file itu **digenerate**
> oleh `breeze:install`. Itulah kenapa langkah 4 wajib sebelum menjalankan server.

---

## Setup dengan Docker

Stack: **nginx → PHP‑FPM (app) → MySQL**, plus **Redis** & **queue worker**.

```bash
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
# (sekali) scaffold auth + build asset:
docker compose exec app php artisan breeze:install blade
docker compose exec app npm install && docker compose exec app npm run build
```

Aplikasi: **http://localhost:8000** (MySQL ter‑ekspos di host port **3307**).

---

## Akun demo

Semua memakai password **`password`**.

| Peran      | Email                   | Fungsi                                   |
|------------|-------------------------|------------------------------------------|
| Staff      | `staff@example.com`     | Mengajukan cuti                          |
| Staff      | `staff2@example.com`    | Mengajukan cuti                          |
| Supervisor | `supervisor@example.com`| Menyetujui tahap 1 (atasan kedua staff)  |
| HR Admin   | `hr@example.com`        | Finalisasi tahap 2 + pemotongan kuota    |

Seeder juga mengisi 3 tipe cuti (tahunan/sakit/tanpa gaji), hari libur nasional 2026
(sampel), dan kuota tahun berjalan untuk tiap staff.

---

## Testing

```bash
php artisan test           # atau: composer test
```

Strategi (lihat folder `tests/`):

- **Unit** — `WorkingDayCalculatorTest`: hitung hari kerja (lewati weekend & libur).
- **Feature**
  - `LeaveRequestStateTest` — state machine **menolak** transisi ilegal/terminal.
  - `SubmitLeaveRequestTest` — guard submit: tanpa supervisor, overlap, kuota kurang,
    batas hari berturut, snapshot `total_days`, baris audit.
  - `ApprovalWorkflowTest` — alur dua tahap, kuota terpotong **tepat sekali** & hanya
    saat HR finalisasi, reject tidak menyentuh kuota, otorisasi *state‑dependent*
    (bukan approver → ditolak), transisi terminal ditolak, jejak audit lengkap.

> Test memakai **MySQL** (bukan SQLite) agar perilaku sama dengan produksi: generated
> column, CHECK constraint, dan `lockForUpdate` hanya akurat di MySQL. Buat database
> kosong `leave_management_test` lebih dulu (CI menyediakannya otomatis). Konfigurasi
> ada di `phpunit.xml`.

---

## CI

`.github/workflows/ci.yml` berjalan pada setiap push/PR ke `main`:

1. **Quality** — `pint --test` (gaya kode) + `phpstan analyse` (Larastan).
2. **Tests** — PHPUnit terhadap **service container MySQL 8**.

---

## Peta folder

```
app/
├── Enums/                 UserRole, ApprovalAction
├── Exceptions/Leave/      Exception domain yang me-render diri sendiri
├── Http/
│   ├── Controllers/       Tipis: Dashboard, LeaveRequest, LeaveApproval
│   └── Requests/          Validasi format + authz (Store/Approve/Reject)
├── Models/                User, Department, LeaveType, LeaveQuota,
│                          LeaveRequest, LeaveApproval, Holiday
├── Policies/              LeaveRequestPolicy (authz kasar)
├── Services/Leave/        WorkingDayCalculator, LeaveQuotaService,
│                          LeaveRequestService, LeaveApprovalService  ← inti
├── States/LeaveRequest/   State machine (Draft … Approved/Rejected/Cancelled)
├── Events/                LeaveRequestStateChanged (ShouldDispatchAfterCommit)
├── Listeners/             SendLeaveStatusNotification (ShouldQueue)
└── Notifications/         LeaveStatusNotification (database + mail)

database/
├── migrations/            8 tabel domain + tabel framework
├── factories/             Untuk test & seeding
└── seeders/               DatabaseSeeder (data demo)

tests/                     Unit + Feature
docker/                    Konfigurasi nginx & PHP
```

---

## Keputusan desain (untuk interview)

- **Kenapa state machine + service, bukan if/else di controller?**
  State machine menjawab *"transisi ini legal?"*; service menjawab *"lakukan
  side‑effect‑nya dengan aman"*. Legalitas dan efek terpisah, mudah dites & dipahami.
- **Kenapa tanpa Repository pattern?** Eloquent sudah jadi abstraksi data; query
  dipusatkan lewat **query scopes** di model. Menambah repository di sini hanya
  menambah lapisan tanpa manfaat nyata untuk skala domain ini.
- **Kenapa kuota generated column?** Single source of truth di DB → mustahil *drift*
  antara `used` dan `remaining`.
- **Kenapa `total_days` di‑snapshot?** Jumlah hari kerja bergantung pada daftar libur
  saat itu; menyimpannya membuat pengajuan lama tidak berubah saat kebijakan libur
  diperbarui.
- **Kenapa audit append‑only?** Kebutuhan BPM: histori keputusan tidak boleh diubah.
  Tabel `leave_approvals` sengaja tanpa `updated_at`.
- **Kenapa notifikasi setelah commit + queued?** Event `ShouldDispatchAfterCommit`
  memastikan notifikasi hanya terkirim kalau transaksi benar‑benar sukses; queued agar
  request user tidak menunggu proses kirim.
- **Kenapa MySQL untuk test?** Supaya korektnes (lock, generated column, CHECK) diuji
  pada engine yang sama dengan produksi — menghindari rasa aman palsu dari SQLite.
