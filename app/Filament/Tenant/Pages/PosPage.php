<?php

namespace App\Filament\Tenant\Pages;

use App\Enums\TenantFeature;
use App\Models\Tenant\Branch;
use App\Models\Tenant\Client;
use App\Models\Tenant\Discount;
use App\Models\Tenant\PaymentMethod;
use App\Models\Tenant\ProductSerial;
use App\Models\Tenant\ProductVariant;
use App\Models\Tenant\Stock;
use App\Models\Tenant\Tax;
use App\Services\Pos\PosCheckoutService;
use App\Services\TimeConversionService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class PosPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static ?string $navigationLabel = 'Point of Sale (POS)';

    protected static ?string $slug = 'pos';

    protected static string|UnitEnum|null $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.tenant.pages.pos-page';

    public function getTitle(): string
    {
        return __('Point of Sale (POS)');
    }

    public function getHeading(): string
    {
        return '';
    }

    // State
    public ?int $branchId = null;

    public string $search = '';

    public ?int $selectedCategoryId = null;

    public ?int $selectedClientId = null;

    // Cart: array of items
    public array $cart = [];

    // Global adjustments ('' = none, 'manual' = input manual, numeric string = ID master)
    public string $discountSelection = '';

    public string $discountType = 'fixed'; // 'fixed' | 'percentage' (untuk mode manual)

    public float $discountValue = 0;

    public string $taxSelection = '';

    public float $taxAmount = 0; // untuk mode manual

    // Checkout modal
    public bool $showPaymentModal = false;

    public ?int $paymentMethodId = null;

    public float $paidAmount = 0;

    public string $notes = '';

    // Success / Print modal
    public bool $showSuccessModal = false;

    public ?int $lastSaleId = null;

    public ?string $lastInvoiceNumber = null;

    public float $lastGrandTotal = 0;

    public float $lastChangeAmount = 0;

    // New Client Quick Add Modal
    public bool $showNewClientModal = false;

    public string $newClientName = '';

    public string $newClientPhone = '';

    /** @var list<string> Daftar peringatan SN kosong/duplikat untuk ditampilkan di modal kasir */
    public array $snWarningItems = [];

    public static function canAccess(): bool
    {
        if (! tenant()->hasFeatureCode(TenantFeature::POS)) {
            return false;
        }

        $user = Auth::user();
        if (! $user) {
            return false;
        }

        $bypassRoles = settingTenant('tenant_bypass_roles', ['super_admin', 'owner', 'admin']);

        return $user->hasRole($bypassRoles)
            || $user->hasRole(['kasir', 'cashier', 'customer_service', 'cs', 'manager'])
            || $user->can('create:sale')
            || $user->can('access_pos');
    }

    public function mount(): void
    {
        $this->branchId = session('current_branch_id') ?: Branch::first()?->id;

        // Default payment method
        $defaultMethod = PaymentMethod::where('is_active', true)->first();
        if ($defaultMethod) {
            $this->paymentMethodId = $defaultMethod->id;
        }

        $this->applyDefaultTaxSelection();
    }

    protected function applyDefaultTaxSelection(): void
    {
        $defaultTaxId = settingTenant('pos_default_tax_id');
        if ($defaultTaxId && Tax::active()->whereKey((int) $defaultTaxId)->exists()) {
            $this->taxSelection = (string) ((int) $defaultTaxId);
            $this->taxAmount = 0;
        } else {
            $this->taxSelection = '';
            $this->taxAmount = 0;
        }
    }

    public function updatedDiscountSelection(): void
    {
        if ($this->discountSelection !== 'manual') {
            $this->discountValue = 0;
        }
    }

    public function updatedTaxSelection(): void
    {
        if ($this->taxSelection !== 'manual') {
            $this->taxAmount = 0;
        }
    }

    public function updatedBranchId(): void
    {
        $this->clearCart();
    }

    public function updatedSearch(): void
    {
        $query = trim($this->search);
        if (empty($query)) {
            return;
        }

        // 1. Cek apakah ini Barcode Serial Number yang unik
        $serial = ProductSerial::where('branch_id', $this->branchId)
            ->where('serial_number', $query)
            ->where('status', 'available')
            ->first();

        if ($serial) {
            foreach ($this->cart as $line) {
                if (in_array($serial->id, $line['selected_serials'] ?? [])) {
                    Notification::make()
                        ->title(__("Serial number ':serial' is already in the cart", ['serial' => $serial->serial_number]))
                        ->warning()
                        ->send();
                    $this->search = '';

                    return;
                }
            }

            $this->addToCart($serial->product_variant_id, 1, $serial->id);
            $this->search = '';
            Notification::make()
                ->title(__('Serialized product added to cart'))
                ->success()
                ->send();

            return;
        }

        // 2. Cek apakah ini Barcode/SKU Varian tepat
        $variant = ProductVariant::where('sku', $query)->first();
        if ($variant) {
            $this->addToCart($variant->id, 1);
            $this->search = '';
            Notification::make()
                ->title(__('SKU product added to cart'))
                ->success()
                ->send();
        }
    }

    public function selectCategory(?int $categoryId): void
    {
        $this->selectedCategoryId = ($this->selectedCategoryId === $categoryId) ? null : $categoryId;
    }

    public function getAvailableProductsProperty()
    {
        if (! $this->branchId) {
            return collect();
        }

        $query = ProductVariant::query()
            ->with(['product.brand', 'product.categories', 'stocks' => function ($q) {
                $q->where('branch_id', $this->branchId);
            }])
            ->whereHas('product', function ($q) {
                $q->whereNull('deleted_at')
                    ->where('type', 'product');
            });

        if ($this->selectedCategoryId) {
            $query->whereHas('product.categories', function ($q) {
                $q->where('categories.id', $this->selectedCategoryId);
            });
        }

        if (! empty($this->search)) {
            $term = '%'.trim($this->search).'%';
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhere('sku', 'like', $term)
                    ->orWhereHas('product', function ($pq) use ($term) {
                        $pq->where('name', 'like', $term)
                            ->orWhere('code', 'like', $term)
                            ->orWhereHas('brand', fn ($bq) => $bq->where('name', 'like', $term));
                    });
            });
        }

        return $query->take(30)->get()->map(function ($variant) {
            $branchStock = $variant->stocks->firstWhere('branch_id', $this->branchId);
            $variant->current_branch_stock = $branchStock ? (int) $branchStock->stock : 0;

            return $variant;
        });
    }

    public function addToCart(int $variantId, int $qty = 1, ?int $serialId = null): void
    {
        if (! $this->branchId) {
            Notification::make()->title(__('Please select a branch first'))->warning()->send();

            return;
        }

        $variant = ProductVariant::with(['product.brand'])->findOrFail($variantId);
        if ($variant->product?->type !== 'product') {
            Notification::make()->title(__('Service-type products cannot be sold in POS cashier'))->warning()->send();

            return;
        }
        $stockModel = Stock::where('branch_id', $this->branchId)
            ->where('product_variant_id', $variantId)
            ->first();

        $currentStock = $stockModel ? (int) $stockModel->stock : 0;
        $hasSerial = (bool) ($variant->product?->has_sn ?? false);

        // Hitung total kuantitas varian ini yang sudah ada di keranjang (baik di baris yang sama maupun baris terpisah)
        $currentCartQty = 0;
        $existingIndex = null;
        foreach ($this->cart as $idx => $line) {
            if ($line['variant_id'] === $variantId) {
                $currentCartQty += $line['qty'];
                if (! $hasSerial && $existingIndex === null) {
                    $existingIndex = $idx;
                }
            }
        }

        $effectiveAddQty = $hasSerial ? 1 : $qty;
        $newTotalQty = $currentCartQty + $effectiveAddQty;

        if ($newTotalQty > $currentStock) {
            Notification::make()
                ->title(__('Insufficient stock. Remaining stock in branch: :stock', ['stock' => $currentStock]))
                ->danger()
                ->send();

            return;
        }

        $availableSerials = [];
        if ($hasSerial) {
            $availableSerials = ProductSerial::where('branch_id', $this->branchId)
                ->where('product_variant_id', $variantId)
                ->where('status', 'available')
                ->pluck('serial_number', 'id')
                ->toArray();
        }

        // Jika bukan produk serial dan sudah ada di keranjang, gabungkan (update baris yang sudah ada)
        if (! $hasSerial && $existingIndex !== null) {
            $lineQty = $this->cart[$existingIndex]['qty'] + $qty;
            $this->cart[$existingIndex]['qty'] = $lineQty;
            $this->cart[$existingIndex]['subtotal'] = ($this->cart[$existingIndex]['unit_price'] * $lineQty) - $this->cart[$existingIndex]['discount_amount'];
            if ($serialId && ! in_array($serialId, $this->cart[$existingIndex]['selected_serials'])) {
                $this->cart[$existingIndex]['selected_serials'][] = $serialId;
            }
        } else {
            // Jika produk serial (has_sn = true), SELALU buat baris baru di keranjang (menumpuk) dengan qty = 1
            $unitPrice = (float) $variant->sale_price;
            $brandName = $variant->product?->brand?->name;
            $prodName = $variant->product?->name ?? 'Produk';
            $varName = $variant->name ? " ({$variant->name})" : '';
            $displayName = $brandName ? "{$brandName} - {$prodName}{$varName}" : "{$prodName}{$varName}";

            $this->cart[] = [
                'variant_id' => $variantId,
                'product_id' => $variant->product_id,
                'name' => $displayName,
                'sku' => $variant->sku ?: '-',
                'unit_price' => $unitPrice,
                'qty' => $hasSerial ? 1 : $qty,
                'max_stock' => $currentStock,
                'discount_amount' => 0,
                'subtotal' => $unitPrice * ($hasSerial ? 1 : $qty),
                // Konversi warranty_value + warranty_unit (day/month/year) ke total hari agar konsisten dengan kolom sale_items.warranty_days
                'warranty_days' => TimeConversionService::humanToDay(
                    $variant->product?->warranty_value ?? 0,
                    $variant->product?->warranty_unit ?? 'day',
                ),
                'has_serial' => $hasSerial,
                'available_serials' => $availableSerials,
                'selected_serials' => $serialId ? [$serialId] : [],
            ];
        }
    }

    public function updateQty(int $index, int $qty): void
    {
        if (! isset($this->cart[$index])) {
            return;
        }

        // Produk serial selalu tetap 1 unit per baris
        if (! empty($this->cart[$index]['has_serial'])) {
            return;
        }

        if ($qty <= 0) {
            $this->removeFromCart($index);

            return;
        }

        if ($qty > $this->cart[$index]['max_stock']) {
            Notification::make()
                ->title(__('Maximum stock reached (:max)', ['max' => $this->cart[$index]['max_stock']]))
                ->warning()
                ->send();
            $this->cart[$index]['qty'] = $this->cart[$index]['max_stock'];
        } else {
            $this->cart[$index]['qty'] = $qty;
        }

        $this->cart[$index]['subtotal'] = ($this->cart[$index]['unit_price'] * $this->cart[$index]['qty']) - $this->cart[$index]['discount_amount'];
    }

    public function removeFromCart(int $index): void
    {
        unset($this->cart[$index]);
        $this->cart = array_values($this->cart);
    }

    public function clearCart(): void
    {
        $this->cart = [];
        $this->selectedClientId = null;
        $this->discountSelection = '';
        $this->discountValue = 0;
        $this->applyDefaultTaxSelection();
        $this->paidAmount = 0;
    }

    public function getClientFeatureEnabledProperty(): bool
    {
        return tenant()?->hasFeatureCode(TenantFeature::CLIENT) ?? true;
    }

    public function getDefaultClientLabelProperty(): string
    {
        return trim((string) settingTenant('default_client_name', 'Pelanggan Umum')) ?: 'Pelanggan Umum';
    }

    public function getSelectableClientsProperty()
    {
        return Client::query()
            ->where('name', '!=', $this->defaultClientLabel)
            ->orderBy('name')
            ->get();
    }

    public function getAvailableDiscountsProperty()
    {
        return Discount::available()->orderBy('name')->get();
    }

    public function getAvailableTaxesProperty()
    {
        return Tax::active()->orderBy('name')->get();
    }

    public function getSelectedMasterDiscountProperty(): ?Discount
    {
        if (! ctype_digit($this->discountSelection)) {
            return null;
        }

        return Discount::available()->find((int) $this->discountSelection);
    }

    public function getSelectedMasterTaxProperty(): ?Tax
    {
        if (! ctype_digit($this->taxSelection)) {
            return null;
        }

        return Tax::active()->find((int) $this->taxSelection);
    }

    public function getSubtotalProperty(): float
    {
        return array_sum(array_column($this->cart, 'subtotal'));
    }

    /**
     * @return array{eligible: bool, amount: float, capped: bool, reason: ?string}
     */
    public function getDiscountEvaluationProperty(): array
    {
        $sub = $this->subtotal;

        if ($this->discountSelection === 'manual') {
            $val = max(0, (float) $this->discountValue);
            $amount = $this->discountType === 'percentage'
                ? min($sub, round($sub * ($val / 100), 2))
                : min($sub, $val);

            return [
                'eligible' => true,
                'amount' => $amount,
                'capped' => false,
                'reason' => null,
            ];
        }

        $master = $this->selectedMasterDiscount;
        if ($master) {
            return $master->calculateForSubtotal($sub);
        }

        return [
            'eligible' => true,
            'amount' => 0.0,
            'capped' => false,
            'reason' => null,
        ];
    }

    public function getDiscountAmountProperty(): float
    {
        return $this->discountEvaluation['amount'];
    }

    public function getComputedTaxAmountProperty(): float
    {
        if ($this->taxSelection === 'manual') {
            return max(0, (float) $this->taxAmount);
        }

        $masterTax = $this->selectedMasterTax;
        if ($masterTax) {
            $taxable = max(0, $this->subtotal - $this->discountAmount);

            return $masterTax->calculateForAmount($taxable);
        }

        return 0.0;
    }

    public function getGrandTotalProperty(): float
    {
        return max(0, ($this->subtotal - $this->discountAmount) + $this->computedTaxAmount);
    }

    public function getChangeAmountProperty(): float
    {
        return max(0, $this->paidAmount - $this->grandTotal);
    }

    protected function validateCartSerials(): bool
    {
        $usedSerials = [];
        $issues = [];

        foreach ($this->cart as $line) {
            if (empty($line['has_serial'])) {
                continue;
            }

            $selectedSerial = $line['selected_serials'][0] ?? null;
            if (blank($selectedSerial)) {
                $issues[] = __('Please select a serial/IMEI number for item ":name" first', ['name' => $line['name']]);
                continue;
            }

            $serialKey = (string) $selectedSerial;
            if (isset($usedSerials[$serialKey])) {
                $issues[] = __('Duplicate serial/IMEI number selected for item ":name"', ['name' => $line['name']]);
                continue;
            }

            $usedSerials[$serialKey] = true;
        }

        if ($issues !== []) {
            $this->snWarningItems = $issues;
            // Tampilkan modal peringatan di tengah layar agar kasir tidak melewatkan item ber-SN yang belum dipilih
            $this->dispatch('open-modal', id: 'pos-sn-warning-modal');

            return false;
        }

        $this->snWarningItems = [];

        return true;
    }

    public function openPaymentModal(): void
    {
        if (empty($this->cart)) {
            Notification::make()->title(__('Shopping cart is empty'))->warning()->send();

            return;
        }

        // Validasi SN sejak klik Pay Now agar kasir langsung mendapat peringatan sebelum modal pembayaran terbuka
        if (! $this->validateCartSerials()) {
            return;
        }

        if (ctype_digit($this->discountSelection) && ! $this->discountEvaluation['eligible']) {
            Notification::make()
                ->title($this->discountEvaluation['reason'] ?? __('Minimum transaction requirement for discount not met'))
                ->warning()
                ->send();

            return;
        }

        $this->paidAmount = $this->grandTotal;
        $this->showPaymentModal = true;
        $this->dispatch('open-modal', id: 'pos-payment-modal');
    }

    public function closePaymentModal(): void
    {
        $this->showPaymentModal = false;
        $this->dispatch('close-modal', id: 'pos-payment-modal');
    }

    public function setPaidPreset(float $amount): void
    {
        $this->paidAmount = $amount;
    }

    public function addPaidPreset(float $add): void
    {
        $this->paidAmount += $add;
    }

    public function openNewClientModal(): void
    {
        if (! $this->clientFeatureEnabled) {
            return;
        }

        $this->newClientName = '';
        $this->newClientPhone = '';
        $this->showNewClientModal = true;
        $this->dispatch('open-modal', id: 'pos-client-modal');
    }

    public function closeNewClientModal(): void
    {
        $this->showNewClientModal = false;
        $this->dispatch('close-modal', id: 'pos-client-modal');
    }

    public function quickCreateClient(): void
    {
        if (! $this->clientFeatureEnabled) {
            return;
        }

        $name = trim($this->newClientName);
        if (empty($name)) {
            Notification::make()->title(__('Customer name is required'))->warning()->send();

            return;
        }

        $client = Client::create([
            'name' => $name,
            'phone' => trim($this->newClientPhone) ?: null,
            'whatsapp' => trim($this->newClientPhone) ?: null,
        ]);

        $this->selectedClientId = $client->id;
        $this->newClientName = '';
        $this->newClientPhone = '';
        $this->showNewClientModal = false;
        $this->dispatch('close-modal', id: 'pos-client-modal');

        Notification::make()->title(__("Customer ':name' added successfully", ['name' => $client->name]))->success()->send();
    }

    public function processCheckout(PosCheckoutService $checkoutService): void
    {
        if (empty($this->cart)) {
            Notification::make()->title(__('Shopping cart is empty'))->danger()->send();

            return;
        }

        if ($this->paidAmount < $this->grandTotal) {
            Notification::make()->title(__('Payment amount is less than total bill'))->danger()->send();

            return;
        }

        if (! $this->validateCartSerials()) {
            return;
        }

        try {
            $itemsPayload = [];
            foreach ($this->cart as $line) {
                $itemsPayload[] = [
                    'product_id' => $line['product_id'],
                    'product_variant_id' => $line['variant_id'],
                    'qty' => $line['qty'],
                    'unit_price' => $line['unit_price'],
                    'discount_amount' => $line['discount_amount'],
                    'warranty_days' => $line['warranty_days'],
                    'serials' => $line['selected_serials'] ?? [],
                ];
            }

            $discountId = ctype_digit($this->discountSelection) ? (int) $this->discountSelection : null;
            $taxId = ctype_digit($this->taxSelection) ? (int) $this->taxSelection : null;

            $sale = $checkoutService->checkout([
                'branch_id' => $this->branchId,
                'cashier_id' => Auth::id(),
                'client_id' => $this->clientFeatureEnabled ? $this->selectedClientId : null,
                'payment_method_id' => $this->paymentMethodId,
                'discount_id' => $discountId,
                'discount_type' => $this->discountSelection === 'manual' ? $this->discountType : null,
                'discount_value' => $this->discountSelection === 'manual' ? $this->discountValue : 0,
                'tax_id' => $taxId,
                'tax_amount' => $this->taxSelection === 'manual' ? $this->taxAmount : 0,
                'paid_amount' => $this->paidAmount,
                'notes' => $this->notes,
                'items' => $itemsPayload,
            ]);

            $this->lastSaleId = $sale->id;
            $this->lastInvoiceNumber = $sale->invoice_number;
            $this->lastGrandTotal = (float) $sale->grand_total;
            $this->lastChangeAmount = (float) $sale->change_amount;

            $this->showPaymentModal = false;
            $this->showSuccessModal = true;
            $this->dispatch('close-modal', id: 'pos-payment-modal');
            $this->dispatch('open-modal', id: 'pos-success-modal');
            $this->clearCart();

            Notification::make()
                ->title(__('Transaction #:invoice Successful!', ['invoice' => $sale->invoice_number]))
                ->success()
                ->send();

        } catch (\Exception $e) {
            Notification::make()
                ->title(__('Failed to process transaction: :message', ['message' => $e->getMessage()]))
                ->danger()
                ->send();
        }
    }
}
