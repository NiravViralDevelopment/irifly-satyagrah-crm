<?php

namespace Tests\Feature\Properties;

use App\Actions\Documents\StoreDocument;
use App\Enums\ActivityType;
use App\Enums\DocumentCategory;
use App\Enums\PropertyStatus;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Document;
use App\Models\Lead;
use App\Models\PriceList;
use App\Models\Project;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PriceListTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private User $agent;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->onPlan('business')->create(['phone' => '+919800000000']);
        $this->owner = User::factory()->inCompany($this->company, UserRole::Owner)->create();
        $this->agent = User::factory()->inCompany($this->company, UserRole::Agent)->create();
        $this->project = Project::factory()->create(['company_id' => $this->company->id, 'name' => 'Palm Grove']);
    }

    private function makeList(array $attributes = []): PriceList
    {
        $this->actingAs($this->owner)->post(route('price-lists.store'), [
            'title' => 'Palm Grove prices',
            'project_id' => $this->project->id,
            ...$attributes,
        ])->assertSessionHasNoErrors();

        return PriceList::query()->latest('id')->firstOrFail();
    }

    private function unit(PropertyStatus $status, ?int $projectId, int $rupees = 80_00_000): Property
    {
        $p = Property::factory()->forCompany($this->company)->create(['status' => $status, 'price' => $rupees * 100]);
        $p->forceFill(['project_id' => $projectId])->save();

        return $p;
    }

    public function test_managers_make_lists_and_agents_can_only_send_them(): void
    {
        $list = $this->makeList();
        $this->assertSame(40, strlen($list->token));

        $this->actingAs($this->agent)->post(route('price-lists.store'), ['title' => 'Mine'])->assertForbidden();
        $this->actingAs($this->agent)->delete(route('price-lists.destroy', $list))->assertForbidden();
        $this->actingAs($this->agent)->get(route('price-lists.index'))
            ->assertInertia(fn (Assert $page) => $page->component('price-lists/index')
                ->has('lists', 1)
                ->where('lists.0.url', route('price-list.show', $list->token))
                ->where('can.manage', false));
    }

    public function test_the_shared_link_shows_todays_units_and_prices_for_its_project(): void
    {
        $list = $this->makeList(['notes' => 'No floor rise this month']);
        $open = $this->unit(PropertyStatus::Available, $this->project->id, 75_00_000);
        $this->unit(PropertyStatus::Sold, $this->project->id);
        $this->unit(PropertyStatus::Available, null);
        auth()->logout();

        $this->get(route('price-list.show', $list->token))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('public/price-list')
                ->where('list.title', 'Palm Grove prices')
                ->where('list.notes', 'No floor rise this month')
                ->where('list.project.name', 'Palm Grove')
                ->has('units', 1)
                ->where('units.0.id', $open->id)
                ->where('units.0.price', 75_00_000_00)
                ->missing('units.0.reference'));

        // A price change shows the next time the link opens.
        $open->forceFill(['price' => 70_00_000_00])->save();
        $this->get(route('price-list.show', $list->token))
            ->assertInertia(fn (Assert $page) => $page->where('units.0.price', 70_00_000_00));
        $this->assertSame(2, $list->refresh()->views);

        $list->forceFill(['show_booked' => true])->save();
        $this->get(route('price-list.show', $list->token))
            ->assertInertia(fn (Assert $page) => $page->has('units', 2)->where('units.1.available', false));
    }

    public function test_brochures_download_from_the_link_and_nothing_else_does(): void
    {
        Storage::fake(StoreDocument::DISK);
        $list = $this->makeList();
        $brochure = $this->document(DocumentCategory::Brochure, $this->project->id, 'brochure.pdf');
        $agreement = $this->document(DocumentCategory::Agreement, $this->project->id, 'agreement.pdf');
        $otherProject = Project::factory()->create(['company_id' => $this->company->id]);
        $elsewhere = $this->document(DocumentCategory::Brochure, $otherProject->id, 'other.pdf');
        auth()->logout();

        $this->get(route('price-list.show', $list->token))
            ->assertInertia(fn (Assert $page) => $page->has('brochures', 1)->where('brochures.0.id', $brochure->id));

        $this->get(route('price-list.brochure', ['token' => $list->token, 'document' => $brochure->id]))->assertOk()->assertDownload('brochure.pdf');
        $this->get(route('price-list.brochure', ['token' => $list->token, 'document' => $agreement->id]))->assertNotFound();
        $this->get(route('price-list.brochure', ['token' => $list->token, 'document' => $elsewhere->id]))->assertNotFound();
    }

    public function test_switched_off_lists_and_wrong_tokens_do_not_open(): void
    {
        $list = $this->makeList(['is_active' => false]);
        auth()->logout();

        $this->get(route('price-list.show', $list->token))->assertNotFound();
        $this->get('/prices/'.str_repeat('a', 40))->assertNotFound();
    }

    public function test_sending_a_list_to_a_lead_is_noted_on_its_timeline(): void
    {
        $list = $this->makeList();
        $lead = Lead::factory()->forCompany($this->company)->create(['assigned_to' => $this->agent->id]);

        $this->actingAs($this->agent)->get(route('leads.show', $lead))
            ->assertInertia(fn (Assert $page) => $page->has('priceLists', 1)->where('priceLists.0.id', $list->id));

        $this->actingAs($this->agent)->post(route('leads.shared', $lead), ['price_list_id' => $list->id])->assertRedirect();

        $entry = $lead->activities()->where('type', ActivityType::Shared)->sole();
        $this->assertSame('Palm Grove prices', $entry->meta['title'] ?? null);
        $this->assertNotNull($lead->refresh()->last_contacted_at);
    }

    private function document(DocumentCategory $category, ?int $projectId, string $name): Document
    {
        Storage::disk(StoreDocument::DISK)->put("docs/{$name}", '%PDF-1.4 test');
        $doc = new Document([
            'name' => $name,
            'category' => $category,
            'path' => "docs/{$name}",
            'original_name' => $name,
            'mime' => 'application/pdf',
            'size' => 13,
        ]);
        $doc->forceFill(['company_id' => $this->company->id, 'project_id' => $projectId])->save();

        return $doc;
    }
}
