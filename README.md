# Schienetren — Vertical SaaS ERP Service & Retail Multi-Branch

<p align="center">
  <img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="220" alt="Laravel Logo">
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/badge/Filament-v5-FDAE4B?style=for-the-badge&logo=filament&logoColor=black" alt="Filament PHP v5">
  <img src="https://img.shields.io/badge/PHP-^8.3-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.3+">
  <img src="https://img.shields.io/badge/Multi--Tenancy-Database--per--Tenant-007ACC?style=for-the-badge" alt="Database per Tenant">
  <img src="https://img.shields.io/badge/Database-MySQL%208-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL 8">
  <img src="https://img.shields.io/badge/License-MIT-green?style=for-the-badge" alt="License MIT">
</p>

---

## 📌 1. Tentang Aplikasi (Overview)

**Schienetren** adalah platform **Vertical SaaS ERP** yang dikembangkan khusus untuk **Jasa Reparasi Elektronik** (Laptop, Komputer, Smartphone, Konsol/Gadget) dan **Toko Retail Komputer Multi-Cabang**.

Berbeda dari ERP horizontal generik yang memerlukan penyesuaian rumit, Schienetren dirancang *out-of-the-box* untuk alur kerja nyata bisnis servis teknis maupun toko ritel suku cadang:
- **Dual Store Mode (*Service & Repair* vs *Retail Store*):** Saat registrasi bisnis, tenant dapat memilih mode toko servis teknis atau murni toko ritel; navigasi, *role seeder*, widget dasbor, dan formulir operasional otomatis menyesuaikan diri.
- Penerimaan unit fisik (*intake*) dengan checklist kondisi dan dokumentasi foto.
- Pembagian kerja teknisi berbasis **Kanban Board** drag-and-drop yang responsif di desktop maupun layar sentuh.
- **Gerbang Quality Control (QC Gate)** wajib sebelum unit dapat diserahkan.
- **Berita acara serah terima dengan Tanda Tangan Digital** langsung dari layar sentuh/mouse.
- Otomatisasi **komisi teknisi** terhubung langsung ke modul penggajian.
- Penanganan **Garansi, Retur Suku Cadang, Reaktivasi Serial Number, dan Klaim RMA**.
- Pelacakan status pengerjaan transparan tanpa login oleh pelanggan (*live warranty countdown* & riwayat progres).

### 🏗️ Arsitektur Multi-Tenancy (Database-per-Tenant)

Menggunakan paket `stancl/tenancy` dengan pendekatan **Database-per-Tenant**:

1. **Central Database (`schienetren`):** Menyimpan akun super admin, paket langganan, fitur & limit, wallet, invoice, promo, dan daftar tenant/domain.
2. **Tenant Databases (`tenant__{id}`):** Setiap mitra bisnis memiliki database MySQL fisik terpisah secara otomatis, menjamin:
   - **Isolasi Keamanan 100%:** Data antar-toko tidak tercampur di tingkat basis data.
   - **Performa Tinggi:** Ukuran tabel tidak membengkak karena dibagi per tenant.
   - **Kemudahan Backup & Restore:** Per entitas bisnis, tanpa mengganggu tenant lain.

### 🖥️ Struktur 3 Panel Filament + 1 Portal Publik

1. **Central Admin Panel** (`schienetren.test/admin`): Pengelolaan paket, fitur, addon, promo/kupon, konfigurasi landing page, verifikasi pembayaran, dan aktivasi tenant.
2. **Customer Portal Panel** (`schienetren.test/portal`): Self-service pemilik bisnis untuk registrasi, pilih mode toko & paket, checkout dengan kode promo, dan upload bukti transfer.
3. **Tenant Operations Panel** (`lalacom.schienetren.test/admin`): Ruang kerja harian tim operasional toko dengan **Branch Switcher**, layout adaptif mobile/desktop, dan **Dashboard per Peran** (Owner, CS/Kasir, Teknisi).
4. **Public Repair Tracking** (`lalacom.schienetren.test/cek-status`): Halaman publik multi-bahasa (ID/EN) dilindungi *rate limiter* untuk pelanggan melacak progres servis dan masa garansi aktif.

---

## ✨ 2. Fitur-Fitur Sistem

### 🛠️ A. Manajemen Servis & Reparasi
- **Intake & Diagnosa:** Pencatatan keluhan, multi-unit perangkat, estimasi biaya, checklist kondisi fisik, dan dokumentasi foto sebelum unit dikerjakan.
- **Papan Kanban Teknisi:** Visualisasi alur reparasi drag-and-drop (Antrian $\rightarrow$ Diagnosa $\rightarrow$ Menunggu Konfirmasi/Sparepart $\rightarrow$ Pengerjaan $\rightarrow$ QC $\rightarrow$ Selesai).
- **QC Gate:** Checklist pengujian wajib lolos sebelum status bisa diubah ke "siap diambil".
- **Serah Terima & Digital Signature:** Tanda tangan digital pelanggan via `filament-autograph` beserta bukti foto penyerahan.
- **Cetak Dokumen:** Nota Tanda Terima Masuk dan Nota Pengambilan/Faktur Servis.
- **Garansi & Klaim RMA:** Pelacakan masa garansi jasa & suku cadang, klaim pengerjaan ulang, penggantian unit, hingga *Return & Refund* dengan pemulihan otomatis status `ProductSerial` (*restock* atau *damaged/scrap*).
- **Komisi Teknisi:** Kalkulasi bagi hasil otomatis saat servis selesai/lunas, terhubung ke payroll.

### 📦 B. Manajemen Inventaris & Rantai Pasok
- **Master Data & Import Massal:** Kategori, Brand, Unit satuan, Master Produk, Varian, Pajak, dan Diskon/Promo, dilengkapi import CSV/XLSX untuk katalog & stok awal.
- **Pelacakan Serial Number (SN):** Manajemen nomor serial/IMEI unik lintas siklus beli $\rightarrow$ mutasi cabang $\rightarrow$ pemakaian servis/POS $\rightarrow$ klaim garansi.
- **Purchase Order (PO) & Goods Receipt (GR):** Siklus pengadaan ke supplier (termasuk DP & pelunasan bertahap) dengan pencatatan maupun import massal CSV/XLSX Serial Number langsung pada dokumen GR.
- **Transfer Stok Antar-Cabang:** Distribusi barang dengan validasi SN keluar, penerimaan penuh/parsial di cabang tujuan, serta penanganan status `lost_in_transit`.
- **Stock Opname & Audit Fisik:** Pencatatan stok awal (*Initial Stock*) dan audit berkala (Draft $\rightarrow$ In-Progress $\rightarrow$ Posted/Verified) dengan rekonsiliasi selisih stok & SN otomatis.
- **Kasir POS Ritel:** Antarmuka kasir responsif (mode *side-by-side* di desktop & tab switcher *Katalog/Keranjang* di layar mobile), dukungan scan barcode, pilih SN, diskon/pajak master maupun manual, dan cetak struk termal.

### 👥 C. SDM & Presensi (HR Lifecycle)
- **Penugasan Multi-Cabang:** Satu karyawan dapat ditugaskan ke beberapa cabang dengan peran dan paket kompensasi tersendiri.
- **Presensi Geofencing GPS & Selfie:** Absensi clock-in/clock-out berbasis radius koordinat peta Leaflet, verifikasi swafoto kamera live, serta pengajuan koreksi absensi (*Attendance Correction*).
- **Manajemen Jadwal & Shift:** Shift kerja fleksibel, kalender libur nasional/toko, lembur hari libur dengan persetujuan, dan override jadwal harian.
- **Cuti & Izin:** Pengajuan cuti dengan kuota saldo tahunan dan upload bukti lampiran.
- **Payroll Otomatis:** Slip gaji bulanan: `Gaji Pokok + Tunjangan/Kompensasi + Komisi Riil Servis - Potongan Keterlambatan/Absen`.

### 💰 D. Keuangan & Akuntansi (Dual-Mode)
- **Finance Simple (Aktif Penuh untuk Operasional Harian):**
  - Pencatatan pengeluaran kas operasional harian per cabang (`finance_expenses`).
  - Integrasi arus kas otomatis dari pembayaran uang muka (DP) & pelunasan hutang Purchase Order ke supplier, pencairan slip gaji payroll, serta refund klaim garansi.
  - Monitoring piutang servis pelanggan (*Customer Receivables*) dan hutang pembelian (*Supplier Payables*).
  - Laporan Arus Kas (*Cash Flow*) dan Laba/Rugi Operasional (*Simple P&L* mencakup HPP servis & POS, diskon, dan pajak).
- **Finance Advance — Double-Entry *(Arsitektur Dasar Siap, Pengembangan Lanjutan)*:**
  - Fondasi skema `finance_account_categories`, `finance_accounts` (COA), `finance_journals`, `finance_journal_items`, `finance_account_balances`, dan `finance_cash_shifts` sudah tersedia dengan kendali sakelar `FINANCE_ADVANCE`.
  - CRUD Bagan Akun (COA), Jurnal Umum Manual, konfigurasi pemetaan akun di Settings, `FinanceAccountingService` (validasi keseimbangan Debit/Kredit & fungsi tutup buku), serta observer dasar pembayaran servis/pengeluaran/payroll telah terpasang.
  - *Roadmap tahap lanjutan:* Penyelesaian integrasi siklus jurnal penuh (POS, edit/void transaksi), antarmuka Buka/Tutup Kasir (*Cash Shift*), serta laporan Buku Besar & Neraca Keuangan.

### 🏢 E. Tata Kelola Multi-Cabang & RBAC
- **Branch Switcher:** Ganti cabang aktif via header tanpa relogin.
- **Dashboard per Peran:** Dasbor berbeda untuk Owner (revenue chart, financial overview), CS/Kasir (daftar servis aktif & transaksi harian), dan Teknisi (antrian pekerjaan).
- **RBAC Granular:** Berbasis `spatie/laravel-permission` dan sinkronisasi izin otomatis sesuai mode toko (Servis vs Ritel) serta fitur aktif.

### 🌐 F. Platform SaaS (Central & Portal)
- **Paket Langganan:** Konfigurasi batas pengguna, cabang, produk, kuota servis bulanan, dan fitur aktif per paket.
- **Addon & Topup:** Penambahan kuota atau fitur secara fleksibel di luar paket utama.
- **Promo & Kode Kupon:** Kode promo (fixed/persentase, target paket, batas penggunaan) saat checkout portal.
- **Wallet Tenant:** Saldo internal tenant; topup via transfer manual yang diverifikasi Super Admin.
- **Checkout & Provisioning Otomatis:** Registrasi bisnis, pilih paket, verifikasi pembayaran, dan pembuatan database tenant terisolasi secara *asynchronous* lewat queue job.

### 📊 G. Laporan Lanjutan (Advanced Reports)
Empat modul laporan terpusat dengan filter rentang tanggal, cabang, cetak dokumen rapi, dan ekspor CSV:
- **Laporan Servis:** Performa teknisi, tren pendapatan servis, distribusi status reparasi.
- **Laporan Keuangan:** Arus kas masuk/keluar per metode bayar, laba/rugi operasional, rincian piutang pelanggan, hutang supplier, dan pengeluaran cabang.
- **Laporan SDM:** Rekap kehadiran, keterlambatan, pemakaian cuti, dan realisasi gaji.
- **Laporan Inventaris:** Pergerakan stok masuk/keluar, produk terlaris, valuasi nilai aset stok, dan riwayat audit opname.

### 🛡️ H. Feature Gating & Graceful Degradation

Schienetren mengadopsi **Feature Gating** dua lapis berbasis paket langganan pusat dan sakelar mandiri tenant (`tenant()->hasFeatureCode(...)`), lengkap dengan dukungan **hierarki fitur induk-anak** (misalnya `EMPLOYEE` menjadi induk seluruh fitur SDM, dan `ATTENDANCE` menjadi induk `ATTENDANCE_GEOFENCE`) serta penyesuaian **Store Mode** (*Service* vs *Retail*). Ketika fitur dinonaktifkan, sistem menerapkan **Graceful Degradation** agar operasional dasar tetap berjalan aman tanpa *crash*.

| No | Kode Fitur | Tipe | Nama Fitur | Perilaku Saat Nonaktif (Fallback) |
|:--:| :--- | :---: | :--- | :--- |
| 1 | `TENANT` | limit | Maksimal Bisnis Toko | Pembuatan bisnis/toko baru di portal diblokir saat kuota paket habis. |
| 2 | `MAX_USER` | limit | Kuota Staf / Pengguna | Pembuatan akun staf baru diblokir saat batas pengguna tercapai. |
| 3 | `MAX_BRANCH` | limit | Kuota Cabang Toko | Pembuatan cabang baru diblokir saat batas cabang tercapai. |
| 4 | `MAX_PRODUCT` | limit | Kuota Katalog Produk | Tambah produk/sparepart baru diblokir saat batas katalog tercapai. |
| 5 | `MAX_MONTHLY_REPAIR` | limit | Kuota Servis / Bulan | *(Khusus mode Servis)* Penerimaan tiket servis baru dikunci hingga bulan berikutnya. |
| 6 | `KANBAN_TECHNICIAN` | boolean | Papan Kanban Teknisi | *(Khusus mode Servis)* Menu Kanban disembunyikan; progres dikelola lewat tabel reparasi. |
| 7 | `POS` | boolean | Kasir Penjualan Ritel | Menu POS & riwayat penjualan langsung disembunyikan. |
| 8 | `CLIENT` | boolean | Manajemen Pelanggan (CRM) | *(Toggle khusus mode Ritel; selalu aktif di mode Servis)* Menu pelanggan disembunyikan & POS otomatis memakai *Walk-in Customer*. |
| 9 | `PURCHASE_ORDER` | boolean | Pengadaan & PO | Menu Supplier, Purchase Order, & Goods Receipt disembunyikan. |
| 10 | `STOCK_TRANSFER` | boolean | Mutasi Stok Antar Cabang | Menu transfer stok antar-cabang disembunyikan. |
| 11 | `STOCK_OPNAME` | boolean | Audit & Penyesuaian Stok | Menu Stock Opname & Initial Stock disembunyikan. |
| 12 | `DATA_IMPORT` | boolean | Import Data (CSV / XLSX) | Tombol import spreadsheet pada produk, stok awal, & SN Goods Receipt disembunyikan. |
| 13 | `FINANCE_EXPENSE` | boolean | Pencatatan Pengeluaran Kas | Menu pengeluaran kas operasional & tab laporan beban disembunyikan. |
| 14 | `FINANCE_ADVANCE` | boolean | Keuangan Double-Entry | Menu CoA, Jurnal Umum, & tab pemetaan akun disembunyikan; sistem berjalan di mode Finance Simple. |
| 15 | `EMPLOYEE` | boolean | Data Karyawan & Penugasan | *(Induk HR Lifecycle)* Menonaktifkan direktori karyawan sekaligus seluruh fitur turunan SDM di bawahnya. |
| 16 | `ATTENDANCE` | boolean | Presensi & Koreksi Absen | *(Turunan `EMPLOYEE`)* Menu clock-in/out harian & pengajuan koreksi absensi disembunyikan. |
| 17 | `ATTENDANCE_GEOFENCE` | boolean | Presensi Geofencing GPS | *(Turunan `ATTENDANCE`)* Presensi berjalan tanpa validasi radius koordinat cabang. |
| 18 | `SHIFT_MANAGEMENT` | boolean | Manajemen Shift Kerja | *(Turunan `EMPLOYEE`)* Menu Shift disembunyikan; jadwal mengikuti jam operasional standar. |
| 19 | `HOLIDAY` | boolean | Kalender Libur Nasional | *(Turunan `EMPLOYEE`)* Menu Hari Libur disembunyikan; hari kerja dievaluasi dari jadwal reguler. |
| 20 | `LEAVE` | boolean | Pengajuan Cuti | *(Turunan `EMPLOYEE`)* Menu Cuti & saldo cuti disembunyikan. |
| 21 | `PAYROLL` | boolean | Penggajian Otomatis | *(Turunan `EMPLOYEE`)* Menu Payroll & paket kompensasi disembunyikan; auto-generate gaji dilewati. |
| 22 | `SKILL_MANAGEMENT` | boolean | Matriks Skill Teknisi | *(Turunan `EMPLOYEE`, khusus mode Servis)* Menu level skill & spesialisasi teknisi disembunyikan. |
| 23 | `ADVANCED_REPORTS` | boolean | Laporan Lanjutan & Ekspor | Menu 4 laporan analitik terpusat (cetak & ekspor CSV) disembunyikan. |

> [!NOTE]
> Untuk dokumentasi checklist teknis implementasi (Policy, Model Hook, Observers, Form Schema), lihat [tenant_features_master_plan.md](docs/tenant_features_master_plan.md).

---

## 💻 3. Kebutuhan Sistem

| Kebutuhan | Versi Minimal | Keterangan |
| :--- | :--- | :--- |
| **PHP** | `>= 8.3` | Mendukung PHP 8.3 atau 8.4; image Docker menggunakan PHP 8.4 |
| **Ekstensi PHP** | - | `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `curl`, `fileinfo`, `gd` / `imagick` |
| **Basis Data** | MySQL `>= 8.0` / MariaDB `>= 10.4` | User DB butuh hak `CREATE DATABASE` untuk multi-tenant otomatis |
| **Composer** | `>= 2.x` | Pengelolaan pustaka PHP |
| **Node.js & NPM** | Node `>= 20.19`, NPM `>= 10.x` | Kompilasi aset Vite 8 & Tailwind CSS 4; image Docker menggunakan Node 22 |
| **Web Server** | Laragon / Nginx / Apache | **Laragon** direkomendasikan di Windows untuk auto-resolving `*.test` |

---

## ⚙️ 4. Instalasi

### Langkah 1: Clone Repository
```bash
cd C:\laragon\www
git clone https://github.com/username/schienetren.git
cd schienetren
```

### Langkah 2: Salin & Edit `.env`
```bash
cp .env.example .env
```
Sesuaikan variabel berikut:
```env
APP_URL=http://schienetren.test

TENANCY_CENTRAL_DOMAIN=schienetren.test
TENANCY_DOMAIN={tenant}.schienetren.test

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=schienetren
DB_USERNAME=root
DB_PASSWORD=
```

> [!IMPORTANT]
> `DB_USERNAME` harus memiliki hak `CREATE DATABASE` agar database tenant terisolasi dapat dibuat otomatis.

### Langkah 3: Konfigurasi Virtual Host & Local Domain
Jika menggunakan **Laragon**: restart agar `schienetren.test` otomatis terdeteksi.

Tambahkan ke `C:\Windows\System32\drivers\etc\hosts` (Run as Administrator):
```text
127.0.0.1 schienetren.test
127.0.0.1 lalacom.schienetren.test
```

### Langkah 4–10: Instalasi Lengkap
```bash
# 4. Install dependensi PHP
composer install

# 5. Generate app key
php artisan key:generate

# 6. Buat database central di MySQL client:
# CREATE DATABASE IF NOT EXISTS schienetren CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# 7. Migrasi & seeder central (buat akun Super Admin, paket, hak akses)
php artisan migrate --seed

# 8a. [Via Portal] Registrasi tenant di http://schienetren.test/portal/register
# 8b. [Via Artisan] Jika record tenant sudah ada di database central:
php artisan tenants:migrate
php artisan tenants:seed --class=TenantDatabaseSeeder

# 9. Install frontend & build aset
npm install && npm run build
# atau mode dev:
npm run dev

# 10. Buat storage symlink
php artisan storage:link
```

---

## 🔑 5. Akun Default

| Panel | URL | Email | Password | Role |
| :--- | :--- | :--- | :--- | :--- |
| **Central Admin** | `http://schienetren.test/admin` | `admin@admin.com` | `password` | Super Administrator |
| **Customer Portal** | `http://schienetren.test/portal` | *(registrasi mandiri)* | — | Pemilik Bisnis Mitra |
| **Tenant Operations** | `http://lalacom.schienetren.test/admin` | `admin@tenant.com` | `password` | Owner Tenant |
| **Tracking Publik** | `http://lalacom.schienetren.test/cek-status` | *(tanpa login)* | — | Pelanggan |

---

## 📂 6. Struktur Direktori Utama

```text
schienetren/
├── app/
│   ├── Console/Commands/    # Artisan commands: payroll, auto-renew, storage cleaner, dll.
│   ├── Enums/               # TenantFeature (23 fitur), RepairStatus, RepairDeviceStatus, dll.
│   ├── Filament/
│   │   ├── Admin/           # Resource, Landing Designer, & Widget Central Admin Panel
│   │   ├── Portal/          # Halaman Checkout, Billing, & Wallet Portal Mitra
│   │   └── Tenant/
│   │       ├── Imports/     # Importer CSV/XLSX (Produk, Stok Awal, SN Goods Receipt)
│   │       ├── Pages/       # Dashboard (per-role), POS, Kanban, Absensi, Laporan, Settings
│   │       ├── Resources/   # 44 resource: Repair, Inventory, HR, Finance, dll.
│   │       └── Widgets/     # Owner charts, Daily Operations, Leave Balance, dll.
│   ├── Jobs/                # SetupTenant (async provisioning database tenant baru)
│   ├── Livewire/            # BranchSwitcher, ClientRepairStatus, InventoryStockPicker, dll.
│   ├── Models/
│   │   ├── *.php            # Central Models (Tenant, User, Plan, Subscription, Wallet, Promo, dll.)
│   │   └── Tenant/          # 80 Tenant Models (Repair, Product, Stock, Sale, Employee, Finance, dll.)
│   ├── Observers/Tenant/    # RepairPayment, PurchaseOrder, GoodsReceipts, FinanceExpense, HrPayroll
│   ├── Policies/            # Policy RBAC & Feature Gating per resource
│   ├── Providers/
│   │   ├── Filament/        # AdminPanelProvider, PortalPanelProvider, TenantPanelProvider
│   │   └── TenancyServiceProvider.php
│   └── Services/
│       ├── AttendanceService.php
│       ├── BillingService.php
│       ├── FinanceAccountingService.php
│       ├── PayrollCalculationService.php
│       ├── PermissionService.php
│       ├── Stock/           # StockAdjustmentService, StockMovementService
│       ├── Pos/             # PosCheckoutService
│       ├── Reports/         # FinanceReport, HrReport, InventoryReport, ServiceReport
│       └── Payment/         # ManualTransferService (aktif), MidtransService (planned)
├── config/
│   └── tenancy.php          # Konfigurasi stancl/tenancy & database isolation
├── database/
│   ├── migrations/          # 23 migrasi central
│   │   └── tenant/          # 78 migrasi skema database tenant
│   └── seeders/             # Seeder central, TenantDatabaseSeeder, & TenantRetailRolesSeeder
├── docs/                    # Dokumentasi arsitektur, skema DBML, panduan modul, & backlog
├── routes/
│   ├── web.php              # Domain central
│   ├── tenant.php           # Subdomain tenant (cek-status, cetak nota & laporan)
│   └── console.php          # Cron: storage cleaner (02:00), auto-renew (00:05), payroll (28 tiap bulan 23:00)
└── resources/views/         # Blade (POS, Kanban, laporan, nota cetak, komponen tracking, dll.)
```

---

## ⚡ 7. Perintah Artisan Pendukung

```bash
# Migrasi & seeder tenant
php artisan tenants:migrate
php artisan tenants:rollback
php artisan tenants:seed --class=TenantDatabaseSeeder

# Otomasi terjadwal (dijalankan scheduler, bisa ditest manual)
php artisan payroll:auto-generate       # Generate slip gaji bulanan
php artisan subscriptions:auto-renew    # Perpanjang langganan aktif
php artisan storage:clean-orphans       # Hapus file orphan di storage

# Utilitas dev / maintenance
php artisan tenants:artisan "shield:generate --all"  # Sync permissions Shield ke semua tenant
php artisan sync-permissions-to-tenants              # Sinkronisasi permission ke database tenant
```

> [!NOTE]
> Integrasi payment gateway **Midtrans** tersedia sebagai *planned feature* (`MidtransService`). Saat ini sistem menggunakan alur transfer manual dengan verifikasi admin.

---

## 📄 8. Lisensi

Proyek Schienetren dilisensikan di bawah [MIT License](https://opensource.org/licenses/MIT).

---

## 🚀 9. Panduan Deployment Production

Sebelum menjalankan aplikasi di server live / production, ikuti checklist kesiapan berikut:

### 1. Hardening File `.env` Server
Pastikan parameter berikut diterapkan di file `.env` server production:
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-utama-anda.com

TENANCY_CENTRAL_DOMAIN=domain-utama-anda.com
TENANCY_CENTRAL_DOMAINS=domain-utama-anda.com

# Wajib true saat menggunakan HTTPS
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
```

> [!WARNING]
> Jangan biarkan `APP_DEBUG=true` di server production karena akan membocorkan stack trace, kredensial database, dan variabel lingkungan saat terjadi exception/error.

### 2. Hak Akses Database & Syarat Wajib Multi-Tenancy
Karena sistem menggunakan `stancl/tenancy` (mode **Database-per-Tenant** dengan `PermissionControlledMySQLDatabaseManager` dan prefix database `tenant__<id>`), pastikan dua syarat wajib berikut terpenuhi di server production/Docker:

1. **Privileges User MySQL (`CREATE`, `DROP`, `CREATE USER`, `GRANT OPTION`)**:
   User MySQL (`DB_USERNAME`) wajib bisa membuat/menghapus database tenant **dan** user MySQL per-tenant. Untuk environment Docker/Coolify (beda container), gunakan host `'%'` (bukan `'localhost'`):
   ```sql
   -- Hak penuh pada semua database tenant beserta hak GRANT ke user tenant
   GRANT ALL PRIVILEGES ON `tenant__%`.* TO 'user_mysql'@'%' WITH GRANT OPTION;

   -- Hak global untuk create/drop database dan user MySQL tenant
   GRANT CREATE, DROP, CREATE USER ON *.* TO 'user_mysql'@'%';

   -- Hak membaca daftar user (dibutuhkan PermissionControlledMySQLDatabaseManager)
   GRANT SELECT ON mysql.user TO 'user_mysql'@'%';

   FLUSH PRIVILEGES;
   ```
   *(Catatan: Jika di server lokal non-Docker ganti `'%'` dengan `'localhost'`. Jika menggunakan user `root` MySQL internal container, seluruh hak di atas sudah terpenuhi).*

2. **Wildcard Subdomain, Queue Worker & Persistent Storage**:
   - **Wildcard DNS & Reverse Proxy**: Pastikan `*.domain-anda.com` (Cloudflare/DNS & Traefik/Nginx) diarahkan ke aplikasi agar semua subdomain tenant otomatis ter-resolve.
   - **Queue Worker**: Pastikan worker `php artisan queue:work` berjalan aktif agar proses provisioning (create DB, migrate, seed) dan delete (drop DB) tidak menyebabkan HTTP timeout.
   - **Persistent Volume**: Jika memakai Docker, pastikan directory data MySQL dan `storage/` terpasang ke persistent volume.

### 3. Konfigurasi Web Server (Nginx)
Arahkan DocumentRoot web server tepat ke subfolder `/public`, **bukan ke root project**:
```nginx
server {
    listen 80;
    server_name domain-utama-anda.com *.domain-utama-anda.com;
    root /var/www/schienetren/public;

    index index.php index.html;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.4-fpm.sock; # sesuaikan dengan versi PHP terpasang
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    # Blokir akses langsung ke file tersembunyi/sensitif
    location ~ /\.(env|git|htaccess) {
        deny all;
    }
}
```

### 4. Perintah Rilis di Server Production
Jalankan urutan perintah berikut di server saat deploy atau update:
```bash
# 1. Pasang dependensi tanpa paket dev
composer install --no-dev --optimize-autoloader

# 2. Migrasi database central
php artisan migrate --force

# 3. Aktifkan cache production untuk performa & keamanan
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan filament:cache-components

# 4. Pastikan symlink storage terhubung
php artisan storage:link
```
