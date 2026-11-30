<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum TenantFeature: string implements HasLabel
{
    // Limitasi Kuota (Type: limit)
    case TENANT = 'tenant';
    case MAX_USER = 'max_user';
    case MAX_BRANCH = 'max_branch';
    case MAX_PRODUCT = 'max_product';
    case MAX_MONTHLY_REPAIR = 'max_monthly_repair';

    // Operasional Servis & Pelanggan (Type: boolean)
    case KANBAN_TECHNICIAN = 'kanban_technician';

    // Operasional Toko & Inventori (Type: boolean)
    case POS = 'pos';
    case CLIENT = 'client';
    case PURCHASE_ORDER = 'purchase_order';
    case STOCK_TRANSFER = 'stock_transfer';
    case STOCK_OPNAME = 'stock_opname';

    // Keuangan & Akuntansi (Type: boolean)
    case FINANCE_EXPENSE = 'finance_expense';
    case FINANCE_ADVANCE = 'finance_advance';

    // SDM & Payroll (Type: boolean)
    case EMPLOYEE = 'employee';
    case ATTENDANCE = 'attendance';
    case LEAVE = 'leave';
    case HOLIDAY = 'holiday';
    case SHIFT_MANAGEMENT = 'shift_management';
    case PAYROLL = 'payroll';
    case ATTENDANCE_GEOFENCE = 'attendance_geofence';
    case SKILL_MANAGEMENT = 'skill_management';

    // Laporan & Analitik (Type: boolean)
    case ADVANCED_REPORTS = 'advanced_reports';

    public function defaultLabel(): string
    {
        return match ($this) {
            self::TENANT => 'Maksimal Bisnis Tenant',
            self::MAX_USER => 'Maksimal Pengguna',
            self::MAX_BRANCH => 'Maksimal Cabang',
            self::MAX_PRODUCT => 'Maksimal Katalog Produk',
            self::MAX_MONTHLY_REPAIR => 'Maksimal Servis per Bulan',
            self::KANBAN_TECHNICIAN => 'Papan Kanban Teknisi',
            self::POS => 'Kasir Penjualan Ritel (POS)',
            self::CLIENT => 'Manajemen Pelanggan (CRM)',
            self::PURCHASE_ORDER => 'Pembelian & Penerimaan Barang (PO, GR, Supplier)',
            self::STOCK_TRANSFER => 'Mutasi Stok Antar Cabang',
            self::STOCK_OPNAME => 'Audit & Penyesuaian Stok (Opname)',
            self::FINANCE_EXPENSE => 'Pencatatan Pengeluaran Kas',
            self::FINANCE_ADVANCE => 'Keuangan Lanjutan (Double-Entry & Jurnal)',
            self::EMPLOYEE => 'Data Karyawan & Penempatan',
            self::ATTENDANCE => 'Absensi & Koreksi Absensi',
            self::LEAVE => 'Manajemen Cuti',
            self::HOLIDAY => 'Hari Libur Nasional',
            self::SHIFT_MANAGEMENT => 'Manajemen Shift Kerja',
            self::PAYROLL => 'Penggajian & Kompensasi (Payroll)',
            self::ATTENDANCE_GEOFENCE => 'Absensi Geofencing (GPS)',
            self::SKILL_MANAGEMENT => 'Manajemen Skill Teknisi',
            self::ADVANCED_REPORTS => 'Laporan Lanjutan & Ekspor',
        };
    }

    public function getLabel(): ?string
    {
        static $labels = null;
        if ($labels === null) {
            try {
                $labels = \App\Models\Feature::pluck('name', 'code')->toArray();
            } catch (\Throwable $e) {
                $labels = [];
            }
        }

        return $labels[$this->value] ?? $this->defaultLabel();
    }

    public function getType(): string
    {
        static $types = null;
        if ($types === null) {
            try {
                $types = \App\Models\Feature::pluck('type', 'code')->toArray();
            } catch (\Throwable $e) {
                $types = [];
            }
        }

        return $types[$this->value] ?? match ($this) {
            self::TENANT,
            self::MAX_USER,
            self::MAX_BRANCH,
            self::MAX_PRODUCT,
            self::MAX_MONTHLY_REPAIR => 'limit',
            default => 'boolean',
        };
    }

    public function getDefaultValue(): mixed
    {
        return match ($this->getType()) {
            'limit', 'number' => 0,
            'boolean' => false,
            default => null,
        };
    }

    /**
     * Daftar fitur yang hanya berlaku untuk tenant dengan store_mode = 'service'.
     *
     * @return list<self>
     */
    public static function serviceOnlyCases(): array
    {
        return [
            self::MAX_MONTHLY_REPAIR,
            self::KANBAN_TECHNICIAN,
            self::SKILL_MANAGEMENT,
        ];
    }

    public function isServiceOnly(): bool
    {
        return in_array($this, self::serviceOnlyCases(), true);
    }

    /**
     * Daftar fitur yang toggle ON/OFF-nya hanya ditampilkan pada mode Toko Ritel.
     * Pada mode Servis/Hybrid, fitur ini bersifat wajib aktif dan toggle-nya disembunyikan.
     *
     * @return list<self>
     */
    public static function retailToggleOnlyCases(): array
    {
        return [
            self::CLIENT,
        ];
    }

    public function isRetailToggleOnly(): bool
    {
        return in_array($this, self::retailToggleOnlyCases(), true);
    }

    /**
     * Fitur induk yang wajib aktif sebelum fitur ini dapat digunakan.
     */
    public function parentFeature(): ?self
    {
        return match ($this) {
            self::ATTENDANCE,
            self::LEAVE,
            self::HOLIDAY,
            self::SHIFT_MANAGEMENT,
            self::PAYROLL,
            self::SKILL_MANAGEMENT => self::EMPLOYEE,
            self::ATTENDANCE_GEOFENCE => self::ATTENDANCE,
            default => null,
        };
    }

    /**
     * Daftar seluruh fitur turunan (langsung maupun tidak langsung) dari fitur ini.
     *
     * @return list<self>
     */
    public function dependentFeatures(): array
    {
        $dependents = [];
        foreach (self::cases() as $case) {
            $cursor = $case->parentFeature();
            while ($cursor !== null) {
                if ($cursor === $this) {
                    $dependents[] = $case;
                    break;
                }
                $cursor = $cursor->parentFeature();
            }
        }

        return $dependents;
    }

    /**
     * Kategori modul UI untuk pengelompokan fitur di Settings & Central Admin.
     */
    public function moduleGroup(): string
    {
        return match ($this) {
            self::MAX_MONTHLY_REPAIR,
            self::KANBAN_TECHNICIAN,
            self::SKILL_MANAGEMENT => 'repair',

            self::POS,
            self::CLIENT,
            self::PURCHASE_ORDER,
            self::STOCK_TRANSFER,
            self::STOCK_OPNAME => 'retail_inventory',

            self::FINANCE_EXPENSE,
            self::FINANCE_ADVANCE => 'finance',

            self::EMPLOYEE,
            self::ATTENDANCE,
            self::ATTENDANCE_GEOFENCE,
            self::SHIFT_MANAGEMENT,
            self::HOLIDAY,
            self::LEAVE,
            self::PAYROLL => 'hr',

            self::ADVANCED_REPORTS => 'reports',

            self::TENANT,
            self::MAX_USER,
            self::MAX_BRANCH,
            self::MAX_PRODUCT => 'quotas',
        };
    }

    /**
     * Metadata urutan grup modul untuk UI konfigurasi.
     *
     * @return array<string, array{label: string, description: string, icon: string}>
     */
    public static function moduleGroups(): array
    {
        return [
            'repair' => [
                'label' => 'Operasional Servis (Repair)',
                'description' => 'Tiket servis, papan Kanban teknisi, dan spesialisasi skill teknisi.',
                'icon' => 'heroicon-o-wrench-screwdriver',
            ],
            'retail_inventory' => [
                'label' => 'Penjualan Ritel & Inventori',
                'description' => 'Kasir POS, pengadaan barang (PO/GR/Supplier), mutasi antar cabang, dan opname stok.',
                'icon' => 'heroicon-o-shopping-bag',
            ],
            'finance' => [
                'label' => 'Keuangan (Finance)',
                'description' => 'Pencatatan pengeluaran kas hingga pembukuan double-entry & COA.',
                'icon' => 'heroicon-o-banknotes',
            ],
            'hr' => [
                'label' => 'HR Lifecycle',
                'description' => 'Master karyawan, penempatan cabang, absensi, shift kerja, cuti, hari libur, dan payroll.',
                'icon' => 'heroicon-o-users',
            ],
            'reports' => [
                'label' => 'Laporan & Analitik',
                'description' => 'Laporan terpusat beserta fitur cetak dan ekspor CSV.',
                'icon' => 'heroicon-o-chart-bar',
            ],
            'quotas' => [
                'label' => 'Kuota & Limitasi Dasar',
                'description' => 'Batas maksimal akun pengguna, cabang, dan katalog produk sesuai paket.',
                'icon' => 'heroicon-o-adjustments-horizontal',
            ],
        ];
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::TENANT => 'Batas maksimal jumlah bisnis/toko yang dapat dibuat dalam satu akun langganan.',
            self::MAX_USER => 'Batas maksimal akun pengguna (staf/admin/kasir) per toko.',
            self::MAX_BRANCH => 'Batas maksimal cabang toko yang dapat dikelola.',
            self::MAX_PRODUCT => 'Batas maksimal item katalog produk / sparepart yang dapat disimpan.',
            self::MAX_MONTHLY_REPAIR => 'Khusus mode Servis & Reparasi: batas maksimal pembuatan tiket servis per bulan.',
            self::KANBAN_TECHNICIAN => 'Khusus mode Servis & Reparasi: papan Kanban alur pengerjaan teknisi dan QC.',
            self::POS => 'Modul kasir Point of Sale (POS) untuk transaksi penjualan ritel & cetak struk.',
            self::CLIENT => 'Khusus mode Toko Ritel: manajemen daftar pelanggan & pilihan pelanggan di kasir POS. Jika nonaktif, semua transaksi otomatis memakai Pelanggan Umum.',
            self::PURCHASE_ORDER => 'Pengelolaan pembelian ke supplier (PO), penerimaan barang (Goods Receipts), daftar supplier, dan hutang supplier.',
            self::STOCK_TRANSFER => 'Mutasi dan pengiriman stok barang antar cabang.',
            self::STOCK_OPNAME => 'Audit, pencocokan, dan penyesuaian stok fisik gudang/toko.',
            self::FINANCE_EXPENSE => 'Pencatatan pengeluaran kas operasional toko per cabang.',
            self::FINANCE_ADVANCE => 'Akuntansi lanjutan dengan Chart of Accounts (COA) dan jurnal double-entry.',
            self::EMPLOYEE => 'Master data karyawan dan penempatan cabang; menjadi induk untuk seluruh fitur HR Lifecycle.',
            self::ATTENDANCE => 'Absensi masuk/pulang harian, rekap kehadiran, dan pengajuan koreksi absensi.',
            self::LEAVE => 'Pengajuan, persetujuan, dan pelacakan saldo cuti karyawan.',
            self::HOLIDAY => 'Pengaturan kalender hari libur nasional dan operasional toko.',
            self::SHIFT_MANAGEMENT => 'Penjadwalan shift kerja karyawan dan override jadwal harian.',
            self::PAYROLL => 'Perhitungan gaji, komponen kompensasi, dan slip gaji karyawan.',
            self::ATTENDANCE_GEOFENCE => 'Validasi absensi karyawan berbasis lokasi GPS dan radius geofencing cabang.',
            self::SKILL_MANAGEMENT => 'Khusus mode Servis & Reparasi: pencatatan level dan spesialisasi skill teknisi.',
            self::ADVANCED_REPORTS => 'Laporan analitik lanjutan beserta cetak dan ekspor data.',
        };
    }

    /**
     * Get default features with their respective default values
     */
    public static function getDefaults(): array
    {
        $defaults = [];
        foreach (self::cases() as $case) {
            $defaults[$case->value] = $case->getDefaultValue();
        }
        return $defaults;
    }
}
