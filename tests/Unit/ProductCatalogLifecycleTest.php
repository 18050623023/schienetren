<?php

namespace Tests\Unit;

use App\Filament\Tenant\Resources\Products\Pages\CreateProduct;
use App\Filament\Tenant\Resources\Products\Pages\EditProduct;
use App\Filament\Tenant\Resources\Products\Schemas\ProductForm;
use App\Models\Tenant\Product;
use App\Services\DatabaseService;
use Filament\Forms\Components\Repeater;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Livewire\Component;
use Tests\TestCase;

class ProductCatalogLifecycleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->bind(DatabaseService::class, fn () => new class extends DatabaseService
        {
            public function getEnumValues(string $table, string $column): array
            {
                return [];
            }
        });
    }

    public function test_product_form_starts_with_a_default_variant_and_uses_the_relationship_lifecycle(): void
    {
        $livewire = new class extends Component implements HasSchemas
        {
            use InteractsWithSchemas;

            public array $data = [];
        };

        $schema = ProductForm::configure(Schema::make($livewire)->model(new Product)->statePath('data'));
        $schema->fill();

        /** @var Repeater $variants */
        $variants = $schema->getFlatComponents(withHidden: true)['variants'];

        $this->assertInstanceOf(Repeater::class, $variants);
        $this->assertSame('variants', $variants->getRelationshipName());
        $this->assertCount(1, $livewire->data['variants']);
        $this->assertSame(CreateRecord::class, (new \ReflectionMethod(CreateProduct::class, 'handleRecordCreation'))->getDeclaringClass()->getName());
        $this->assertSame(EditRecord::class, (new \ReflectionMethod(EditProduct::class, 'handleRecordUpdate'))->getDeclaringClass()->getName());
    }
}
