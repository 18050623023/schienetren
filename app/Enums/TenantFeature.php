<?php

namespace App\Enums;

use App\Models\Feature;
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
    case DATA_IMPORT = 'data_import';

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

    // Storefront & Branding (Type: boolean)
    case CUSTOM_LANDING_PAGE = 'custom_landing_page';
    case CMS_PORTFOLIO = 'cms_portfolio';

    public function defaultLabel(): string
    {
        return match ($this) {
            self::TENANT => __('Max Tenant Businesses'),
            self::MAX_USER => __('Max Users'),
            self::MAX_BRANCH => __('Max Branches'),
            self::MAX_PRODUCT => __('Max Product Catalog'),
            self::MAX_MONTHLY_REPAIR => __('Max Monthly Repairs'),
            self::KANBAN_TECHNICIAN => __('Technician Kanban Board'),
            self::POS => __('Retail POS Cashier'),
            self::CLIENT => __('Customer Management (CRM)'),
            self::PURCHASE_ORDER => __('Purchasing & Goods Receiving (PO, GR, Suppliers)'),
            self::STOCK_TRANSFER => __('Inter-Branch Stock Transfers'),
            self::STOCK_OPNAME => __('Stock Audit & Adjustment (Opname)'),
            self::DATA_IMPORT => __('Data Import (CSV / XLSX)'),
            self::FINANCE_EXPENSE => __('Cash Expense Tracking'),
            self::FINANCE_ADVANCE => __('Advanced Finance (Double-Entry & Journals)'),
            self::EMPLOYEE => __('Employee Data & Assignments'),
            self::ATTENDANCE => __('Attendance & Corrections'),
            self::LEAVE => __('Leave Management'),
            self::HOLIDAY => __('National Holidays'),
            self::SHIFT_MANAGEMENT => __('Work Shift Management'),
            self::PAYROLL => __('Payroll & Compensation'),
            self::ATTENDANCE_GEOFENCE => __('Geofencing Attendance (GPS)'),
            self::SKILL_MANAGEMENT => __('Technician Skill Management'),
            self::ADVANCED_REPORTS => __('Advanced Reports & Export'),
            self::CUSTOM_LANDING_PAGE => __('Custom Landing Page'),
            self::CMS_PORTFOLIO => __('Website Portfolio & Showcase'),
        };
    }

    public function getLabel(): ?string
    {
        static $labels = null;
        if ($labels === null) {
            try {
                $labels = Feature::pluck('name', 'code')->toArray();
            } catch (\Throwable $e) {
                $labels = [];
            }
        }

        return isset($labels[$this->value]) ? __($labels[$this->value]) : $this->defaultLabel();
    }

    public function getType(): string
    {
        static $types = null;
        if ($types === null) {
            try {
                $types = Feature::pluck('type', 'code')->toArray();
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
            self::STOCK_OPNAME,
            self::DATA_IMPORT => 'retail_inventory',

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

            self::CUSTOM_LANDING_PAGE,
            self::CMS_PORTFOLIO => 'storefront',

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
                'label' => 'Service Operations (Repair)',
                'description' => 'Repair tickets, technician Kanban board, and technician skill specializations.',
                'icon' => 'heroicon-o-wrench-screwdriver',
            ],
            'retail_inventory' => [
                'label' => 'Retail Sales & Inventory',
                'description' => 'POS cashier, purchasing (PO/GR/Suppliers), inter-branch transfers, and stock opname.',
                'icon' => 'heroicon-o-shopping-bag',
            ],
            'finance' => [
                'label' => 'Finance',
                'description' => 'Cash expense tracking through double-entry bookkeeping & Chart of Accounts.',
                'icon' => 'heroicon-o-banknotes',
            ],
            'hr' => [
                'label' => 'HR Lifecycle',
                'description' => 'Employee directory, branch assignments, attendance, work shifts, leave, holidays, and payroll.',
                'icon' => 'heroicon-o-users',
            ],
            'reports' => [
                'label' => 'Reports & Analytics',
                'description' => 'Centralized reports with print and CSV export capabilities.',
                'icon' => 'heroicon-o-chart-bar',
            ],
            'storefront' => [
                'label' => 'Storefront & Branding',
                'description' => 'Custom public landing page design, branding assets, official channels, testimonials, and FAQ.',
                'icon' => 'heroicon-o-globe-alt',
            ],
            'quotas' => [
                'label' => 'Basic Quotas & Limits',
                'description' => 'Maximum user accounts, branches, and product catalog limits according to your plan.',
                'icon' => 'heroicon-o-adjustments-horizontal',
            ],
        ];
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::TENANT => __('Maximum number of businesses/stores that can be created under one subscription account.'),
            self::MAX_USER => __('Maximum number of user accounts (staff/admin/cashier) per store.'),
            self::MAX_BRANCH => __('Maximum number of store branches that can be managed.'),
            self::MAX_PRODUCT => __('Maximum number of product / spare part catalog items that can be stored.'),
            self::MAX_MONTHLY_REPAIR => __('Service & Repair mode only: maximum number of repair tickets created per month.'),
            self::KANBAN_TECHNICIAN => __('Service & Repair mode only: Kanban board for technician workflow and QC.'),
            self::POS => __('Point of Sale (POS) cashier module for retail sales transactions & receipt printing.'),
            self::CLIENT => __('Retail Store mode only: customer list management & customer selection in POS cashier. When disabled, all transactions automatically use Walk-in Customer.'),
            self::PURCHASE_ORDER => __('Manage supplier purchasing (PO), Goods Receipts (GR), supplier directory, and supplier payables.'),
            self::STOCK_TRANSFER => __('Inter-branch stock transfers and shipments.'),
            self::STOCK_OPNAME => __('Warehouse/store physical stock audit, reconciliation, and adjustment.'),
            self::DATA_IMPORT => __('Bulk import product catalog, opening stock, and serial numbers via CSV or XLSX spreadsheets.'),
            self::FINANCE_EXPENSE => __('Record operational cash expenses per store branch.'),
            self::FINANCE_ADVANCE => __('Advanced accounting with Chart of Accounts (COA) and double-entry journals.'),
            self::EMPLOYEE => __('Employee master data and branch assignments; acts as the parent for all HR Lifecycle features.'),
            self::ATTENDANCE => __('Daily clock-in/clock-out attendance, attendance recaps, and attendance correction requests.'),
            self::LEAVE => __('Employee leave requests, approvals, and leave balance tracking.'),
            self::HOLIDAY => __('National holiday and store operational holiday calendar configuration.'),
            self::SHIFT_MANAGEMENT => __('Employee work shift scheduling and daily schedule overrides.'),
            self::PAYROLL => __('Salary calculations, compensation components, and employee payslips.'),
            self::ATTENDANCE_GEOFENCE => __('Employee attendance validation based on GPS location and branch geofence radius.'),
            self::SKILL_MANAGEMENT => __('Service & Repair mode only: technician skill levels and specialization tracking.'),
            self::ADVANCED_REPORTS => __('Advanced analytical reports with print and data export capabilities.'),
            self::CUSTOM_LANDING_PAGE => __('Unlock custom landing page templates, Website & CMS Landing Page editor, and branch map coordinates.'),
            self::CMS_PORTFOLIO => __('Publish and showcase project or service portfolios on your public website with category filtering and photo galleries.'),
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
