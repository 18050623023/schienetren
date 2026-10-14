# Schienetren — Vertical SaaS ERP Service & Retail Multi-Branch

<p align="center">
  <img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="220" alt="Laravel Logo">
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 12">
  <img src="https://img.shields.io/badge/Filament-v4.2-FDAE4B?style=for-the-badge&logo=filament&logoColor=black" alt="Filament PHP v4">
  <img src="https://img.shields.io/badge/PHP-^8.2-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.2+">
  <img src="https://img.shields.io/badge/Multi--Tenancy-Database--per--Tenant-007ACC?style=for-the-badge" alt="Database per Tenant">
  <img src="https://img.shields.io/badge/Database-MySQL%208-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL 8">
  <img src="https://img.shields.io/badge/License-MIT-green?style=for-the-badge" alt="License MIT">
</p>

---

## 📌 1. Tentang Aplikasi (Overview)

**Schienetren** adalah platform **Vertical SaaS ERP (Enterprise Resource Planning berbasis Software-as-a-Service)** yang dikembangkan khusus untuk menjawab kebutuhan operasional bisnis **Jasa Reparasi Elektronik (Laptop, Komputer, Smartphone, Konsol/Gadget)** dan **Toko Retail Komputer Multi-Cabang (*Multi-Branch*)**.

Berbeda dari ERP horizontal generik (seperti Odoo, ERPNext, atau Accurate) yang memerlukan penyesuaian rumit untuk industri servis teknis, Schienetren dirancang *out-of-the-box* dengan alur kerja nyata:
- Penerimaan unit fisik (*intake*) dengan checklist kondisi dan dokumentasi foto.
- Pembagian kerja teknisi berbasis **Kanban Board**.
- **Gerbang Quality Control (QC Gate)** wajib uji sebelum unit dapat diserahkan ke pelanggan.
- **Berita acara serah terima dengan Tanda Tangan Digital** (*digital signature*) langsung dari layar sentuh/mouse.
- Otomatisasi **komisi teknisi** yang terhubung langsung ke modul penggajian (*payroll*).
- Penanganan **Garansi, Retur Suku Cadang, dan Klaim RMA (*Return Merchandise Authorization*)**.
- Pelacakan status pengerjaan transparan secara publik tanpa login oleh pelanggan.

### 🏛️ Arsitektur Multi-Tenancy (Database-per-Tenant)
Schienetren menggunakan paket arsitektur multi-tenant `stancl/tenancy` dengan pendekatan **Database-per-Tenant**:
1. **Central Database (`schienetren`):** Menyimpan data akun super admin, katalog paket langganan (*plans*), fitur & limit kuota, invoice tagihan, dan daftar tenant/domain.
2. **Tenant Databases (`tenant__{id}`):** Setiap mitra bisnis/toko memiliki basis data MySQL fisik terpisah secara otomatis. Hal ini menjamin:
   - **Isolasi Keamanan 100%:** Data pelanggan, inventaris, dan keuangan antar-toko tidak tercampur di tingkat basis data.
   - **Performa Tinggi:** Ukuran tabel tidak membengkak karena dibagi per tenant.
   - **Kemudahan Backup & Restore:** Pencadangan data dapat dilakukan per entitas bisnis tanpa mengganggu tenant lain.

### 🎛️ Struktur 3 Panel Filament + 1 Portal Publik
Aplikasi dipisahkan secara modular ke dalam 3 panel administrasi Filament PHP dan 1 portal publik:
1. **Central Admin Panel (`/admin` pada domain utama, misal `schienetren.test/admin`):**
   Panel kontrol pengelola SaaS untuk mengelola paket langganan, fitur kuota, addon, verifikasi transfer pembayaran manual, dan aktivasi tenant.
2. **Customer Portal Panel (`/portal` pada domain utama, misal `schienetren.test/portal`):**
   Portal layanan mandiri (*self-service*) bagi calon/pemilik bisnis mitra untuk registrasi, pemesanan paket langganan, dan checkout tenant baru.
3. **Tenant Operations Panel (`/admin` pada subdomain tenant, misal `dscom.schienetren.test/admin`):**
   Ruang kerja harian tim operasional toko (Owner, Branch Manager, CS/Kasir, Teknisi, Gudang, HRD, Akuntan) yang dilengkapi fitur **Branch Switcher** untuk beralih cabang instan tanpa relogin.
4. **Public Repair Tracking (`/cek-status` pada subdomain tenant, misal `dscom.schienetren.test/cek-status`):**
   Halaman pencarian publik yang dilindungi *rate limiter* bagi pelanggan untuk melacak progres servis secara transparan menggunakan nomor nota servis / hash unik.

---

## ✨ 2. Macam-Macam Fitur (Features Breakdown)

### 🛠️ A. Manajemen Servis & Reparasi (Repairs & RMA)
- **Intake & Diagnosa Awal:** Pencatatan keluhan, estimasi biaya, kelengkapan unit bawaan, checklist kondisi fisik, dan dokumentasi foto sebelum unit dikerjakan.
- **Papan Kanban Teknisi (*Technician Board*):** Visualisasi alur kerja reparasi interaktif (Antrian $\rightarrow$ Diagnosa $\rightarrow$ Menunggu Konfirmasi/Sparepart $\rightarrow$ Pengerjaan $\rightarrow$ QC $\rightarrow$ Selesai).
- **Gerbang Quality Control (QC Gate):** Verifikasi fungsi teknis wajib lolos checklist pengujian sebelum status unit dapat diubah menjadi siap diambil.
- **Serah Terima & Digital Signature:** Pengambilan unit dilengkapi tanda tangan digital pelanggan di layar monitor/tablet menggunakan `filament-autograph`.
- **Cetak Dokumen:** Cetak otomatis Nota Tanda Terima Masuk dan Nota Pengambilan/Faktur Servis.
- **Garansi & Klaim RMA:** Pelacakan masa aktif garansi jasa & suku cadang, pencatatan klaim garansi ulang, retur sparepart cacat pabrik, hingga pengembalian dana (*refund*).
- **Kalkulasi Komisi Teknisi:** Perhitungan bagi hasil jasa teknisi otomatis tercatat saat servis selesai/lunas.

### 📦 B. Manajemen Inventaris & Rantai Pasok (Inventory & SCM)
- **Master Data Lengkap:** Kategori, Brand, Unit satuan, Master Produk, dan Varian.
- **Pelacakan Serial Number (SN):** Manajemen nomor serial unik unit barang untuk pelacakan garansi dan riwayat perpindahan produk.
- **Purchase Order (PO) & Penerimaan Barang (Goods Receipt):** Siklus pengadaan barang ke supplier, persetujuan PO, dan proses penerimaan barang (GR) dengan auto-input nomor serial ke stok cabang.
- **Transfer Stok Antar-Cabang (*Stock Transfer*):** Distribusi barang antar cabang toko dengan validasi nomor serial keluar dan verifikasi terima di cabang tujuan.
- **Stock Opname & Audit Fisik:** Audit berkala (Draft $\rightarrow$ In-Progress $\rightarrow$ Verified) dengan rekonsiliasi otomatis ke riwayat pergerakan stok (*Stock Movement*).

### 👥 C. Sumber Daya Manusia & Presensi (HRM & Attendance)
- **Penugasan Multi-Cabang (*Employee Assignments*):** Satu karyawan dapat ditugaskan ke beberapa cabang dengan peran dan shift kerja yang berbeda.
- **Presensi Geofencing GPS & Selfie:** Absensi berbasis radius koordinat cabang menggunakan peta Leaflet (`filament-leaflet`) dan verifikasi swafoto kamera live (`filament-take-picture-field`).
- **Manajemen Jadwal & Shift:** Pengaturan jam kerja fleksibel, shift malam/pagi, jadwal hari libur nasional, dan lembur/override shift.
- **Manajemen Cuti & Izin:** Pengajuan cuti (*Leave Requests*) dengan kuota saldo cuti tahunan dan upload bukti lampiran (surat dokter, dll).
- **Sistem Penggajian Otomatis (*Payroll*):** Pembuatan slip gaji bulanan otomatis mengkalkulasi: `Gaji Pokok + Kompensasi/Tunjangan + Komisi Riil Servis Teknisi - Potongan Keterlambatan/Absen`.

### 💰 D. Keuangan & Akuntansi (Dual-Mode Finance)
- **Mode Sederhana (*Finance Simple*):**
  - Pencatatan kas kecil & pengeluaran operasional toko (*expenses*).
  - Pembayaran hutang invoice pembelian ke supplier (*Pay Supplier Debt*).
  - Monitoring piutang servis pelanggan yang belum lunas (*Customer Receivables*).
  - Ringkasan pemasukan, pengeluaran, dan estimasi laba kotor harian.
- **Mode Lanjutan (*Finance Advance - Double Entry*):**
  - Bagan Akun Standar (*Chart of Accounts - CoA*).
  - Jurnal Umum otomatis ter-generate dari transaksi kasir/servis/PO serta entri jurnal manual berpasangan (Debit/Kredit).
  - Shifting kasir (buka & tutup laci kasir) dengan pencatatan selisih kas fisik.
  - Laporan Keuangan: Buku Besar (*General Ledger*), Neraca Saldo (*Trial Balance*), Laba/Rugi (*Profit & Loss*), dan Neraca Keuangan (*Balance Sheet*).

### 🏢 E. Tata Kelola Multi-Cabang & Hak Akses (RBAC)
- **Peralihan Cabang (*Branch Switcher*):** Tombol ganti cabang pada header navigasi untuk membatasi tampilan data hanya pada cabang aktif yang dipilih via session.
- **Role-Based Access Control Granular:** Pemisahan izin akses berbasis peran menggunakan `spatie/laravel-permission` (Owner, Branch Manager, Kasir/Admin CS, Teknisi Senior, Teknisi Junior, Finance, Gudang).

### 🌐 F. Manajemen Platform SaaS (Central & Portal)
- **Katalog Paket Langganan (*Plans*):** Pengaturan batasan pengguna (*max users*), batasan cabang (*max branches*), dan fitur aktif/nonaktif.
- **Sistem Addon & Topup:** Penambahan kuota cabang atau fitur tertentu secara fleksibel.
- **Checkout & Konfirmasi Pembayaran:** Registrasi bisnis baru, pemilihan paket, upload bukti transfer manual bank, dan verifikasi oleh admin central.

---

## 💻 3. Kebutuhan Sistem (System Requirements)

Pastikan lingkungan server atau mesin lokal Anda telah memenuhi spesifikasi berikut:

| Kebutuhan | Versi Minimal | Keterangan |
| :--- | :--- | :--- |
| **PHP** | `>= 8.2` | Direkomendasikan PHP 8.2 atau 8.3 |
| **Ekstensi PHP Wajib** | - | `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `curl`, `fileinfo`, `gd` atau `imagick` |
| **Basis Data** | MySQL `>= 8.0` / MariaDB `>= 10.4` | User database membutuhkan hak akses `CREATE DATABASE` untuk fitur multi-tenant otomatis |
| **Dependency Manager (PHP)** | Composer `>= 2.x` | Pengelolaan pustaka Laravel & Filament |
| **Node.js & NPM** | Node `>= 18.x` / `>= 20.x` & NPM `>= 9.x` | Kompilasi aset Vite & Tailwind CSS |
| **Web Server** | Laragon / Nginx / Apache | Sangat disarankan **Laragon** di Windows untuk auto-resolving virtual host `*.test` |

---

## 🚀 4. Tutorial Pemasangan (Installation Guide)

Ikuti langkah-langkah di bawah ini untuk memasang dan menjalankan proyek Schienetren di komputer lokal Anda:

### Langkah 1: Clone Repository
Buka terminal dan clone repository ke folder web server Anda (misal `C:\laragon\www\`):
```bash
cd C:\laragon\www
git clone https://github.com/username/schienetren.git
cd schienetren
```

### Langkah 2: Salin File Konfigurasi Environment (`.env`)
Salin file `.env.example` menjadi `.env`:
```bash
cp .env.example .env
```
Buka file `.env` dan sesuaikan konfigurasi domain dan database MySQL Anda:
```env
APP_NAME=Schienetren
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://schienetren.test

# Konfigurasi Domain Multi-Tenancy
TENANCY_CENTRAL_DOMAIN=schienetren.test
TENANCY_DOMAIN={tenant}.schienetren.test

# Konfigurasi Database Central
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=schienetren
DB_USERNAME=root
DB_PASSWORD=
```

> [!IMPORTANT]
> Pastikan `DB_USERNAME` memiliki hak akses (privilege) untuk membuat database baru (`CREATE DATABASE`), karena modul tenant akan membuat database terisolasi baru (misal `tenant__dscom`) secara otomatis.

### Langkah 3: Konfigurasi Virtual Host & Local Domain
Jika menggunakan **Laragon**:
1. Buat folder proyek bernama `schienetren` di `C:\laragon\www\schienetren`.
2. Klik kanan Laragon $\rightarrow$ **Quick app / Virtual Hosts** atau restart Laragon agar domain `schienetren.test` otomatis terdeteksi.
3. Buka file `C:\Windows\System32\drivers\etc\hosts` (Run as Administrator) dan pastikan baris berikut tersedia:
   ```text
   127.0.0.1 schienetren.test
   127.0.0.1 dscom.schienetren.test
   ```
   *(Domain `dscom.schienetren.test` adalah contoh subdomain default tenant percontohan).*

### Langkah 4: Install Dependensi PHP (Composer)
Jalankan composer install:
```bash
composer install
```

### Langkah 5: Generate Application Key
Generate kunci enkripsi Laravel:
```bash
php artisan key:generate
```

### Langkah 6: Buat Database Central di MySQL
Buka MySQL client (HeidiSQL, DBeaver, phpMyAdmin, atau terminal) dan buat basis data central:
```sql
CREATE DATABASE IF NOT EXISTS schienetren CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### Langkah 7: Jalankan Migrasi & Seeder Database Central
Eksekusi migrasi tabel sistem SaaS dan data awal:
```bash
php artisan migrate --seed
```
*Perintah ini akan membuat akun Super Admin SaaS, paket langganan master, dan hak akses central.*

### Langkah 8: Inisialisasi Tenant & Database Tenant
Untuk menyiapkan data tenant pertama (misal tenant contoh dengan id `schienetren` atau subdomain `dscom`):

**Opsi A (Melalui Registrasi Portal Web):**
1. Buka browser ke `http://schienetren.test/portal/register`.
2. Daftarkan akun mitra baru, pilih paket, lalu selesaikan pendaftaran unit bisnis. Sistem akan otomatis membuat basis data fisik tenant dan menjalankan migrasi tenant di balik layar.

**Opsi B (Melalui Artisan Command / Seeder):**
Jika Anda sudah memiliki record tenant di database central, jalankan migrasi dan seeder khusus tenant:
```bash
# Menjalankan migrasi pada seluruh tenant database
php artisan tenants:migrate

# Mengisi master data awal ke dalam tenant database (Cabang, Role, Kategori, Produk, Karyawan)
php artisan tenants:seed --class=TenantDatabaseSeeder
```

### Langkah 9: Install Dependensi Frontend & Kompilasi Aset
Pasang paket Node.js dan bangun aset CSS/JS:
```bash
npm install
npm run build
```
Untuk mode pengembangan aktif:
```bash
npm run dev
```

### Langkah 10: Buat Tautan Simbolik Storage (*Storage Symlink*)
Pastikan folder storage publik dapat diakses untuk foto bukti servis, nota, dan avatar:
```bash
php artisan storage:link
```

---

## 🔑 5. Akun & Kredensial Default

Setelah proses seeding selesai, Anda dapat masuk ke sistem menggunakan kredensial bawaan berikut:

### 1. Central Admin SaaS (Kelola Platform & Langganan)
- **URL Panel:** [http://schienetren.test/admin](http://schienetren.test/admin)
- **Email:** `admin@admin.com`
- **Password:** `password`
- **Role:** Super Administrator

### 2. Customer Portal (Portal Pemilik Bisnis Mitra)
- **URL Portal:** [http://schienetren.test/portal](http://schienetren.test/portal)
- **Aksi:** Registrasi mandiri pemilik bengkel/toko untuk membuka tenant baru.

### 3. Tenant Operations Panel (Operasional Toko & Servis)
- **URL Panel:** [http://dscom.schienetren.test/admin](http://dscom.schienetren.test/admin)
- **Email:** `admin@tenant.com`
- **Password:** `password`
- **Role:** Owner (Hak Akses Penuh Tenant)

### 4. Pelacakan Servis Pelanggan (Tanpa Login)
- **URL Portal:** [http://dscom.schienetren.test/cek-status](http://dscom.schienetren.test/cek-status)
- **Fitur:** Pelanggan memasukkan nomor nota servis (misal: `REP-KTT-000001`) untuk melihat detail tahapan perbaikan unit mereka.

---

## 📂 6. Struktur Direktori Utama

```text
schienetren/
├── app/
│   ├── Filament/
│   │   ├── Admin/          # Resource & Widget untuk Central Admin Panel (/admin)
│   │   ├── Portal/         # Resource & Halaman Checkout/Billing Mitra (/portal)
│   │   └── Tenant/         # Resource, Pages & Widgets Operasional Tenant (/admin subdomain)
│   │       └── Resources/  # Modul: Repairs, Inventory, Attendances, Payroll, Finance, dll.
│   ├── Livewire/           # Komponen interaktif (BranchSwitcher, ClientRepairStatus, dll.)
│   ├── Models/             # Central Models (Tenant, User, Plan, Subscription, dll.)
│   │   └── Tenant/         # Tenant-scoped Models (Repair, Product, Stock, Employee, dll.)
│   ├── Providers/
│   │   ├── Filament/       # AdminPanelProvider, PortalPanelProvider, TenantPanelProvider
│   │   └── TenancyServiceProvider.php # Lifecycle pipeline tenancy & database bootstrapping
│   └── Services/           # Layanan bisnis (Billing, Payroll, Payment, dsb.)
├── config/
│   └── tenancy.php         # Konfigurasi sentral stancl/tenancy & database isolation
├── database/
│   ├── migrations/         # Migrasi basis data central
│   │   └── tenant/         # Migrasi skema khusus untuk database tenant
│   └── seeders/            # Seeder central dan TenantDatabaseSeeder
├── routes/
│   ├── web.php             # Routing domain central (Landing page, redirection)
│   ├── tenant.php          # Routing subdomain tenant (Cek-status, cetak nota)
│   └── console.php         # Jadwal cron (auto-renew subscription, payroll, cleaner)
└── resources/
    └── views/              # Template Blade (nota cetak, komponen khusus, tracking)
```

---

## ⚡ 7. Perintah Artisan Pendukung

Beberapa perintah artisan khusus yang berguna selama operasional:

```bash
# Melakukan migrasi ulang hanya pada tabel database tenant
php artisan tenants:migrate

# Melakukan rollback migrasi tenant
php artisan tenants:rollback

# Menjalankan seeder master data pada tenant tertentu
php artisan tenants:seed --class=TenantDatabaseSeeder

# Menjalankan generate payroll bulanan secara otomatis
php artisan payroll:auto-generate

# Menjalankan auto-renew masa aktif langganan tenant
php artisan subscriptions:auto-renew

# Membersihkan file storage yang tidak lagi terikat pada record
php artisan storage:clean-orphans
```

---

## 📄 8. Lisensi

Proyek Schienetren dilisensikan di bawah lisensi terbuka [MIT License](https://opensource.org/licenses/MIT).
