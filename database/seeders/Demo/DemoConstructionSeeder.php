<?php

namespace Database\Seeders\Demo;

use App\Actions\Construction\MoveStock;
use App\Actions\Construction\ReceivePurchaseOrder;
use App\Actions\Construction\SaveMilestone;
use App\Actions\Construction\SavePurchaseOrder;
use App\Enums\InspectionResult;
use App\Enums\MaterialCategory;
use App\Enums\MaterialUnit;
use App\Enums\MilestoneStatus;
use App\Enums\PartyKind;
use App\Enums\SiteExpenseCategory;
use App\Models\Company;
use App\Models\ConstructionMilestone;
use App\Models\ConstructionParty;
use App\Models\LabourEntry;
use App\Models\Material;
use App\Models\Project;
use App\Models\PurchaseOrder;
use App\Models\QualityInspection;
use App\Models\SiteExpense;
use App\Models\User;
use App\Support\Quantity;
use App\Support\References;
use Carbon\CarbonImmutable;

/**
 * Two sites in progress: stages with their progress reports, contractors and
 * vendors, daily labour, site expenses, quality checks, and materials bought
 * on purchase orders, delivered, issued to the work and counted. Stock moves
 * through the same actions as the screens, so every balance is explained.
 */
final class DemoConstructionSeeder
{
    /** kind, name, trade, contact, mobile, city, GSTIN */
    private const PARTIES = [
        [PartyKind::Contractor, 'Patil Civil Works', 'Civil and RCC', 'Sanjay Patil', '9822014471', 'Mumbai', '27AAKFP4021K1Z3'],
        [PartyKind::Contractor, 'Shree Ganesh Electricals', 'Electrical', 'Mahesh Gaikwad', '9819340027', 'Thane', '27ABZPG7710M1Z9'],
        [PartyKind::Contractor, 'AquaFlow Plumbing', 'Plumbing and drainage', 'Irfan Qureshi', '9867105532', 'Mumbai', null],
        [PartyKind::Contractor, 'Deshmukh Fabricators', 'Fabrication and railings', 'Ajay Deshmukh', '9923871164', 'Pune', '27AFDPD3349N1Z1'],
        [PartyKind::Vendor, 'Shree Traders', 'Cement', 'Ramesh Agarwal', '9820551190', 'Mumbai', '27AAHFS9126P1ZQ'],
        [PartyKind::Vendor, 'Mahalaxmi Steel', 'TMT steel', 'Kailash Jain', '9833267704', 'Mumbai', '27AABCM5531L1Z7'],
        [PartyKind::Vendor, 'Konkan Sand Suppliers', 'Sand and aggregate', 'Prakash Sawant', '9764120983', 'Panvel', null],
        [PartyKind::Vendor, 'BuildMart Hardware', 'Blocks, hardware and safety', 'Nitin Shah', '9930448812', 'Thane', '27AAGCB2207F1Z5'],
    ];

    /** name, code, unit, category, usual rate ₹, reorder level, HSN */
    private const MATERIALS = [
        ['OPC 53 grade cement', 'CEM-53', MaterialUnit::Bag, MaterialCategory::Cement, 410, 150, '25232930'],
        ['PPC cement', 'CEM-PPC', MaterialUnit::Bag, MaterialCategory::Cement, 385, 80, '25232930'],
        ['TMT bars 12 mm', 'TMT-12', MaterialUnit::Ton, MaterialCategory::Steel, 64_000, 4, '72142090'],
        ['TMT bars 8 mm', 'TMT-08', MaterialUnit::Ton, MaterialCategory::Steel, 66_500, 2, '72142090'],
        ['River sand', 'SND-RV', MaterialUnit::Brass, MaterialCategory::Aggregate, 6_000, 6, '25059000'],
        ['20 mm aggregate', 'AGG-20', MaterialUnit::Brass, MaterialCategory::Aggregate, 5_200, 6, '25171010'],
        ['AAC blocks 600x200x150', 'AAC-150', MaterialUnit::Nos, MaterialCategory::Bricks, 62, 2_000, '68101110'],
        ['Binding wire', 'BW-18', MaterialUnit::Kg, MaterialCategory::Hardware, 85, 100, '72171010'],
        ['Shuttering plywood 12 mm', 'PLY-12', MaterialUnit::Nos, MaterialCategory::Timber, 1_650, 40, '44123100'],
        ['Safety helmets', 'SAF-HLM', MaterialUnit::Nos, MaterialCategory::Safety, 220, 25, '65061010'],
    ];

    /**
     * Stages: name, weight, start (days from the project's start), length in days, progress today, contractor.
     * Lakeview Towers began 14 months ago; Palm Grove 7.
     */
    private const STAGES = [
        'Lakeview Towers' => [420, [
            ['Excavation and foundation', 8, 0, 75, 100, 0],
            ['Plinth and basement', 6, 70, 60, 100, 0],
            ['Podium slabs', 10, 125, 70, 100, 0],
            ['Floor slabs 1 to 10', 18, 190, 120, 100, 0],
            ['Floor slabs 11 to 20', 18, 305, 120, 70, 0],
            ['Blockwork', 12, 330, 80, 35, 0],
            ['Electrical and plumbing rough-in', 10, 370, 120, 15, 1],
            ['Plaster and finishes', 12, 470, 150, 0, null],
            ['External works and landscaping', 6, 600, 90, 0, null],
        ]],
        'Palm Grove' => [210, [
            ['Site clearing and survey', 5, 0, 20, 100, 0],
            ['Villa foundations', 15, 20, 70, 100, 0],
            ['Villa shells', 30, 85, 150, 55, 0],
            ['Roofing and waterproofing', 15, 200, 60, 0, 3],
            ['Services', 15, 240, 90, 0, 2],
            ['Finishes', 15, 300, 120, 0, null],
            ['Landscaping', 5, 400, 45, 0, null],
        ]],
    ];

    public function __construct(
        private SaveMilestone $milestones,
        private SavePurchaseOrder $orders,
        private ReceivePurchaseOrder $deliveries,
        private MoveStock $stock,
    ) {}

    /**
     * @return array<string, int> what was added, by kind
     */
    public function run(Company $company, User $owner): array
    {
        if (ConstructionMilestone::query()->where('company_id', $company->id)->exists()) {
            return [];
        }

        $projects = $this->projects($company);

        if ($projects === []) {
            return [];
        }

        $today = CarbonImmutable::now($company->timezone ?: 'Asia/Kolkata')->startOfDay();
        $parties = $this->parties($company, $owner);
        $contractors = array_values(array_filter($parties, fn (ConstructionParty $p): bool => $p->kind === PartyKind::Contractor));
        $vendors = array_values(array_filter($parties, fn (ConstructionParty $p): bool => $p->kind === PartyKind::Vendor));
        $materials = $this->materials($company, $owner);

        $added = ['contractors and vendors' => count($parties), 'materials' => count($materials), 'stages' => 0, 'labour days' => 0, 'site expenses' => 0, 'quality checks' => 0, 'purchase orders' => 0, 'stock entries' => 0];

        foreach (self::STAGES as $plan => [$startedAgo, $stages]) {
            $project = $projects[$plan] ?? null;

            if ($project === null) {
                continue;
            }

            $start = $today->subDays($startedAgo);
            $made = [];

            foreach ($stages as [$name, $weight, $offset, $length, $progress, $contractor]) {
                $made[] = $this->stage($project, $owner, $start, $today, $name, $weight, $offset, $length, $progress, $contractor === null ? null : $contractors[$contractor] ?? null);
                $added['stages']++;
            }

            $running = array_values(array_filter($made, fn (ConstructionMilestone $m): bool => $m->status === MilestoneStatus::InProgress));
            $added['labour days'] += $this->labour($project, $owner, $today, $contractors, $running, $plan === 'Lakeview Towers');
            $added['site expenses'] += $this->expenses($company, $project, $owner, $today, $vendors, $running);
            $added['quality checks'] += $this->inspections($project, $owner, $today, $made);
            [$orders, $entries] = $this->purchasing($project, $owner, $today, $vendors, $materials, $running, $plan === 'Lakeview Towers');
            $added['purchase orders'] += $orders;
            $added['stock entries'] += $entries;
        }

        return $added;
    }

    /** @return array<string, Project> plan name => project */
    private function projects(Company $company): array
    {
        $found = [];

        foreach (array_keys(self::STAGES) as $name) {
            $project = Project::query()->where('company_id', $company->id)->where('name', $name)->first();

            if ($project !== null) {
                $found[$name] = $project;
            }
        }

        return $found;
    }

    /** @return list<ConstructionParty> */
    private function parties(Company $company, User $owner): array
    {
        $out = [];

        foreach (self::PARTIES as [$kind, $name, $trade, $contact, $mobile, $city, $gstin]) {
            $party = ConstructionParty::query()->where('company_id', $company->id)->where('name', $name)->first() ?? new ConstructionParty;

            if (! $party->exists) {
                $party->forceFill([
                    'company_id' => $company->id,
                    'kind' => $kind,
                    'name' => $name,
                    'trade' => $trade,
                    'contact_person' => $contact,
                    'mobile' => '+91'.$mobile,
                    'gstin' => $gstin,
                    'city' => $city,
                    'is_active' => true,
                    'created_by' => $owner->id,
                ])->save();
            }

            $out[] = $party;
        }

        return $out;
    }

    /** @return array<string, Material> code => material */
    private function materials(Company $company, User $owner): array
    {
        $out = [];

        foreach (self::MATERIALS as [$name, $code, $unit, $category, $rate, $reorder, $hsn]) {
            $material = Material::query()->where('company_id', $company->id)->where('name', $name)->first() ?? new Material;

            if (! $material->exists) {
                $material->forceFill([
                    'company_id' => $company->id,
                    'name' => $name,
                    'code' => $code,
                    'unit' => $unit,
                    'category' => $category,
                    'hsn' => $hsn,
                    'rate' => $rate * 100,
                    'reorder_level' => $reorder * Quantity::SCALE,
                    'is_active' => true,
                    'created_by' => $owner->id,
                ])->save();
            }

            $out[$code] = $material;
        }

        return $out;
    }

    /** A stage, with the progress reports that brought it to where it is today. */
    private function stage(Project $project, User $owner, CarbonImmutable $start, CarbonImmutable $today, string $name, int $weight, int $offset, int $length, int $progress, ?ConstructionParty $contractor): ConstructionMilestone
    {
        $plannedStart = $start->addDays($offset);
        $plannedEnd = $plannedStart->addDays($length);

        $milestone = $this->milestones->create([
            'project_id' => $project->id,
            'name' => $name,
            'status' => MilestoneStatus::NotStarted,
            'weight' => $weight,
            'planned_start' => $plannedStart->toDateString(),
            'planned_end' => $plannedEnd->toDateString(),
            'contractor_id' => $contractor?->id,
            'progress' => 0,
        ], $owner);

        if ($progress === 0) {
            return $milestone;
        }

        // Started a few days late, as stages do; finished stages end a little
        // after plan, running ones report every few weeks up to today.
        $began = $plannedStart->addDays(4);
        $lastReport = $progress >= 100 ? $plannedEnd->addDays(6) : $today->subDays(2);
        $steps = $progress >= 100 ? [35, 70, 100] : [(int) round($progress / 3), (int) round($progress * 2 / 3), $progress];
        $span = max(3, $began->diffInDays($lastReport));

        foreach ($steps as $n => $value) {
            if ($value <= 0) {
                continue;
            }

            $on = $n === 2 ? $lastReport : $began->addDays((int) ($span * ($n + 1) / 3));
            $this->milestones->report($milestone, $value, $on->min($today)->toDateString(), [
                'Shuttering and reinforcement checked before the pour.',
                'Work moving to plan. Labour strength steady.',
                $value >= 100 ? 'Stage complete and handed over.' : 'Progress measured on site.',
            ][$n], $owner);
        }

        return $milestone->refresh();
    }

    /**
     * Day labour on working days over the last six weeks.
     *
     * @param  list<ConstructionParty>  $contractors
     * @param  list<ConstructionMilestone>  $running
     */
    private function labour(Project $project, User $owner, CarbonImmutable $today, array $contractors, array $running, bool $big): int
    {
        $days = 0;

        for ($back = 42; $back >= 1; $back--) {
            $day = $today->subDays($back);

            if ($day->isSunday() || (! $big && $back % 2 === 1)) {
                continue;
            }

            $skilled = ($big ? 11 : 5) + $back % 5;
            $unskilled = ($big ? 24 : 10) + ($back * 3) % 7;
            $skilledRate = ($big ? 950 : 850) * 100;
            $unskilledRate = ($big ? 650 : 600) * 100;

            $entry = new LabourEntry;
            $entry->forceFill([
                'company_id' => $project->company_id,
                'project_id' => $project->id,
                'contractor_id' => $contractors[0]->id ?? null,
                'milestone_id' => $running === [] ? null : $running[$back % count($running)]->id,
                'worked_on' => $day->toDateString(),
                'skilled' => $skilled,
                'unskilled' => $unskilled,
                'skilled_rate' => $skilledRate,
                'unskilled_rate' => $unskilledRate,
                'amount' => LabourEntry::costOf($skilled, $skilledRate, $unskilled, $unskilledRate),
                'notes' => $back % 9 === 0 ? 'Half day lost to rain.' : null,
                'created_by' => $owner->id,
            ])->save();

            $days++;
        }

        return $days;
    }

    /**
     * @param  list<ConstructionParty>  $vendors
     * @param  list<ConstructionMilestone>  $running
     */
    private function expenses(Company $company, Project $project, User $owner, CarbonImmutable $today, array $vendors, array $running): int
    {
        /** days ago, category, title, amount ₹, mode, bill */
        $rows = [
            [38, SiteExpenseCategory::Equipment, 'JCB hire, 3 days', 54_000, 'bank_transfer', 'JCB/2611'],
            [33, SiteExpenseCategory::Utilities, 'Temporary electricity connection, monthly bill', 38_420, 'bank_transfer', 'MSEDCL-88412'],
            [29, SiteExpenseCategory::Transport, 'Tempo hire for shuttering material', 7_500, 'upi', null],
            [24, SiteExpenseCategory::Equipment, 'Concrete pump hire for slab pour', 42_000, 'bank_transfer', 'CP/1129'],
            [21, SiteExpenseCategory::Professional, 'Structural consultant site visit', 25_000, 'bank_transfer', 'SC/2026/41'],
            [17, SiteExpenseCategory::Utilities, 'Water tanker supply, 12 loads', 14_400, 'cash', null],
            [12, SiteExpenseCategory::Permits, 'Plinth checking certificate fee', 18_750, 'bank_transfer', 'MC/PC/7781'],
            [9, SiteExpenseCategory::Equipment, 'Mixer and vibrator repair', 6_800, 'upi', null],
            [6, SiteExpenseCategory::Transport, 'Debris removal, 4 trips', 9_600, 'cash', null],
            [3, SiteExpenseCategory::Other, 'Site office stationery and first aid', 3_250, 'upi', null],
            [1, SiteExpenseCategory::Utilities, 'Diesel for generator, 200 litres', 19_200, 'upi', 'HP/55102'],
        ];

        foreach ($rows as $n => [$ago, $category, $title, $rupees, $mode, $bill]) {
            $expense = new SiteExpense;
            $expense->forceFill([
                'company_id' => $company->id,
                'project_id' => $project->id,
                'milestone_id' => $running === [] || $n % 3 !== 0 ? null : $running[$n % count($running)]->id,
                'party_id' => $category === SiteExpenseCategory::Equipment ? ($vendors[3]->id ?? null) : null,
                'reference' => References::next(SiteExpense::class, $company->id, 'SEX'),
                'category' => $category,
                'title' => $title,
                'amount' => $rupees * 100,
                'spent_on' => $today->subDays($ago)->toDateString(),
                'paid_mode' => $mode,
                'bill_number' => $bill,
                'created_by' => $owner->id,
            ])->save();
        }

        return count($rows);
    }

    /**
     * @param  list<ConstructionMilestone>  $stages
     */
    private function inspections(Project $project, User $owner, CarbonImmutable $today, array $stages): int
    {
        $checks = [
            [0, 'Foundation reinforcement before pour', InspectionResult::Passed, 'Bar spacing and cover as per drawings.', null],
            [1, 'Plinth beam levels', InspectionResult::Passed, 'Levels within 5 mm across all grids.', null],
            [2, 'Slab cube test, 28 days', InspectionResult::Passed, 'Average 34.2 N/mm², above M30 requirement.', null],
            [2, 'Slab reinforcement, latest pour', InspectionResult::Rework, 'Cover blocks missing in two bays near the lift core.', 3],
            [3, 'Blockwork line and level', InspectionResult::Pending, null, 5],
            [3, 'Waterproofing of terrace trial patch', InspectionResult::Failed, 'Ponding test showed seepage at two joints.', 7],
        ];

        $added = 0;
        foreach ($checks as $n => [$stage, $title, $result, $findings, $recheck]) {
            $milestone = $stages[min($stage + ($n > 3 ? 2 : 0), count($stages) - 1)];
            $on = $today->subDays(40 - $n * 7);

            $check = new QualityInspection;
            $check->forceFill([
                'company_id' => $project->company_id,
                'project_id' => $project->id,
                'milestone_id' => $milestone->id,
                'title' => $title,
                'inspected_on' => $on->toDateString(),
                'result' => $result,
                'inspector' => $n % 2 === 0 ? 'Er. Vinod Kale, site engineer' : 'Third-party QA, Structwel',
                'findings' => $findings,
                'recheck_on' => $recheck === null ? null : $today->addDays($recheck)->toDateString(),
                'created_by' => $owner->id,
            ])->save();
            $added++;
        }

        return $added;
    }

    /**
     * Orders placed, delivered in part or in full, and the material then
     * issued to the work, returned, and counted. Returns [orders, entries].
     *
     * @param  list<ConstructionParty>  $vendors
     * @param  array<string, Material>  $materials
     * @param  list<ConstructionMilestone>  $running
     * @return array{0: int, 1: int}
     */
    private function purchasing(Project $project, User $owner, CarbonImmutable $today, array $vendors, array $materials, array $running, bool $big): array
    {
        $q = fn (int|float $n): int => (int) round($n * Quantity::SCALE);
        $m = fn (string $code): Material => $materials[$code];
        $scale = $big ? 1 : 0.4;
        $orders = 0;
        $entries = 0;

        $order = function (int $vendor, int $daysAgo, ?int $expectedIn, array $lines, string $status) use ($project, $owner, $today, $vendors, &$orders): PurchaseOrder {
            $items = array_map(fn (array $l): array => ['material_id' => $l[0]->id, 'quantity' => $l[1], 'rate' => $l[2] * 100], $lines);
            $subtotal = array_sum(array_map(fn (array $i): int => intdiv($i['rate'] * $i['quantity'], Quantity::SCALE), $items));

            $po = $this->orders->create([
                'project_id' => $project->id,
                'vendor_id' => $vendors[$vendor]->id ?? null,
                'ordered_on' => $today->subDays($daysAgo)->toDateString(),
                'expected_on' => $expectedIn === null ? null : $today->subDays($daysAgo)->addDays($expectedIn)->toDateString(),
                // GST at 18% on materials, plus freight.
                'tax' => intdiv($subtotal * 18, 100),
                'other_charges' => 4_500_00,
                'delivery_to' => 'Site store, '.$project->name,
                'terms' => 'Payment 30 days from delivery. Rates include unloading at site.',
                'items' => $items,
            ], $owner);

            if ($status !== 'draft') {
                $this->orders->send($po);
            }

            if ($status === 'cancelled') {
                $this->orders->cancel($po);
            }

            $orders++;

            return $po->refresh();
        };

        $receive = function (PurchaseOrder $po, int $daysAgo, array $byMaterial, string $challan) use ($owner, $today, &$entries): void {
            $lines = [];
            foreach ($po->items as $item) {
                if (isset($byMaterial[$item->material_id])) {
                    $lines[] = ['item_id' => $item->id, 'quantity' => $byMaterial[$item->material_id]];
                }
            }
            $entries += $this->deliveries->receive($po, $lines, ['happened_on' => $today->subDays($daysAgo)->toDateString(), 'challan' => $challan], $owner);
        };

        $move = function (string $kind, Material $material, int $quantity, int $daysAgo, ?string $to = null, ?string $note = null) use ($project, $owner, $today, $running, &$entries): void {
            $this->stock->record([
                'project_id' => $project->id,
                'material_id' => $material->id,
                'kind' => $kind,
                'quantity' => $quantity,
                'happened_on' => $today->subDays($daysAgo)->toDateString(),
                'milestone_id' => $kind === 'issue' && $running !== [] ? $running[$daysAgo % count($running)]->id : null,
                'issued_to' => $to,
                'notes' => $note,
            ], $owner);
            $entries++;
        };

        // Cement and sand, ordered six weeks ago and delivered in two lots.
        $po1 = $order(0, 44, 7, [[$m('CEM-53'), $q(600 * $scale), 405], [$m('SND-RV'), $q(24 * $scale), 5_900]], 'sent');
        $receive($po1, 40, [$m('CEM-53')->id => $q(300 * $scale), $m('SND-RV')->id => $q(12 * $scale)], 'CH-'.(7_700 + $project->id));
        $receive($po1, 33, [$m('CEM-53')->id => $q(300 * $scale), $m('SND-RV')->id => $q(12 * $scale)], 'CH-'.(7_790 + $project->id));

        // Steel, part delivered; the rest is due.
        $po2 = $order(1, 22, 10, [[$m('TMT-12'), $q(16 * $scale), 63_500], [$m('TMT-08'), $q(5 * $scale), 66_000], [$m('BW-18'), $q(250 * $scale), 84]], 'sent');
        $receive($po2, 15, [$m('TMT-12')->id => $q(10 * $scale), $m('BW-18')->id => $q(250 * $scale)], 'MS/'.(31_400 + $project->id));

        // Aggregate and blocks, sent this week; one order still a draft.
        $order(2, 6, 5, [[$m('AGG-20'), $q(18 * $scale), 5_150]], 'sent');
        $order(3, 3, 7, [[$m('AAC-150'), $q(8_000 * $scale), 61], [$m('SAF-HLM'), $q(40), 210]], 'sent');
        $order(3, 0, null, [[$m('PLY-12'), $q(120 * $scale), 1_620]], 'draft');

        if ($big) {
            // Ordered from the wrong vendor and called off.
            $order(0, 28, 5, [[$m('CEM-PPC'), $q(200), 390]], 'cancelled');
        }

        // Issued to the work through the month, a return, and a count.
        foreach ([30, 26, 21, 16, 11, 7, 3] as $n => $ago) {
            $move('issue', $m('CEM-53'), $q((60 + 10 * ($n % 3)) * $scale), $ago, 'Patil Civil Works');
        }
        foreach ([29, 18, 8] as $ago) {
            $move('issue', $m('SND-RV'), $q(5 * $scale), $ago, 'Patil Civil Works');
        }
        $move('issue', $m('TMT-12'), $q(6 * $scale), 12, 'Bar bending yard');
        $move('issue', $m('BW-18'), $q(120 * $scale), 12, 'Bar bending yard');
        $move('return', $m('CEM-53'), $q(8 * $scale), 6, null, 'Unused after the lift core pour.');
        $move('adjustment', $m('CEM-53'), -$q(3), 2, null, 'Counted on site: three bags spoiled by rain.');

        return [$orders, $entries];
    }
}
