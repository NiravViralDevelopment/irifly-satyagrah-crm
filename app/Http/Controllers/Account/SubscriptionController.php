<?php

namespace App\Http\Controllers\Account;

use App\Actions\Platform\RequestPayment;
use App\Actions\Platform\ReviewPayment;
use App\Enums\BillingCycle;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Admin\ReceiptData;
use App\Http\Controllers\Controller;
use App\Http\Presenters\PlatformPresenter;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Project;
use App\Support\Platform;
use App\Support\Upi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

/**
 * A group's Subscription page (owners and admins): current plan and usage,
 * plans to choose from, and paying by UPI QR. Irifly confirms each UPI payment
 * against its bank account, then the period is extended.
 */
class SubscriptionController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorizeManager($request);
        $company = $request->user()->company()->with('plan')->firstOrFail();

        return Inertia::render('subscription/index', [
            'group' => [
                'name' => $company->name,
                'plan' => $company->plan ? PlatformPresenter::plan($company->plan) : null,
                'billingCycle' => ['value' => $company->billing_cycle->value, 'label' => $company->billing_cycle->label()],
                'subscription' => $company->subscription()->toArray(),
                'usage' => [
                    'users' => $company->activeUserCount(),
                    'userLimit' => $company->userLimit(),
                    'projects' => Project::query()->count(),
                    'projectLimit' => $company->projectLimit(),
                ],
            ],
            'plans' => Plan::query()->where('is_active', true)->where('is_public', true)->orderBy('sort_order')->get()
                ->map(fn (Plan $p): array => PlatformPresenter::plan($p))->all(),
            'open' => ($open = Payment::query()->where('company_id', $company->id)
                ->whereIn('status', [PaymentStatus::Awaiting, PaymentStatus::Submitted, PaymentStatus::Rejected])
                ->latest()->first()) ? PlatformPresenter::payment($open) : null,
            'payments' => Payment::query()->with('verifier')->where('company_id', $company->id)
                ->whereIn('status', [PaymentStatus::Verified, PaymentStatus::Submitted, PaymentStatus::Rejected])
                ->latest()->limit(24)->get()
                ->map(fn (Payment $p): array => PlatformPresenter::payment($p))->all(),
            'gstPercent' => Platform::gstPercent(),
            'upiReady' => Upi::configured(),
            'support' => ['email' => Platform::get('support_email'), 'phone' => Platform::get('support_phone')],
        ]);
    }

    public function store(Request $request, RequestPayment $requestPayment): RedirectResponse
    {
        $this->authorizeManager($request);

        $data = $request->validate([
            'plan_id' => ['required', Rule::exists('plans', 'id')->where('is_active', true)->where('is_public', true)],
            'billing_cycle' => ['required', Rule::enum(BillingCycle::class)],
        ]);

        $plan = Plan::query()->findOrFail($data['plan_id']);
        $cycle = BillingCycle::from($data['billing_cycle']);

        if ($plan->priceFor($cycle) === null) {
            return back()->withErrors(['billing_cycle' => "{$plan->name} is not available ".strtolower($cycle->label()).'.']);
        }

        $company = $request->user()->company;

        if ($company->activeUserCount() > $plan->user_limit + $company->extra_users) {
            return back()->withErrors(['plan_id' => "Your group has {$company->activeUserCount()} active users, more than the {$plan->name} plan allows. Turn some off first, or choose a bigger plan."]);
        }

        $payment = $requestPayment->handle($company, $plan, $cycle, $request->user());

        return to_route('subscription.pay', $payment);
    }

    public function pay(Request $request, Payment $payment): Response
    {
        $this->authorizePayment($request, $payment);

        return Inertia::render('subscription/pay', [
            'payment' => PlatformPresenter::payment($payment),
            'upi' => PlatformPresenter::upi($payment),
            'support' => ['email' => Platform::get('support_email'), 'phone' => Platform::get('support_phone')],
        ]);
    }

    public function submit(Request $request, Payment $payment, ReviewPayment $review): RedirectResponse
    {
        $this->authorizePayment($request, $payment);

        $data = $request->validate([
            'transaction_reference' => ['required', 'string', 'regex:/^[A-Za-z0-9]{6,30}$/'],
            'proof' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'transaction_reference.required' => 'Enter the UPI reference number (UTR) from your payment app.',
            'transaction_reference.regex' => 'The UPI reference is 6 to 30 letters and numbers, usually 12 digits.',
            'proof.image' => 'Upload a screenshot (JPG, PNG or WebP).',
        ]);

        try {
            $review->submit($payment, $data['transaction_reference'], $request->file('proof'), $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['transaction_reference' => $e->getMessage()]);
        }

        $this->toast('Thank you. Irifly will confirm the payment, usually within a working day, and email you.');

        return to_route('subscription.index');
    }

    public function cancel(Request $request, Payment $payment): RedirectResponse
    {
        $this->authorizePayment($request, $payment);
        abort_unless($payment->status === PaymentStatus::Awaiting, 422);

        $payment->forceFill(['status' => PaymentStatus::Cancelled])->save();
        $this->toast('Payment cancelled.');

        return to_route('subscription.index');
    }

    public function receipt(Request $request, Payment $payment): Response
    {
        $this->authorizePayment($request, $payment);

        return Inertia::render('subscription/receipt', ReceiptData::for($payment));
    }

    /** Owners and admins look after the subscription. */
    private function authorizeManager(Request $request): void
    {
        abort_unless($request->user()?->canManageTeam(), 403);
    }

    private function authorizePayment(Request $request, Payment $payment): void
    {
        $this->authorizeManager($request);
        abort_unless($payment->company_id === $request->user()->company_id, 404);
    }
}
