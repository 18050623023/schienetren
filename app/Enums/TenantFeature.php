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
    case PURCHASE_ORDER = 'purchase_order';
    case STOCK_TRANSFER = 'stock_transfer';
    case STOCK_OPNAME = 'stock_opname';

    // Keuangan & Akuntansi (Type: boolean)
    case FINANCE_ADVANCE = 'finance_advance';

    // SDM & Payroll (Type: boolean)
    case LEAVE = 'leave';
    case HOLIDAY = 'holiday';
    case SHIFT_MANAGEMENT = 'shift_management';
    case PAYROLL = 'payroll';
    case ATTENDANCE_GEOFENCE = 'attendance_geofence';
    case SKILL_MANAGEMENT = 'skill_management';

    // Laporan & Analitik (Type: boolean)
    case ADVANCED_REPORTS = 'advanced_reports';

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

        return $labels[$this->value] ?? match ($this) {
            self::TENANT => 'Maksimal Bisnis Tenant',
            self::MAX_USER => 'Maksimal Pengguna',
            self::MAX_BRANCH => 'Maksimal Cabang',
            self::MAX_PRODUCT => 'Maksimal Katalog Produk',
            self::MAX_MONTHLY_REPAIR => 'Maksimal Servis per Bulan',
            self::KANBAN_TECHNICIAN => 'Papan Kanban Teknisi',
            self::POS => 'Kasir Penjualan Ritel (POS)',
            self::PURCHASE_ORDER => 'Purchase Order & Pengadaan',
            self::STOCK_TRANSFER => 'Mutasi Stok Antar Cabang',
            self::STOCK_OPNAME => 'Audit & Penyesuaian Stok (Opname)',
            self::FINANCE_ADVANCE => 'Keuangan Lanjutan (Double-Entry & Jurnal)',
            self::LEAVE => 'Manajemen Cuti',
            self::HOLIDAY => 'Hari Libur Nasional',
            self::SHIFT_MANAGEMENT => 'Manajemen Shift Kerja',
            self::PAYROLL => 'Penggajian & Kompensasi (Payroll)',
            self::ATTENDANCE_GEOFENCE => 'Absensi Geofencing (GPS)',
            self::SKILL_MANAGEMENT => 'Manajemen Skill Teknisi',
            self::ADVANCED_REPORTS => 'Laporan Lanjutan & Ekspor',
        };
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
            self::PURCHASE_ORDER => 'Pengelolaan pembelian ke supplier (PO), penerimaan barang, dan hutang supplier.',
            self::STOCK_TRANSFER => 'Mutasi dan pengiriman stok barang antar cabang.',
            self::STOCK_OPNAME => 'Audit, pencocokan, dan penyesuaian stok fisik gudang/toko.',
            self::FINANCE_ADVANCE => 'Akuntansi lanjutan dengan Chart of Accounts (COA) dan jurnal double-entry.',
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
