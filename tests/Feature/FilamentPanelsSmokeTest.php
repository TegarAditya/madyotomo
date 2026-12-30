<?php

namespace Tests\Feature;

use App\Filament\Admin\Resources\InvoiceReports\InvoiceReportResource;
use App\Filament\Admin\Resources\InvoiceReports\Pages\CreateInvoiceReport;
use App\Filament\Admin\Resources\MaterialPurchases\MaterialPurchaseResource;
use App\Filament\Admin\Resources\MaterialPurchases\Pages\CreateMaterialPurchase;
use App\Filament\Admin\Resources\Orders\OrderResource;
use App\Filament\Admin\Resources\Orders\Pages\ListOrders;
use App\Filament\Admin\Resources\Products\Pages\ManageProducts;
use App\Filament\Admin\Resources\Products\ProductResource;
use App\Models\InvoiceReport;
use App\Models\MaterialPurchase;
use App\Models\Order;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Infolists\Components\TextEntry;
use Filament\Navigation\NavigationGroup;
use Filament\Schemas\Schema;
use Filament\Support\State\LazyLoadedStateGroup;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Tests\TestCase;

class FilamentPanelsSmokeTest extends TestCase
{
    public function test_admin_and_operator_panels_are_registered(): void
    {
        $panels = Filament::getPanels();

        $this->assertArrayHasKey('admin', $panels);
        $this->assertArrayHasKey('operator', $panels);
        $this->assertSame('', $panels['admin']->getPath());
        $this->assertSame('operator', $panels['operator']->getPath());
        $this->assertTrue($panels['admin']->hasPlugin('awcodes/light-switch'));
        $this->assertTrue($panels['operator']->hasPlugin('awcodes/light-switch'));
    }

    public function test_admin_panel_registers_navigation_groups(): void
    {
        $groups = Filament::getPanel('admin')->getNavigationGroups();

        $this->assertCount(5, $groups);
        $this->assertContainsOnlyInstancesOf(NavigationGroup::class, $groups);

        $labels = array_map(fn (NavigationGroup $group) => $group->getLabel(), $groups);

        $this->assertContains('Master Data', $labels);
        $this->assertContains('Master Produksi', $labels);
        $this->assertContains('Master Order', $labels);
    }

    public function test_guest_is_redirected_to_admin_login_page(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_guest_is_redirected_to_operator_login_page(): void
    {
        $this->get('/operator')->assertRedirect('/operator/login');
    }

    public function test_admin_login_page_returns_successful_response(): void
    {
        $this->get('/login')->assertStatus(200);
    }

    public function test_operator_login_page_returns_successful_response(): void
    {
        $this->get('/operator/login')->assertStatus(200);
    }

    public function test_order_status_column_uses_lazy_loaded_state(): void
    {
        $table = OrderResource::table(Table::make(new ListOrders));
        $statusColumn = $table->getColumn('status');

        $this->assertTrue($table->isLazyLoaded());
        $this->assertTrue(ProductResource::table(Table::make(new ManageProducts))->isLazyLoaded());
        $this->assertNotNull($statusColumn);
        $this->assertTrue($statusColumn->isStateLazyLoaded());

        $group = $statusColumn->getLazyLoadedStateGroup();
        $this->assertInstanceOf(LazyLoadedStateGroup::class, $group);
        $this->assertSame('order-statuses', $group->getName($statusColumn));
        $this->assertSame(
            '42',
            $statusColumn->record((new Order)->forceFill(['id' => 42]))->getLazyLoadedStateKey(),
        );
    }

    public function test_order_status_accessor_handles_count_attributes_cleanly(): void
    {
        $this->assertSame([], Order::resolveStatusesForOrders([]));
        $invoiced = (new Order)->forceFill(['invoices_count' => 1, 'delivery_orders_count' => 0, 'spks_count' => 0]);
        $this->assertSame('Invoice Dibuat', $invoiced->status);

        $delivered = (new Order)->forceFill(['invoices_count' => 0, 'delivery_orders_count' => 1, 'spks_count' => 0]);
        $this->assertSame('Surat Jalan Dibuat', $delivered->status);

        $spkCreated = (new Order)->forceFill(['invoices_count' => 0, 'delivery_orders_count' => 0, 'spks_count' => 1]);
        $spkCreated->setRelation('orderProducts', new EloquentCollection);
        $this->assertSame('SPK Dibuat', $spkCreated->status);

        $pending = (new Order)->forceFill(['invoices_count' => 0, 'delivery_orders_count' => 0, 'spks_count' => 0]);
        $pending->setRelation('orderProducts', new EloquentCollection);
        $this->assertSame('Pending', $pending->status);
    }

    public function test_product_form_populates_and_dehydrates_generated_name(): void
    {
        $livewire = new ManageProducts;
        $livewire->mountedActions = [['name' => 'create', 'data' => []]];

        $schema = ProductResource::form(
            Schema::make($livewire)
                ->statePath('mountedActions.0.data')
                ->operation('create'),
        );

        $schema->fill();

        $components = $schema->getFlatComponents(withHidden: true);

        $this->assertArrayHasKey('name_preview', $components);
        $this->assertInstanceOf(TextEntry::class, $components['name_preview']);
        $this->assertArrayHasKey('name', $components);
        $this->assertInstanceOf(Hidden::class, $components['name']);

        $filledName = $livewire->mountedActions[0]['data']['name'];
        $this->assertIsString($filledName);
        $this->assertNotSame('', $filledName);
        $this->assertStringContainsString('KURIKULUM', $filledName);

        /** @var Hidden $hiddenName */
        $hiddenName = $components['name'];

        $livewire->mountedActions[0]['data']['name'] = null;
        $this->assertSame($filledName, $hiddenName->mutateStateForValidation(null));

        $dehydratedState = [
            'mountedActions' => [
                ['data' => $livewire->mountedActions[0]['data']],
            ],
        ];
        $schema->dehydrateState($dehydratedState);

        $this->assertSame($filledName, $dehydratedState['mountedActions'][0]['data']['name']);
    }

    public function test_invoice_report_and_material_purchase_create_forms_render_without_null_record_errors(): void
    {
        $invoiceReportSchema = InvoiceReportResource::form(
            Schema::make(new CreateInvoiceReport)
                ->model(InvoiceReport::class)
                ->statePath('data')
                ->operation('create'),
        );
        $invoiceReportSchema->fill();
        $invoiceReportHtml = $invoiceReportSchema->toHtml();
        $invoiceReportComponents = $invoiceReportSchema->getFlatComponents(withHidden: true);

        $this->assertNotEmpty($invoiceReportHtml);
        $this->assertArrayHasKey('entry_date_view', $invoiceReportComponents);
        $this->assertInstanceOf(TextEntry::class, $invoiceReportComponents['entry_date_view']);
        $this->assertArrayHasKey('entry_date', $invoiceReportComponents);
        $this->assertInstanceOf(DatePicker::class, $invoiceReportComponents['entry_date']);
        $this->assertArrayHasKey('start_date_view', $invoiceReportComponents);
        $this->assertInstanceOf(TextEntry::class, $invoiceReportComponents['start_date_view']);
        $this->assertArrayHasKey('start_date', $invoiceReportComponents);
        $this->assertInstanceOf(DatePicker::class, $invoiceReportComponents['start_date']);
        $this->assertArrayHasKey('end_date_view', $invoiceReportComponents);
        $this->assertInstanceOf(TextEntry::class, $invoiceReportComponents['end_date_view']);
        $this->assertArrayHasKey('end_date', $invoiceReportComponents);
        $this->assertInstanceOf(DatePicker::class, $invoiceReportComponents['end_date']);

        $materialPurchaseSchema = MaterialPurchaseResource::form(
            Schema::make(new CreateMaterialPurchase)
                ->model(MaterialPurchase::class)
                ->statePath('data')
                ->operation('create'),
        );
        $materialPurchaseSchema->fill();
        $materialPurchaseHtml = $materialPurchaseSchema->toHtml();
        $materialPurchaseComponents = $materialPurchaseSchema->getFlatComponents(withHidden: true);

        $this->assertNotEmpty($materialPurchaseHtml);
        $this->assertArrayHasKey('material_supplier_view', $materialPurchaseComponents);
        $this->assertInstanceOf(TextEntry::class, $materialPurchaseComponents['material_supplier_view']);
        $this->assertArrayHasKey('material_supplier_id', $materialPurchaseComponents);
    }
}
