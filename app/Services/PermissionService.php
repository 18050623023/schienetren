<?php

namespace App\Services;

use App\Enums\TenantFeature;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use ReflectionClass;
use Spatie\Permission\PermissionRegistrar;

class PermissionService
{
    /**
     * Metadata kategori modul untuk pengelompokan Role & Permission pada panel tenant.
     *
     * @return array<string, array{label: string, description: string, icon: string}>
     */
    public function getTenantPermissionGroups(): array
    {
        $featureGroups = TenantFeature::moduleGroups();

        return [
            'repair' => $featureGroups['repair'],
            'retail_inventory' => $featureGroups['retail_inventory'],
            'finance' => $featureGroups['finance'],
            'hr' => $featureGroups['hr'],
            'master_data' => [
                'label' => __('General Master Data'),
                'description' => __('Core reference data such as branches, brands, customers, payment methods, discounts, and taxes.'),
                'icon' => 'heroicon-o-circle-stack',
            ],
            'access_control' => [
                'label' => __('Access Control & Security'),
                'description' => __('Manage user accounts, roles, and tenant panel permissions.'),
                'icon' => 'heroicon-o-shield-check',
            ],
            'other' => [
                'label' => __('Other Modules'),
                'description' => __('Additional resources available in the tenant panel.'),
                'icon' => 'heroicon-o-puzzle-piece',
            ],
        ];
    }

    /**
     * Pemetaan tunggal 45 potongan model (<aksi>:<model>) ke kategori modul & syarat fitur aktif.
     *
     * @return array<string, array{group: string, feature: ?TenantFeature, service_only: bool}>
     */
    public function getTenantSlugModuleMap(): array
    {
        return [
            // Operasional Servis (Repair)
            'repair' => ['group' => 'repair', 'feature' => null, 'service_only' => true],
            'repair_warranty_claim' => ['group' => 'repair', 'feature' => null, 'service_only' => true],
            'repair_invoice' => ['group' => 'repair', 'feature' => null, 'service_only' => true],
            'device_type' => ['group' => 'repair', 'feature' => null, 'service_only' => true],
            'device_model' => ['group' => 'repair', 'feature' => null, 'service_only' => true],
            'skill_employee' => ['group' => 'repair', 'feature' => TenantFeature::SKILL_MANAGEMENT, 'service_only' => true],
            'skill_level' => ['group' => 'repair', 'feature' => TenantFeature::SKILL_MANAGEMENT, 'service_only' => true],
            'skill_specialization' => ['group' => 'repair', 'feature' => TenantFeature::SKILL_MANAGEMENT, 'service_only' => true],

            // Penjualan Ritel & Inventori
            'sale' => ['group' => 'retail_inventory', 'feature' => TenantFeature::POS, 'service_only' => false],
            'purchase_order' => ['group' => 'retail_inventory', 'feature' => TenantFeature::PURCHASE_ORDER, 'service_only' => false],
            'goods_receipts' => ['group' => 'retail_inventory', 'feature' => TenantFeature::PURCHASE_ORDER, 'service_only' => false],
            'supplier' => ['group' => 'retail_inventory', 'feature' => TenantFeature::PURCHASE_ORDER, 'service_only' => false],
            'stock_transfer' => ['group' => 'retail_inventory', 'feature' => TenantFeature::STOCK_TRANSFER, 'service_only' => false],
            'stock_opname' => ['group' => 'retail_inventory', 'feature' => TenantFeature::STOCK_OPNAME, 'service_only' => false],
            'stock' => ['group' => 'retail_inventory', 'feature' => null, 'service_only' => false],
            'stock_movement' => ['group' => 'retail_inventory', 'feature' => null, 'service_only' => false],
            'product' => ['group' => 'retail_inventory', 'feature' => null, 'service_only' => false],
            'category' => ['group' => 'retail_inventory', 'feature' => null, 'service_only' => false],
            'unit' => ['group' => 'retail_inventory', 'feature' => null, 'service_only' => false],

            // Keuangan (Finance)
            'finance_expense' => ['group' => 'finance', 'feature' => TenantFeature::FINANCE_EXPENSE, 'service_only' => false],
            'finance_account' => ['group' => 'finance', 'feature' => TenantFeature::FINANCE_ADVANCE, 'service_only' => false],
            'finance_account_category' => ['group' => 'finance', 'feature' => TenantFeature::FINANCE_ADVANCE, 'service_only' => false],
            'finance_journal' => ['group' => 'finance', 'feature' => TenantFeature::FINANCE_ADVANCE, 'service_only' => false],

            // HR Lifecycle
            'employee' => ['group' => 'hr', 'feature' => TenantFeature::EMPLOYEE, 'service_only' => false],
            'employee_assignment' => ['group' => 'hr', 'feature' => TenantFeature::EMPLOYEE, 'service_only' => false],
            'attendance' => ['group' => 'hr', 'feature' => TenantFeature::ATTENDANCE, 'service_only' => false],
            'attendance_correction' => ['group' => 'hr', 'feature' => TenantFeature::ATTENDANCE, 'service_only' => false],
            'work_shift' => ['group' => 'hr', 'feature' => TenantFeature::SHIFT_MANAGEMENT, 'service_only' => false],
            'work_schedule' => ['group' => 'hr', 'feature' => TenantFeature::SHIFT_MANAGEMENT, 'service_only' => false],
            'work_schedule_override' => ['group' => 'hr', 'feature' => TenantFeature::SHIFT_MANAGEMENT, 'service_only' => false],
            'holiday' => ['group' => 'hr', 'feature' => TenantFeature::HOLIDAY, 'service_only' => false],
            'leave_request' => ['group' => 'hr', 'feature' => TenantFeature::LEAVE, 'service_only' => false],
            'leave_type' => ['group' => 'hr', 'feature' => TenantFeature::LEAVE, 'service_only' => false],
            'hr_payroll' => ['group' => 'hr', 'feature' => TenantFeature::PAYROLL, 'service_only' => false],
            'compensation_package' => ['group' => 'hr', 'feature' => TenantFeature::PAYROLL, 'service_only' => false],
            'compensation_component' => ['group' => 'hr', 'feature' => TenantFeature::PAYROLL, 'service_only' => false],

            // Master Data Umum
            'branch' => ['group' => 'master_data', 'feature' => TenantFeature::MAX_BRANCH, 'service_only' => false],
            'brand' => ['group' => 'master_data', 'feature' => null, 'service_only' => false],
            'client' => ['group' => 'master_data', 'feature' => TenantFeature::CLIENT, 'service_only' => false],
            'discount' => ['group' => 'master_data', 'feature' => null, 'service_only' => false],
            'payment_method' => ['group' => 'master_data', 'feature' => null, 'service_only' => false],
            'tax' => ['group' => 'master_data', 'feature' => null, 'service_only' => false],

            // Hak Akses & Keamanan
            'user' => ['group' => 'access_control', 'feature' => null, 'service_only' => false],
            'role' => ['group' => 'access_control', 'feature' => null, 'service_only' => false],
            'permission' => ['group' => 'access_control', 'feature' => null, 'service_only' => false],
        ];
    }

    public function extractSlugFromPermissionName(string $permissionName): string
    {
        return str_contains($permissionName, ':')
            ? explode(':', $permissionName, 2)[1]
            : $permissionName;
    }

    public function getModuleGroupForPermissionSlug(string $slug): string
    {
        return $this->getTenantSlugModuleMap()[$slug]['group'] ?? 'other';
    }

    public function getModuleLabelForPermissionSlug(string $slug): string
    {
        $groupKey = $this->getModuleGroupForPermissionSlug($slug);
        return $this->getTenantPermissionGroups()[$groupKey]['label'] ?? 'Modul Lainnya';
    }

    public function isPermissionSlugEnabledForTenant(string $slug): bool
    {
        if (! function_exists('tenant') || ! tenant()) {
            return true;
        }

        $rule = $this->getTenantSlugModuleMap()[$slug] ?? null;
        if ($rule === null) {
            return true;
        }

        if ($rule['service_only'] && ! tenant_has_service_module()) {
            return false;
        }

        if ($rule['feature'] !== null && ! tenant()->hasFeatureCode($rule['feature'])) {
            return false;
        }

        return true;
    }

    public function isPermissionNameEnabledForTenant(string $permissionName): bool
    {
        return $this->isPermissionSlugEnabledForTenant(
            $this->extractSlugFromPermissionName($permissionName)
        );
    }

    /**
     * Daftar slug model yang sedang aktif untuk tenant saat ini.
     *
     * @return list<string>
     */
    public function getActivePermissionSlugsForTenant(string $permissionModelClass = \App\Models\Tenant\Permission::class): array
    {
        $dbSlugs = $permissionModelClass::query()
            ->pluck('name')
            ->map(fn (string $name) => $this->extractSlugFromPermissionName($name))
            ->unique()
            ->values()
            ->all();

        return array_values(array_filter(
            $dbSlugs,
            fn (string $slug) => $this->isPermissionSlugEnabledForTenant($slug)
        ));
    }

    /**
     * Daftar opsi filter kategori modul yang memiliki minimal 1 slug aktif di tenant.
     *
     * @return array<string, string>
     */
    public function getActiveModuleGroupOptionsForTenant(string $permissionModelClass = \App\Models\Tenant\Permission::class): array
    {
        $activeSlugs = $this->getActivePermissionSlugsForTenant($permissionModelClass);
        $activeGroupKeys = array_unique(array_map(
            fn (string $slug) => $this->getModuleGroupForPermissionSlug($slug),
            $activeSlugs
        ));

        $options = [];
        foreach ($this->getTenantPermissionGroups() as $groupKey => $meta) {
            if (in_array($groupKey, $activeGroupKeys, true)) {
                $options[$groupKey] = $meta['label'];
            }
        }

        return $options;
    }

    /**
     * Daftar slug aktif di dalam kategori modul tertentu.
     *
     * @return list<string>
     */
    public function getActiveSlugsInModuleGroup(string $groupKey, string $permissionModelClass = \App\Models\Tenant\Permission::class): array
    {
        return array_values(array_filter(
            $this->getActivePermissionSlugsForTenant($permissionModelClass),
            fn (string $slug) => $this->getModuleGroupForPermissionSlug($slug) === $groupKey
        ));
    }

    /**
     * Daftar label kategori modul aktif yang tercakup oleh sekumpulan nama permission.
     *
     * @param iterable<string> $permissionNames
     * @return list<string>
     */
    public function getModuleLabelsForPermissions(iterable $permissionNames): array
    {
        $groupKeys = [];
        foreach ($permissionNames as $name) {
            $slug = $this->extractSlugFromPermissionName((string) $name);
            if (! $this->isPermissionSlugEnabledForTenant($slug)) {
                continue;
            }
            $groupKeys[$this->getModuleGroupForPermissionSlug($slug)] = true;
        }

        $labels = [];
        foreach ($this->getTenantPermissionGroups() as $groupKey => $meta) {
            if (isset($groupKeys[$groupKey])) {
                $labels[] = $meta['label'];
            }
        }

        return $labels;
    }

    /**
     * Generate dynamic permission schema for Role forms.
     */
    public function getDynamicPermissionSchema(string $panelId, string $permissionModelClass): array
    {
        $panel = Filament::getPanel($panelId);
        $resources = $panel->getResources();

        if ($panelId !== 'tenant') {
            $sections = [];

            foreach ($resources as $resource) {
                $model = $this->resolveResourceModel($resource);
                if (! $model) {
                    continue;
                }

                $modelName = Str::snake(class_basename($model));
                $permissions = $permissionModelClass::query()
                    ->where('name', 'like', "%:$modelName")
                    ->pluck('name', 'name')
                    ->toArray();

                if (empty($permissions)) {
                    continue;
                }

                $sections[] = Section::make(class_basename($resource))
                    ->schema([
                        CheckboxList::make("permissions.$modelName")
                            ->options($permissions)
                            ->columns(2)
                            ->bulkToggleable(),
                    ])
                    ->collapsible()
                    ->collapsed();
            }

            return $sections;
        }

        // Panel Tenant: filter berdasarkan modul aktif & kelompokkan per kategori modul
        $allPermissions = $permissionModelClass::query()->pluck('name')->all();
        $permissionsBySlug = [];
        foreach ($allPermissions as $permName) {
            $slug = $this->extractSlugFromPermissionName($permName);
            $permissionsBySlug[$slug][$permName] = $permName;
        }

        $resourcesByGroup = [];
        foreach ($resources as $resource) {
            $model = $this->resolveResourceModel($resource);
            if (! $model) {
                continue;
            }

            $modelName = Str::snake(class_basename($model));
            if (! $this->isPermissionSlugEnabledForTenant($modelName)) {
                continue;
            }

            $permissions = $permissionsBySlug[$modelName] ?? [];
            if (empty($permissions)) {
                continue;
            }

            $groupKey = $this->getModuleGroupForPermissionSlug($modelName);
            $resourcesByGroup[$groupKey][] = [
                'resource_label' => class_basename($resource),
                'slug' => $modelName,
                'permissions' => $permissions,
            ];
        }

        $moduleSections = [];
        foreach ($this->getTenantPermissionGroups() as $groupKey => $meta) {
            $items = $resourcesByGroup[$groupKey] ?? [];
            if (empty($items)) {
                continue;
            }

            usort($items, fn (array $a, array $b) => strcmp($a['resource_label'], $b['resource_label']));

            $resourceSections = [];
            $groupPermissionMap = [];

            foreach ($items as $item) {
                $slug = $item['slug'];
                $groupPermissionMap[$slug] = array_values($item['permissions']);

                $resourceSections[] = Section::make($item['resource_label'])
                    ->schema([
                        CheckboxList::make("permissions.{$slug}")
                            ->hiddenLabel()
                            ->options($item['permissions'])
                            ->columns(2)
                            ->bulkToggleable(),
                    ])
                    ->collapsible()
                    ->collapsed();
            }

            $moduleSections[] = Section::make($meta['label'])
                ->description($meta['description'])
                ->icon($meta['icon'])
                ->columnSpanFull()
                ->compact()
                ->collapsible()
                ->headerActions([
                    Action::make('selectModule_'.$groupKey)
                        ->label(__('Select Module'))
                        ->icon('heroicon-o-check-circle')
                        ->size('xs')
                        ->action(function (Set $set) use ($groupPermissionMap): void {
                            foreach ($groupPermissionMap as $slug => $perms) {
                                $set("permissions.{$slug}", $perms);
                            }
                        }),
                    Action::make('selectViewModule_'.$groupKey)
                        ->label(__('View Module'))
                        ->icon('heroicon-o-eye')
                        ->size('xs')
                        ->color('info')
                        ->action(function (Set $set) use ($groupPermissionMap): void {
                            foreach ($groupPermissionMap as $slug => $perms) {
                                $viewPerms = array_values(array_filter(
                                    $perms,
                                    fn (string $p) => str_starts_with($p, 'view')
                                ));
                                $set("permissions.{$slug}", $viewPerms);
                            }
                        }),
                    Action::make('deselectModule_'.$groupKey)
                        ->label(__('Clear'))
                        ->icon('heroicon-o-x-circle')
                        ->size('xs')
                        ->color('danger')
                        ->action(function (Set $set) use ($groupPermissionMap): void {
                            foreach (array_keys($groupPermissionMap) as $slug) {
                                $set("permissions.{$slug}", []);
                            }
                        }),
                ])
                ->columns(2)
                ->schema($resourceSections);
        }

        return $moduleSections;
    }

    protected function resolveResourceModel(string $resource): ?string
    {
        if (method_exists($resource, 'getModel')) {
            return $resource::getModel();
        }

        try {
            $reflection = new ReflectionClass($resource);
            return $reflection->getStaticPropertyValue('model');
        } catch (\ReflectionException) {
            return null;
        }
    }

    /**
     * Sinkronkan permission role secara non-destruktif:
     * permission milik modul yang sedang OFF tetap dipertahankan agar tidak hilang
     * saat modul dinyalakan kembali.
     */
    public function syncRolePermissionsForTenant($role, array $formPermissions, bool $preserveInactive = true): void
    {
        $preservedHidden = [];
        if ($preserveInactive) {
            $preservedHidden = $role->permissions()
                ->pluck('name')
                ->filter(fn (string $name) => ! $this->isPermissionNameEnabledForTenant($name))
                ->values()
                ->all();
        }

        $selectedActive = collect($formPermissions)
            ->flatten()
            ->filter(fn ($name) => is_string($name) && $name !== '' && $this->isPermissionNameEnabledForTenant($name))
            ->values()
            ->all();

        $merged = array_values(array_unique(array_merge($preservedHidden, $selectedActive)));
        $role->syncPermissions($merged);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Sync permissions to database and assign to role.
     */
    public function syncPermissions(Command $command, string $modelName, string $permissionModelClass, string $roleModelClass, string $roleName, string $guardName): void
    {
        $permissionSlug = Str::snake(class_basename($modelName));
        $actions = config('custom.policies.methods', ['viewAny', 'view', 'create', 'update', 'delete']);

        foreach ($actions as $action) {
            $permissionName = "{$action}:{$permissionSlug}";

            if (!$permissionModelClass::where('name', $permissionName)->exists()) {
                $permissionModelClass::firstOrCreate([
                    'name' => $permissionName,
                    'guard_name' => $guardName,
                ]);
                $command->line("   - Created Permission: {$permissionName}");
            } else {
                $command->warn("   - Permission {$permissionName} already exists.");
            }

            // Ensure the role gets the permission even if the permission already existed.
            if (class_exists($roleModelClass)) {
                $role = $roleModelClass::findByName($roleName, $guardName);
                if ($role) {
                    if (!$role->hasPermissionTo($permissionName)) {
                        $role->givePermissionTo($permissionName);
                        $command->info("   - Assigned permission {$permissionName} to {$roleName}.");
                    }
                }
            }
        }
    }

    /**
     * Sinkronisasi seluruh permission resource Filament pada panel tertentu ke role target
     * tanpa membutuhkan Console Command interaktif.
     *
     * @return list<string>
     */
    public function syncPanelPermissions(
        string $panelId,
        string $permissionModelClass,
        string $roleModelClass,
        string $roleName,
        string $guardName
    ): array {
        $panel = Filament::getPanel($panelId);
        $actions = config('custom.policies.methods', ['viewAny', 'view', 'create', 'update', 'delete']);
        $role = $roleModelClass::where('name', $roleName)
            ->where('guard_name', $guardName)
            ->first();

        $permissionNames = [];

        foreach ($panel->getResources() as $resource) {
            $model = null;

            if (method_exists($resource, 'getModel')) {
                $model = $resource::getModel();
            } else {
                try {
                    $reflection = new ReflectionClass($resource);
                    $model = $reflection->getStaticPropertyValue('model');
                } catch (\ReflectionException $e) {
                    continue;
                }
            }

            if (! $model) {
                continue;
            }

            $permissionSlug = Str::snake(class_basename($model));

            foreach ($actions as $action) {
                $permissionName = "{$action}:{$permissionSlug}";
                $permissionModelClass::firstOrCreate([
                    'name' => $permissionName,
                    'guard_name' => $guardName,
                ]);
                $permissionNames[] = $permissionName;
            }
        }

        $permissionNames = array_values(array_unique($permissionNames));

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        if ($role && $permissionNames !== []) {
            $role->givePermissionTo($permissionNames);
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }

        return $permissionNames;
    }

    /**
     * Generate Policy File.
     */
    public function generatePolicyFile(Command $command, string $model, string $modelName, string $namespace, string $userModel, string $directory): bool
    {
        $actions = config('custom.policies.methods', ['viewAny', 'view', 'create', 'update', 'delete']);
        $modelVar = Str::snake(class_basename($modelName));
        $policyName = "{$modelName}Policy";
        $policyPath = rtrim($directory, '/') . "/{$policyName}.php";

        $stubPath = base_path('stubs/filament-policy.stub');
        $multiParam = base_path('stubs/MultiParamMethod.stub');
        $singleParam = base_path('stubs/SingleParamMethod.stub');

        $methods = '';
        $singleParamMethods = config('custom.policies.single_parameter_methods', ['view', 'update', 'delete', 'restore', 'forceDelete']);

        foreach ($actions as $action) {
            $needsModelInstance = in_array($action, $singleParamMethods);

            if ($needsModelInstance) {
                $stubSingle = File::get($singleParam);
                $methods .= str_replace(
                    ['{{ methodName }}', '{{ permission }}'],
                    [$action, $action . ':' . $modelVar],
                    $stubSingle
                );
            } else {
                $stubMulti = File::get($multiParam);
                $methods .= str_replace(
                    ['{{ methodName }}', '{{ permission }}', '{{ model_name }}', '{{ model_variable }}'],
                    [$action, $action . ':' . $modelVar, $modelName, $modelVar],
                    $stubMulti
                );
            }
        }

        $stub = File::get($stubPath);

        $content = str_replace(
            ['{{ NAMESPACE }}', '{{ MODEL_USER }}', '{{ MODEL_NAMESPACE }}', '{{ MODEL_NAME }}', '{{ POLICY_METHODS }}'],
            [$namespace, $userModel, $model, $modelName, $methods],
            $stub
        );

        if (!File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        if (!File::exists($policyPath)) {
            File::put($policyPath, $content);
            $command->info("   - Created Policy {$policyName} at: {$policyPath}");
            return true;
        } else {
            $command->warn("   - Policy {$policyName} already exists. Skipping file creation.");
            return false;
        }
    }
}
