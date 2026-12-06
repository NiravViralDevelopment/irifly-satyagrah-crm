<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Platform\CreateGroup;
use App\Enums\BillingCycle;
use App\Enums\Module;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Presenters\PlatformPresenter;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Project;
use App\Models\Property;
use App\Models\User;
use App\Support\Audit;
use App\Support\IndianInput;
use App\Support\Platform;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/** Groups (the platform's clients): list, open a new account, and manage one. */
class GroupController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'plan' => ['nullable', 'integer'],
            'phase' => ['nullable', 'string', 'max:20'],
        ]);

        $groups = self::withStats(Company::query())
            ->when($filters['q'] ?? null, function (Builder $q, string $term): void {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term).'%';
                $q->where(fn (Builder $w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)
                    ->orWhere('city', 'like', $like)->orWhere('phone', 'like', $like)
                    ->orWhereHas('users', fn (Builder $u) => $u->where('email', 'like', $like)));
            })
            ->when($filters['plan'] ?? null, fn (Builder $q, int $plan) => $q->where('plan_id', $plan))
            ->latest()
            ->get()
            ->map(fn (Company $c): array => PlatformPresenter::group($c))
            ->when($filters['phase'] ?? null, fn ($list, string $phase) => $list->filter(fn (array $g): bool => $g['subscription']['phase'] === $phase))
            ->values();

        return Inertia::render('admin/groups/index', [
            'groups' => $groups->all(),
            'filters' => (object) array_filter($filters),
            'plans' => Plan::query()->orderBy('sort_order')->get()->map(fn (Plan $p): array => PlatformPresenter::plan($p))->all(),
            'options' => PlatformPresenter::options(),
            'defaults' => ['trialDays' => Platform::trialDays(), 'gstPercent' => Platform::gstPercent()],
        ]);
    }

    public function store(Request $request, CreateGroup $create): RedirectResponse
    {
        $request->merge([
            'payment_amount' => IndianInput::rupees($request->input('payment_amount')),
            'owner_email' => strtolower(trim((string) $request->input('owner_email'))),
            'owner_phone' => IndianInput::mobileDigits($request->input('owner_phone')),
            'gstin' => $request->filled('gstin') ? strtoupper(trim((string) $request->input('gstin'))) : null,
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'city' => ['nullable', 'string', 'max:100'],
            'gstin' => ['nullable', 'regex:/^\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'],
            'address' => ['nullable', 'string', 'max:255'],
            'plan_id' => ['required', Rule::exists('plans', 'id')],
            'billing_cycle' => ['required', Rule::enum(BillingCycle::class)],
            'start_as' => ['required', Rule::in(['paid', 'trial'])],
            'starts_on' => ['required', 'date'],
            'periods' => ['required_if:start_as,paid', 'nullable', 'integer', 'min:1', 'max:36'],
            'trial_days' => ['required_if:start_as,trial', 'nullable', 'integer', 'min:1', 'max:90'],
            'extra_users' => ['nullable', 'integer', 'min:0', 'max:500'],
            'owner_name' => ['required', 'string', 'max:120'],
            'owner_email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'owner_phone' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'owner_password' => ['required', 'string', Password::defaults()],
            'record_payment' => ['boolean'],
            'payment_amount' => ['required_if:record_payment,true', 'nullable', 'integer', 'min:1'],
            'payment_method' => ['required_if:record_payment,true', 'nullable', Rule::enum(PaymentMethod::class)],
            'payment_reference' => ['nullable', 'string', 'max:60'],
            'paid_on' => ['nullable', 'date', 'before_or_equal:today'],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
        ], [
            'owner_email.unique' => 'Someone already uses this email in Irifly.',
            'gstin.regex' => 'Enter a 15-character GSTIN, such as 27ABCDE1234F1Z5.',
            'owner_phone.regex' => 'Enter a 10-digit Indian mobile number.',
            'payment_amount.required_if' => 'Enter the amount received, before GST.',
        ]);

        $data['owner_phone'] = isset($data['owner_phone']) ? '+91'.$data['owner_phone'] : null;
        $data['payment_amount'] = isset($data['payment_amount']) ? $data['payment_amount'] * 100 : null;
        $data['gstin'] = isset($data['gstin']) ? strtoupper($data['gstin']) : null;

        ['company' => $company, 'owner' => $owner] = $create->handle($data, $request->user());

        $this->toast("{$company->name} is ready. {$owner->name} can sign in with {$owner->email}.");

        return to_route('admin.groups.show', $company);
    }

    public function show(Company $group): Response
    {
        $group->load('plan');
        $id = $group->id;
        $count = fn (string $model): int => $model::withoutGlobalScopes()->where('company_id', $id)->whereNull('deleted_at')->count();

        return Inertia::render('admin/groups/show', [
            'group' => [
                ...PlatformPresenter::group(self::withStats(Company::query())->findOrFail($id)),
                'contactName' => $group->contact_name,
                'gstin' => $group->gstin,
                'address' => $group->address,
                'timezone' => $group->timezone,
                'trialEndsAt' => $group->trial_ends_at?->toIso8601String(),
                'currentPeriodEndsAt' => $group->current_period_ends_at?->toIso8601String(),
                'extraUsers' => $group->extra_users,
                'statusReason' => $group->status_reason,
                'adminNotes' => $group->admin_notes,
                'moduleOverrides' => (object) ($group->module_overrides ?? []),
                'modules' => array_map(fn (Module $m): string => $m->value, $group->modules()),
            ],
            'usage' => [
                'leads' => $count(Lead::class),
                'customers' => $count(Customer::class),
                'listings' => $count(Property::class),
                'inquiries' => $count(Inquiry::class),
            ],
            'users' => User::query()->where('company_id', $id)
                ->orderByRaw("case role when 'owner' then 0 when 'admin' then 1 when 'manager' then 2 else 3 end")->orderBy('name')->get()
                ->map(fn (User $u): array => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'phone' => $u->phone,
                    'role' => $u->role ? ['value' => $u->role->value, 'label' => $u->role->label()] : null,
                    'isActive' => (bool) $u->is_active,
                    'lastLoginAt' => $u->last_login_at?->toIso8601String(),
                ])->all(),
            'projects' => Project::query()->where('company_id', $id)
                ->withCount(['properties', 'leads', 'inquiries'])->orderBy('name')->get()
                ->map(fn (Project $p): array => PlatformPresenter::project($p))->all(),
            'payments' => Payment::query()->with(['verifier', 'requester'])->where('company_id', $id)->latest()->limit(50)->get()
                ->map(fn (Payment $p): array => PlatformPresenter::payment($p))->all(),
            'activity' => AuditLog::query()->with(['user', 'company'])->where('company_id', $id)->latest('created_at')->latest('id')->limit(50)->get()
                ->map(fn (AuditLog $l): array => PlatformPresenter::audit($l))->all(),
            'plans' => Plan::query()->orderBy('sort_order')->get()->map(fn (Plan $p): array => PlatformPresenter::plan($p))->all(),
            'roles' => array_map(fn (UserRole $r): array => ['value' => $r->value, 'label' => $r->label()], UserRole::cases()),
            'options' => PlatformPresenter::options(),
            'gstPercent' => Platform::gstPercent(),
        ]);
    }

    public function update(Request $request, Company $group): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'city' => ['nullable', 'string', 'max:100'],
            'gstin' => ['nullable', 'regex:/^\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/i'],
            'address' => ['nullable', 'string', 'max:255'],
            'timezone' => ['required', 'timezone'],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
        ], ['gstin.regex' => 'Enter a 15-character GSTIN, such as 27ABCDE1234F1Z5.']);

        $data['gstin'] = isset($data['gstin']) ? strtoupper($data['gstin']) : null;
        $group->forceFill($data)->save();
        Audit::log('group.updated', "Details of {$group->name} updated", $group, ['fields' => array_keys($group->getChanges())]);

        $this->toast('Group details saved.');

        return back();
    }

    /**
     * Groups with their plan, user and project counts, and last sign-in.
     *
     * @param  Builder<Company>  $query
     * @return Builder<Company>
     */
    public static function withStats(Builder $query): Builder
    {
        return $query->with('plan')
            ->withCount(['users as active_users_count' => fn (Builder $q) => $q->where('is_active', true), 'projects'])
            ->addSelect(['last_active_at' => User::query()->selectRaw('max(last_login_at)')->whereColumn('users.company_id', 'companies.id')]);
    }
}
