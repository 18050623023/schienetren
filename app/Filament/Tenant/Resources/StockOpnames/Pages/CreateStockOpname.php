<?php

namespace App\Filament\Tenant\Resources\StockOpnames\Pages;

use App\Filament\Tenant\Imports\TenantImporter;
use App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Support\AuditStockOpnameHelper;
use App\Filament\Tenant\Resources\StockOpnames\StockOpnameResource;
use App\Filament\Tenant\Resources\Stocks\StockResource;
use App\Models\Tenant\Branch;
use App\Models\Tenant\Product;
use App\Models\Tenant\Stock;
use App\Models\Tenant\StockOpname;
use App\Models\Tenant\StockOpnameItem;
use App\Models\Tenant\StockOpnameItemSerial;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CreateStockOpname extends CreateRecord
{
    protected static string $resource = StockOpnameResource::class;

    protected static bool $canCreateAnother = false;

    public function getTitle(): string
    {
        return __('Setup Initial Stock');
    }

    public function getSubheading(): ?string
    {
        return __('Data is saved as a Draft first — branch stock balance will not change until you review and click Post Initial Stock.');
    }

    protected function getHeaderActions(): array
    {
        return [
            TenantImporter::makeInitialImportGroup(),
        ];
    }

    public function mount(): void
    {
        $branchId = session('current_branch_id');
        if ($branchId) {
            // Jika cabang sudah punya draft Initial Stock aktif, arahkan langsung ke halaman Review Draft.
            $activeDraft = StockOpname::where('branch_id', $branchId)
                ->where('type', 'initial')
                ->where('status', 'draft')
                ->latest('id')
                ->first();

            if ($activeDraft && StockOpnameResource::canView($activeDraft)) {
                Notification::make()
                    ->title(__('Active Initial Stock Draft Found'))
                    ->body(__('Redirected to your existing Initial Stock draft so you can review, edit, or post it.'))
                    ->info()
                    ->send();

                redirect(StockOpnameResource::getUrl('view', ['record' => $activeDraft]));

                return;
            }

            $hasStock = Stock::where('branch_id', $branchId)->where('stock', '>', 0)->exists();
            $alreadyInitial = StockOpname::where('branch_id', $branchId)->where('type', 'initial')->exists();

            if ($hasStock || $alreadyInitial) {
                Notification::make()
                    ->title(__('Initial Stock Unavailable'))
                    ->body(__('This branch already has an active stock balance or has previously completed Initial Stock.'))
                    ->warning()
                    ->send();

                redirect(StockResource::getUrl('index'));

                return;
            }
        } else {
            $anyEligible = Branch::where('is_active', true)
                ->whereDoesntHave('stockOpnames', fn ($q) => $q->where('type', 'initial'))
                ->whereDoesntHave('stocks', fn ($q) => $q->where('stock', '>', 0))
                ->exists();

            if (! $anyEligible) {
                Notification::make()
                    ->title(__('Initial Stock Unavailable'))
                    ->body(__('All branches already have a stock balance. Please use Stock Adjustment or Purchasing instead.'))
                    ->warning()
                    ->send();

                redirect(StockResource::getUrl('index'));

                return;
            }
        }

        parent::mount();
    }

    // Simpan sebagai Draft tanpa modal menakut-nakuti "CANNOT BE MODIFIED"; peringatan permanen hanya saat Post.
    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()
            ->label(__('Save as Draft'))
            ->keyBindings(['mod+s']);
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->title(__('Initial Stock draft saved'))
            ->body(__('Branch stock balance has not changed yet. Review or edit your items below, then click Post Initial Stock to activate stock.'))
            ->success();
    }

    protected function handleRecordCreation(array $data): Model
    {
        // $data structure: [ 'branch_id', 'date', 'items' => [ [ 'product_id', 'qty', 'serials' => [ ['serial_number'] ] ] ] ]

        return DB::transaction(function () use ($data) {

            $alreadyInitial = StockOpname::where('branch_id', $data['branch_id'])
                ->where('type', 'initial')
                ->exists();

            /** @var Builder $query */
            $queryStock = Stock::query();
            $hasStock = $queryStock->where('branch_id', '=', $data['branch_id'])
                ->where('stock', '>', 0)
                ->exists();

            if ($alreadyInitial || $hasStock) {
                abort(403, __('Initial stock can only be performed once and when stock is still 0.'));
                // throw new \Exception(
                //     'Initial stock hanya boleh dilakukan satu kali dan saat stok masih 0.'
                // );
            }

            // Preload produk yang terlibat sekali di luar loop untuk menghindari N+1 / Product::all() berulang.
            $products = Product::whereIn(
                'id',
                collect($data['items'] ?? [])->pluck('product_id')->filter()->unique()->all()
            )->get()->keyBy('id');

            // Validasi server-side produk ber-SN sebelum menulis header/item: wajib jumlah SN == qty & bebas duplikat lintas item.
            $preparedSerials = [];
            $seenSerials = [];
            foreach ($data['items'] ?? [] as $index => $item) {
                $product = $products->get($item['product_id'] ?? null);
                if (! $product || ! $product->has_sn) {
                    continue;
                }

                $qty = (int) ($item['qty'] ?? 0);
                $serials = collect($item['serials'] ?? [])
                    ->map(fn ($s): string => trim((string) ($s['serial_number'] ?? '')))
                    ->filter(fn (string $sn): bool => $sn !== '')
                    ->values()
                    ->all();

                if (count($serials) !== $qty) {
                    Notification::make()
                        ->title(__('Invalid Serial Numbers'))
                        ->body(__('Serial number count (:entered) must match quantity (:qty) for serialized product ":product".', [
                            'entered' => count($serials),
                            'qty' => $qty,
                            'product' => $product->name,
                        ]))
                        ->danger()
                        ->send();

                    throw new Halt;
                }

                foreach ($serials as $sn) {
                    if (isset($seenSerials[$sn])) {
                        Notification::make()
                            ->title(__('Invalid Serial Numbers'))
                            ->body(__('Duplicate serial numbers were entered. Each serial number must be unique.'))
                            ->danger()
                            ->send();

                        throw new Halt;
                    }
                    $seenSerials[$sn] = true;
                }

                $preparedSerials[$index] = $serials;
            }

            // create header
            $header = StockOpname::create([
                'branch_id' => $data['branch_id'],
                'reference' => AuditStockOpnameHelper::generateReference(),
                'date' => $data['date'] ?? now(),
                'notes' => $data['notes'] ?? null,
                'type' => 'initial',
                'status' => 'draft',
                'created_by' => Auth::user()->id,
            ]);

            foreach ($data['items'] as $index => $item) {

                $opnameItem = StockOpnameItem::create([
                    'stock_opname_id' => $header->id,
                    'branch_id' => $data['branch_id'],
                    'product_id' => $item['product_id'],
                    'product_variant_id' => $item['product_variant_id'] ?? null,
                    'system_qty' => $item['qty'],
                    'actual_qty' => $item['qty'],
                    'note' => $item['note'] ?? null,
                ]);

                // If product uses serials, insert validated trimmed serials
                foreach ($preparedSerials[$index] ?? [] as $sn) {
                    StockOpnameItemSerial::create([
                        'stock_opname_item_id' => $opnameItem->id,
                        'product_id' => $item['product_id'],
                        'product_variant_id' => $item['product_variant_id'] ?? null,
                        'serial_number' => $sn,
                        'status' => 'EXTRA',
                    ]);
                }
            }

            return $header;
            // return null;
        });
    }

    // Arahkan langsung ke halaman Review Draft agar user bisa langsung periksa, edit, atau Post Initial Stock.
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
