<?php

namespace App\Console\Commands;

use App\Enums\Module;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Company;
use App\Models\ConstructionMilestone;
use App\Models\Customer;
use App\Models\Document;
use App\Models\Expense;
use App\Models\FollowUp;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\Material;
use App\Models\Project;
use App\Models\Property;
use App\Models\SiteVisit;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\CustomerSeeder;
use Database\Seeders\Demo\DemoAdsSeeder;
use Database\Seeders\Demo\DemoBookingSeeder;
use Database\Seeders\Demo\DemoCallSeeder;
use Database\Seeders\Demo\DemoConstructionSeeder;
use Database\Seeders\Demo\DemoDocumentSeeder;
use Database\Seeders\Demo\DemoExpenseSeeder;
use Database\Seeders\Demo\DemoSiteVisitSeeder;
use Database\Seeders\Demo\DemoTargetSeeder;
use Database\Seeders\Demo\DemoTaskSeeder;
use Database\Seeders\Demo\DemoTeamSeeder;
use Database\Seeders\Demo\DemoWhatsAppSeeder;
use Database\Seeders\FollowUpSeeder;
use Database\Seeders\InquirySeeder;
use Database\Seeders\LeadSeeder;
use Database\Seeders\ProjectSeeder;
use Database\Seeders\PropertySeeder;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Throwable;

/**
 * Fills a demo group with sample data across every section, so the CRM can
 * be shown as it looks in use:
 *
 *   php artisan irifly:demo-data demo@irifly.com
 *
 * Each section is filled only if it is empty, so running it again adds
 * nothing twice. It never creates a login anyone can use: the sample team
 * gets random passwords. It refuses a group that does not look like a demo
 * unless told otherwise, so a real customer's data is never mixed with
 * sample records.
 */
class FillDemoData extends Command
{
    /** @var string */
    protected $signature = 'irifly:demo-data
        {email : The owner or admin of the demo group}
        {--any-group : Allow a group whose name or owner email does not contain "demo"}
        {--yes : Do not ask for confirmation}';

    /** @var string */
    protected $description = 'Fill a demo group with sample leads, sales, payments, site visits, documents, expenses, tasks and construction data';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        $owner = User::query()->where('email', $email)->first();
        $company = $owner?->company;

        if ($owner === null || $company === null) {
            $this->error("No group found for {$email}. Create the group and sign in as that user once first.");

            return self::FAILURE;
        }

        if (! in_array($owner->role, [UserRole::Owner, UserRole::Admin], true)) {
            $this->error("{$email} is not an owner or admin of {$company->name}.");

            return self::FAILURE;
        }

        $looksLikeDemo = str_contains(strtolower($company->name), 'demo') || str_contains($email, 'demo');

        if (! $looksLikeDemo && ! $this->option('any-group')) {
            $this->error("\"{$company->name}\" does not look like a demo group. Sample data would mix with real records.");
            $this->line('If you are sure, run it again with --any-group.');

            return self::FAILURE;
        }

        $this->info("Group: {$company->name}, plan: ".($company->plan->name ?? 'none'));
        $this->table(['Section', 'Records now'], $this->counts($company->id));

        if (! $this->option('yes') && ! $this->confirm("Add sample data to {$company->name}? Sections that already have data are left as they are.")) {
            $this->line('Nothing changed.');

            return self::SUCCESS;
        }

        // Act as the owner, so every record is stamped with this group and
        // the same rules apply as on screen.
        Auth::setUser($owner);

        try {
            $this->fill($company, $owner);
        } catch (Throwable $e) {
            $this->error('Stopped: '.$e->getMessage());
            $this->line('Sections finished before this stay in place. Fix the cause and run the command again; it carries on where it stopped.');

            return self::FAILURE;
        }

        $this->newLine();
        $this->table(['Section', 'Records now'], $this->counts($company->id));

        $locked = array_filter([Module::Deals, Module::Tasks, Module::SiteVisits, Module::Documents, Module::Expenses, Module::Construction, Module::Reports], fn (Module $m): bool => ! $company->hasModule($m));
        if ($locked !== []) {
            $this->warn('On this plan these stay locked: '.implode(', ', array_map(fn (Module $m): string => $m->label(), $locked)).'. Move the group to Enterprise in the super admin to show everything.');
        }

        return self::SUCCESS;
    }

    private function fill(Company $company, User $owner): void
    {
        // Marks the group as a demo, which lets it use demo integrations such as the demo WhatsApp account.
        $company->forceFill(['is_demo' => true])->save();

        $team = app(DemoTeamSeeder::class)->run($company, $owner);
        $this->step('Sales team', $team['added'], 'people');
        $agents = $team['team'] === [] ? [$owner] : $team['team'];
        $sample = ['company' => $company, 'owner' => $owner, 'agents' => $agents];

        // The lead seeder adds its sixty leads every time it runs, so it only
        // runs on a group that has next to none.
        $this->seeded('Leads', Lead::class, $company->id, function () use ($company, $sample): void {
            if (self::total(Lead::class, $company->id) < 15) {
                app()->call([app(LeadSeeder::class), 'run'], $sample);
            }
        });

        $this->seeded('Customers', Customer::class, $company->id, fn () => app()->call([app(CustomerSeeder::class), 'run'], $sample));
        $this->seeded('Properties', Property::class, $company->id, fn () => app()->call([app(PropertySeeder::class), 'run'], $sample));
        $this->seeded('Inquiries', Inquiry::class, $company->id, fn () => app()->call([app(InquirySeeder::class), 'run'], $sample));
        $this->seeded('Projects and units', Project::class, $company->id, fn () => app()->call([app(ProjectSeeder::class), 'run'], ['company' => $company, 'owner' => $owner]));
        $this->seeded('Follow-ups', FollowUp::class, $company->id, fn () => app()->call([app(FollowUpSeeder::class), 'run'], ['company' => $company, 'owner' => $owner]));

        $this->step('Tasks', app(DemoTaskSeeder::class)->run($company, $owner, $agents));
        $this->step('Sales and payments', app(DemoBookingSeeder::class)->run($company, $owner, $agents), 'sales');
        $this->step('Sales targets', app(DemoTargetSeeder::class)->run($company, $owner, $agents), 'targets');
        $this->step('Site visits', app(DemoSiteVisitSeeder::class)->run($company, $owner, $agents), 'visits');
        $this->step('Documents', app(DemoDocumentSeeder::class)->run($company, $owner), 'sample files');
        $this->step('Expenses', app(DemoExpenseSeeder::class)->run($company, $owner, $agents), 'expenses');

        $this->step('WhatsApp', app(DemoWhatsAppSeeder::class)->run($company, $owner, $agents), 'demo messages');
        $this->step('Ad leads', app(DemoAdsSeeder::class)->run($company, $owner), 'demo leads from ads');
        $this->step('Calls', app(DemoCallSeeder::class)->run($company, $owner, $agents), 'demo calls');

        $site = app(DemoConstructionSeeder::class)->run($company, $owner);
        if ($site === []) {
            $this->step('Construction', 0);
        }
        foreach ($site as $what => $n) {
            $this->step('Construction', $n, $what);
        }
    }

    /**
     * Run a sample seeder; they skip what already exists, so this only reports
     * how many records the section gained.
     *
     * @param  class-string<Model>  $model
     */
    private function seeded(string $label, string $model, int $companyId, callable $run): void
    {
        $before = self::total($model, $companyId);
        $run();
        $this->step($label, self::total($model, $companyId) - $before);
    }

    /** @param  class-string<Model>  $model */
    private static function total(string $model, int $companyId): int
    {
        return $model::query()->where('company_id', $companyId)->count();
    }

    private function step(string $label, int $added, string $what = 'added'): void
    {
        $this->line($added > 0
            ? sprintf('  <info>%s</info>: %d %s', $label, $added, $what)
            : sprintf('  %s: already has data, left as it is', $label));
    }

    /** @return list<array{0: string, 1: int}> */
    private function counts(int $companyId): array
    {
        return [
            ['People', self::total(User::class, $companyId)],
            ['Leads', self::total(Lead::class, $companyId)],
            ['Customers', self::total(Customer::class, $companyId)],
            ['Properties and units', self::total(Property::class, $companyId)],
            ['Projects', self::total(Project::class, $companyId)],
            ['Inquiries', self::total(Inquiry::class, $companyId)],
            ['Follow-ups', self::total(FollowUp::class, $companyId)],
            ['Tasks', self::total(Task::class, $companyId)],
            ['Sales', self::total(Booking::class, $companyId)],
            ['Site visits', self::total(SiteVisit::class, $companyId)],
            ['Documents', self::total(Document::class, $companyId)],
            ['Expenses', self::total(Expense::class, $companyId)],
            ['Construction stages', self::total(ConstructionMilestone::class, $companyId)],
            ['Materials', self::total(Material::class, $companyId)],
        ];
    }
}
