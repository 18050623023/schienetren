<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Enums\TenantFeature;
use App\Models\Tenant;

/**
 * Mengelola whitelist template landing page publik tenant, normalisasi key template,
 * pengecekan hak akses fitur CUSTOM_LANDING_PAGE, serta resolusi Blade view tema.
 */
class LandingTemplateResolver
{
    public const DEFAULT_TEMPLATE = 'default';

    /**
     * Daftar template landing page tenant yang diizinkan (whitelist).
     * Pilihan disimpan di atribut virtual `landing_template` pada model Tenant (kolom JSON `data`)
     * sehingga hanya dikelola dari Admin Central tanpa migration baru.
     *
     * @var array<string, array{label: string, view: string}>
     */
    public const TEMPLATES = [
        'default' => [
            'label' => 'Default Tenant Template',
            'view' => 'tenant.cms.home',
        ],
        'schienetren' => [
            'label' => 'Schienetren Custom Template',
            'view' => 'tenant.cms.themes.schienetren',
        ],
    ];

    /**
     * Peta Blade view halaman publik CMS (home & sub-halaman seperti portfolio/blog) per template.
     *
     * @var array<string, array<string, string>>
     */
    public const PAGE_VIEWS = [
        'default' => [
            'home' => 'tenant.cms.home',
            'portfolio.index' => 'tenant.cms.portfolio.index',
            'portfolio.show' => 'tenant.cms.portfolio.show',
        ],
        'schienetren' => [
            'home' => 'tenant.cms.themes.schienetren',
            'portfolio.index' => 'tenant.cms.themes.schienetren.portfolio-index',
            'portfolio.show' => 'tenant.cms.themes.schienetren.portfolio-show',
        ],
    ];

    /**
     * Opsi pilihan template untuk form Filament Admin Central.
     *
     * @return array<string, string>
     */
    public static function templateOptions(): array
    {
        return array_map(
            fn (array $meta): string => __($meta['label']),
            self::TEMPLATES
        );
    }

    /**
     * Label tampilan untuk sebuah key template landing page.
     */
    public static function templateLabel(?string $template): string
    {
        $key = self::normalizeTemplate($template);

        return __(self::TEMPLATES[$key]['label']);
    }

    /**
     * Normalisasi key template terhadap whitelist agar nilai tidak valid selalu jatuh ke default.
     */
    public static function normalizeTemplate(?string $template): string
    {
        if (is_string($template) && array_key_exists($template, self::TEMPLATES)) {
            return $template;
        }

        return self::DEFAULT_TEMPLATE;
    }

    /**
     * Cek apakah tenant memiliki hak akses fitur Custom Landing Page.
     */
    public static function canCustomizeLandingPage(?Tenant $tenant = null): bool
    {
        $tenant ??= tenant();
        if (! $tenant) {
            return false;
        }

        return $tenant->hasFeatureCode(TenantFeature::CUSTOM_LANDING_PAGE);
    }

    /**
     * Tentukan nama Blade view landing page untuk tenant aktif (atau tenant yang diberikan).
     * Otomatis fallback ke template default jika fitur CUSTOM_LANDING_PAGE nonaktif atau file view belum tersedia.
     */
    public function resolveView(?Tenant $tenant = null): string
    {
        return $this->resolvePageView('home', $tenant);
    }

    /**
     * Tentukan Blade view untuk halaman CMS tertentu (`home`, `portfolio.index`, `portfolio.show`, dst.)
     * mengikuti template tenant aktif dengan fallback aman ke view `default`.
     */
    public function resolvePageView(string $page, ?Tenant $tenant = null): string
    {
        $tenant ??= tenant();
        $defaultView = self::PAGE_VIEWS[self::DEFAULT_TEMPLATE][$page]
            ?? self::TEMPLATES[self::DEFAULT_TEMPLATE]['view'];

        if (! self::canCustomizeLandingPage($tenant)) {
            return $defaultView;
        }

        $templateKey = self::normalizeTemplate($tenant?->landing_template);
        $viewName = self::PAGE_VIEWS[$templateKey][$page] ?? $defaultView;

        return view()->exists($viewName) ? $viewName : $defaultView;
    }
}
