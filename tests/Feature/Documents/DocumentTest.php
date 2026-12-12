<?php

namespace Tests\Feature\Documents;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Document;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DocumentTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->company = Company::factory()->onPlan('business')->create();
        $this->owner = User::factory()->inCompany($this->company, UserRole::Owner)->create();
        $this->agent = User::factory()->inCompany($this->company, UserRole::Agent)->create();
    }

    private function upload(User $as, array $fields): void
    {
        $this->actingAs($as)->post(route('documents.store'), [
            'file' => UploadedFile::fake()->create('Sale agreement.pdf', 300, 'application/pdf'),
            'category' => 'agreement',
            ...$fields,
        ])->assertSessionHasNoErrors();
    }

    public function test_a_file_is_kept_privately_against_a_customer(): void
    {
        $customer = Customer::factory()->forCompany($this->company)->create(['assigned_to' => $this->agent->id]);

        $this->upload($this->agent, ['record_type' => 'customer', 'record_id' => $customer->id, 'expires_on' => '2030-01-01']);

        $document = Document::query()->firstOrFail();
        $this->assertSame('Sale agreement', $document->name, 'The name defaults to the file name.');
        $this->assertSame($customer->id, $document->customer_id);
        $this->assertStringStartsWith('documents/'.$this->company->id.'/', $document->path);
        $this->assertStringNotContainsString('Sale agreement', $document->path, 'Stored under a random name.');
        Storage::disk('local')->assertExists($document->path);

        $this->actingAs($this->agent)->get(route('documents.file', $document))->assertOk();
        $this->actingAs($this->owner)->get(route('customers.show', $customer))
            ->assertInertia(fn (Assert $page) => $page->has('documents.items', 1));
    }

    public function test_only_allowed_file_types_and_sizes_are_accepted(): void
    {
        $lead = Lead::factory()->forCompany($this->company)->create();

        $this->actingAs($this->owner)->post(route('documents.store'), [
            'file' => UploadedFile::fake()->create('run.exe', 10, 'application/octet-stream'),
            'category' => 'other',
            'record_type' => 'lead',
            'record_id' => $lead->id,
        ])->assertSessionHasErrors('file');

        $this->actingAs($this->owner)->post(route('documents.store'), [
            'file' => UploadedFile::fake()->create('huge.pdf', 11000, 'application/pdf'),
            'category' => 'other',
            'record_type' => 'lead',
            'record_id' => $lead->id,
        ])->assertSessionHasErrors('file');

        $this->assertSame(0, Document::query()->count());
    }

    public function test_agents_cannot_open_files_of_leads_they_do_not_handle(): void
    {
        $other = User::factory()->inCompany($this->company, UserRole::Agent)->create();
        $lead = Lead::factory()->forCompany($this->company)->create(['assigned_to' => $other->id]);
        $this->upload($this->owner, ['record_type' => 'lead', 'record_id' => $lead->id]);
        $document = Document::query()->firstOrFail();

        $this->actingAs($this->agent)->get(route('documents.file', $document))->assertForbidden();
        $this->actingAs($this->agent)->get(route('documents.index'))
            ->assertInertia(fn (Assert $page) => $page->has('documents.data', 0));
        $this->actingAs($this->agent)->post(route('documents.store'), [
            'file' => UploadedFile::fake()->create('pan.pdf', 50, 'application/pdf'),
            'category' => 'identity',
            'record_type' => 'lead',
            'record_id' => $lead->id,
        ])->assertSessionHasErrors('record_id');
    }

    public function test_group_files_are_for_managers_and_removing_deletes_the_file(): void
    {
        $this->actingAs($this->agent)->post(route('documents.store'), [
            'file' => UploadedFile::fake()->create('rera.pdf', 50, 'application/pdf'),
            'category' => 'approval',
        ])->assertSessionHasErrors('record_id');

        $this->upload($this->owner, ['name' => 'RERA certificate', 'category' => 'approval']);
        $document = Document::query()->firstOrFail();
        $this->assertTrue($document->isGroupDocument());

        $this->actingAs($this->agent)->delete(route('documents.destroy', $document))->assertForbidden();
        $this->actingAs($this->owner)->delete(route('documents.destroy', $document))->assertRedirect();

        $this->assertSame(0, Document::query()->count());
        Storage::disk('local')->assertMissing($document->path);
    }

    public function test_files_of_another_group_cannot_be_reached(): void
    {
        $this->upload($this->owner, ['name' => 'Layout plan', 'category' => 'plan']);
        $document = Document::query()->firstOrFail();
        $stranger = User::factory()->inCompany(Company::factory()->onPlan('business')->create(), UserRole::Owner)->create();

        $this->actingAs($stranger)->get(route('documents.file', $document))->assertNotFound();
    }
}
