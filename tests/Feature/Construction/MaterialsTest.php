<?php

namespace Tests\Feature\Construction;

use App\Enums\PurchaseOrderStatus;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\ConstructionParty;
use App\Models\Material;
use App\Models\Project;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\CurrentProject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MaterialsTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->onPlan('enterprise')->create(['timezone' => 'Asia/Kolkata']);
        $this->owner = User::factory()->inCompany($this->company, UserRole::Owner)->create();
        $this->project = Project::factory()->create(['company_id' => $this->company->id, 'name' => 'Lakeview Towers']);
        $this->actingAs($this->owner);
    }

    private function yesterday(): string
    {
        return now('Asia/Kolkata')->subDay()->toDateString();
    }

    private function cement(string $name = 'OPC 53 cement'): Material
    {
        $this->post(route('construction.materials.store'), [
            'name' => $name,
            'unit' => 'bag',
            'category' => 'cement',
            'rate' => '400',
            'reorder_level' => '50',
        ])->assertSessionHasNoErrors();

        return Material::query()->where('name', $name)->sole();
    }

    /**
     * @param  array<string, mixed>  $over
     */
    private function move(array $over): void
    {
        $this->post(route('construction.stock.store'), [
            'project_id' => $this->project->id,
            'happened_on' => $this->yesterday(),
            ...$over,
        ])->assertSessionHasNoErrors();
    }

    public function test_a_material_is_added_once_and_only_once(): void
    {
        $material = $this->cement();

        $this->assertSame(40_000, $material->rate);          // 400 rupees, in paise
        $this->assertSame(50_000, $material->reorder_level); // 50 bags, in thousandths

        $this->post(route('construction.materials.store'), [
            'name' => 'OPC 53 cement',
            'unit' => 'kg',
            'category' => 'cement',
            'rate' => '8',
            'reorder_level' => '0',
        ])->assertSessionHasErrors('name');

        $this->assertSame(1, Material::query()->count());
    }

    public function test_a_delivery_puts_stock_on_site_and_gives_it_value(): void
    {
        $material = $this->cement();

        $this->move([
            'material_id' => $material->id,
            'kind' => 'receipt',
            'quantity' => '100',
            'rate' => '400',
        ]);

        $this->get(route('construction.materials.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('construction/materials')
                ->where('materials.0.inHand', 100_000)
                ->where('materials.0.value', 40_000_00)
                ->where('materials.0.isLow', false)
                ->where('summary.stockValue', 40_000_00));
    }

    public function test_material_leaves_at_the_average_of_what_is_in_hand(): void
    {
        $material = $this->cement();

        // 100 bags at Rs 400 and 100 at Rs 420 means every bag issued costs Rs 410.
        $this->move(['material_id' => $material->id, 'kind' => 'receipt', 'quantity' => '100', 'rate' => '400']);
        $this->move(['material_id' => $material->id, 'kind' => 'receipt', 'quantity' => '100', 'rate' => '420']);
        $this->move(['material_id' => $material->id, 'kind' => 'issue', 'quantity' => '100']);

        $issue = StockMovement::query()->where('kind', 'issue')->sole();

        $this->assertSame(-100_000, $issue->quantity);
        $this->assertSame(-41_000_00, $issue->amount);

        $this->get(route('construction.stock.show', $material))
            ->assertInertia(fn (Assert $page) => $page
                ->component('construction/material')
                ->where('position.inHand', 100_000)
                ->where('position.value', 41_000_00)
                ->where('position.issued', 100_000)
                ->where('position.rate', 410_00));
    }

    public function test_more_cannot_be_issued_than_is_on_site(): void
    {
        $material = $this->cement();

        $this->move(['material_id' => $material->id, 'kind' => 'receipt', 'quantity' => '10', 'rate' => '400']);

        $this->post(route('construction.stock.store'), [
            'project_id' => $this->project->id,
            'material_id' => $material->id,
            'kind' => 'issue',
            'quantity' => '11',
            'happened_on' => $this->yesterday(),
        ])->assertSessionHasErrors('quantity');

        $this->assertSame(1, StockMovement::query()->count());
    }

    public function test_stock_is_counted_for_one_project_at_a_time(): void
    {
        $material = $this->cement();
        $other = Project::factory()->create(['company_id' => $this->company->id, 'name' => 'Palm Grove']);

        $this->move(['material_id' => $material->id, 'kind' => 'receipt', 'quantity' => '100', 'rate' => '400']);
        $this->post(route('construction.stock.store'), [
            'project_id' => $other->id,
            'material_id' => $material->id,
            'kind' => 'receipt',
            'quantity' => '40',
            'rate' => '400',
            'happened_on' => $this->yesterday(),
        ])->assertSessionHasNoErrors();

        // All projects: both deliveries.
        $this->get(route('construction.materials.index'))
            ->assertInertia(fn (Assert $page) => $page->where('materials.0.inHand', 140_000));

        // One project: only its own.
        $this->withSession([CurrentProject::SESSION_KEY => $this->project->id])
            ->get(route('construction.materials.index'))
            ->assertInertia(fn (Assert $page) => $page->where('materials.0.inHand', 100_000));
    }

    public function test_a_material_at_its_reorder_level_reads_as_low(): void
    {
        $material = $this->cement();

        $this->move(['material_id' => $material->id, 'kind' => 'receipt', 'quantity' => '50', 'rate' => '400']);

        $this->get(route('construction.stock.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('construction/stock')
                ->where('summary.low', 1)
                ->where('inHand.0.isLow', true));
    }

    public function test_an_order_totals_its_lines_and_takes_a_delivery(): void
    {
        $material = $this->cement();
        $steel = $this->steel();
        $vendor = $this->vendor();

        $this->post(route('construction.purchases.store'), [
            'project_id' => $this->project->id,
            'vendor_id' => $vendor->id,
            'ordered_on' => $this->yesterday(),
            'tax' => '5,000',
            'other_charges' => '1,000',
            'items' => [
                ['material_id' => $material->id, 'quantity' => '100', 'rate' => '400'],
                ['material_id' => $steel->id, 'quantity' => '2', 'rate' => '65,000'],
            ],
        ])->assertSessionHasNoErrors();

        $order = PurchaseOrder::query()->sole();

        // 100 x 400 + 2 x 65,000 = 1,70,000, plus 5,000 tax and 1,000 charges.
        $this->assertSame(1_70_000_00, $order->items_total);
        $this->assertSame(1_76_000_00, $order->total);
        $this->assertStringStartsWith('PO-', $order->reference);
        $this->assertSame(PurchaseOrderStatus::Draft, $order->status);

        // Nothing can be delivered against a draft.
        $this->post(route('construction.purchases.receive', $order), [
            'happened_on' => $this->yesterday(),
            'lines' => [['item_id' => $order->items()->first()->id, 'quantity' => '10']],
        ])->assertSessionHasErrors('lines');

        $this->post(route('construction.purchases.send', $order))->assertSessionHasNoErrors();

        $cementLine = $order->items()->where('material_id', $material->id)->sole();

        $this->post(route('construction.purchases.receive', $order), [
            'happened_on' => $this->yesterday(),
            'challan' => 'CH-7781',
            'lines' => [['item_id' => $cementLine->id, 'quantity' => '60']],
        ])->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame(PurchaseOrderStatus::PartReceived, $order->status);
        $this->assertSame(60_000, $cementLine->refresh()->received);
        $this->assertSame(40_000, $cementLine->pending());

        // The delivery is on the site's stock, at the order's rate.
        $receipt = StockMovement::query()->where('purchase_order_id', $order->id)->sole();
        $this->assertSame(60_000, $receipt->quantity);
        $this->assertSame(24_000_00, $receipt->amount);
        $this->assertSame('CH-7781', $receipt->challan);
    }

    public function test_more_cannot_be_delivered_than_was_ordered(): void
    {
        $material = $this->cement();
        $order = $this->sentOrder($material);
        $line = $order->items()->sole();

        $this->post(route('construction.purchases.receive', $order), [
            'happened_on' => $this->yesterday(),
            'lines' => [['item_id' => $line->id, 'quantity' => '500']],
        ])->assertSessionHasNoErrors();

        // Only the 100 ordered are taken in, and the order is done.
        $this->assertSame(100_000, $line->refresh()->received);
        $this->assertSame(PurchaseOrderStatus::Received, $order->refresh()->status);
        $this->assertSame(100_000, (int) StockMovement::query()->sum('quantity'));
    }

    public function test_the_same_material_cannot_be_put_on_an_order_twice(): void
    {
        $material = $this->cement();

        $this->post(route('construction.purchases.store'), [
            'project_id' => $this->project->id,
            'ordered_on' => $this->yesterday(),
            'tax' => '0',
            'other_charges' => '0',
            'items' => [
                ['material_id' => $material->id, 'quantity' => '100', 'rate' => '400'],
                ['material_id' => $material->id, 'quantity' => '20', 'rate' => '400'],
            ],
        ])->assertSessionHasErrors('items.1.material_id');

        $this->assertSame(0, PurchaseOrder::query()->count());
    }

    public function test_an_order_with_deliveries_is_cancelled_rather_than_removed(): void
    {
        $material = $this->cement();
        $order = $this->sentOrder($material);

        $this->post(route('construction.purchases.receive', $order), [
            'happened_on' => $this->yesterday(),
            'lines' => [['item_id' => $order->items()->sole()->id, 'quantity' => '10']],
        ])->assertSessionHasNoErrors();

        $this->delete(route('construction.purchases.destroy', $order))->assertSessionHasErrors('order');
        $this->assertSame(1, PurchaseOrder::query()->count());

        $this->post(route('construction.purchases.cancel', $order))->assertSessionHasNoErrors();
        $this->assertSame(PurchaseOrderStatus::Cancelled, $order->refresh()->status);

        // What had already arrived stays on site.
        $this->assertSame(10_000, (int) StockMovement::query()->sum('quantity'));
    }

    public function test_an_agent_cannot_reach_materials_stock_or_orders(): void
    {
        $agent = User::factory()->inCompany($this->company, UserRole::Agent)->create();

        $this->actingAs($agent);
        $this->get(route('construction.materials.index'))->assertForbidden();
        $this->get(route('construction.stock.index'))->assertForbidden();
        $this->get(route('construction.purchases.index'))->assertForbidden();
    }

    public function test_another_groups_materials_are_never_shown(): void
    {
        $this->cement();

        $other = Company::factory()->onPlan('enterprise')->create();
        $otherUser = User::factory()->inCompany($other, UserRole::Owner)->create();

        $this->actingAs($otherUser)->get(route('construction.materials.index'))
            ->assertInertia(fn (Assert $page) => $page->has('materials', 0));
    }

    private function steel(): Material
    {
        $this->post(route('construction.materials.store'), [
            'name' => 'TMT bars 12mm',
            'unit' => 'ton',
            'category' => 'steel',
            'rate' => '65000',
            'reorder_level' => '0',
        ])->assertSessionHasNoErrors();

        return Material::query()->where('name', 'TMT bars 12mm')->sole();
    }

    private function vendor(): ConstructionParty
    {
        $this->post(route('construction.parties.store'), ['kind' => 'vendor', 'name' => 'Shree Traders'])
            ->assertSessionHasNoErrors();

        return ConstructionParty::query()->where('name', 'Shree Traders')->sole();
    }

    private function sentOrder(Material $material): PurchaseOrder
    {
        $this->post(route('construction.purchases.store'), [
            'project_id' => $this->project->id,
            'ordered_on' => $this->yesterday(),
            'tax' => '0',
            'other_charges' => '0',
            'items' => [['material_id' => $material->id, 'quantity' => '100', 'rate' => '400']],
        ])->assertSessionHasNoErrors();

        $order = PurchaseOrder::query()->latest('id')->sole();
        $this->post(route('construction.purchases.send', $order))->assertSessionHasNoErrors();

        return $order->refresh();
    }
}
