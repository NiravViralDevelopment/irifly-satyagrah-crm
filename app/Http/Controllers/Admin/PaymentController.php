<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Platform\ReviewPayment;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Presenters\PlatformPresenter;
use App\Models\Payment;
use App\Support\CurrentCompany;
use App\Support\Platform;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Every group's payments: check UPI payments against the bank account, and confirm or reject them. */
class PaymentController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['to_verify', ...array_column(PaymentStatus::cases(), 'value')])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $status = $filters['status'] ?? 'to_verify';

        $payments = Payment::query()->with(['company', 'verifier', 'requester'])
            ->when($status === 'to_verify', fn (Builder $q) => $q->where('status', PaymentStatus::Submitted)->oldest('submitted_at'))
            ->when($status !== 'to_verify', fn (Builder $q) => $q->where('status', $status)->latest())
            ->when($filters['q'] ?? null, function (Builder $q, string $term): void {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term).'%';
                $q->where(fn (Builder $w) => $w->where('reference', 'like', $like)
                    ->orWhere('transaction_reference', 'like', $like)
                    ->orWhereHas('company', fn (Builder $c) => $c->where('name', 'like', $like)));
            })
            ->paginate(30)
            ->withQueryString();

        $counts = Payment::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return Inertia::render('admin/payments/index', [
            'payments' => [
                'data' => array_map(fn (Payment $p): array => PlatformPresenter::payment($p, withGroup: true), $payments->items()),
                'meta' => [
                    'currentPage' => $payments->currentPage(),
                    'lastPage' => $payments->lastPage(),
                    'perPage' => $payments->perPage(),
                    'total' => $payments->total(),
                    'from' => $payments->firstItem(),
                    'to' => $payments->lastItem(),
                ],
                'links' => ['prev' => $payments->previousPageUrl(), 'next' => $payments->nextPageUrl()],
            ],
            'counts' => (object) $counts->map(fn ($n): int => (int) $n)->all(),
            'filters' => ['status' => $status, 'q' => $filters['q'] ?? ''],
            'upiConfigured' => Platform::get('upi_vpa') !== '',
        ]);
    }

    public function verify(Request $request, Payment $payment, ReviewPayment $review): RedirectResponse
    {
        $data = $request->validate(['paid_on' => ['nullable', 'date', 'before_or_equal:'.CurrentCompany::today()]]);

        try {
            $review->verify($payment, $request->user(), $data['paid_on'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        $this->toast("{$payment->reference} verified. {$payment->company->name} is paid until {$payment->fresh()->period_end?->format('d M Y')}.");

        return back();
    }

    public function reject(Request $request, Payment $payment, ReviewPayment $review): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']], [
            'reason.required' => 'Say why, for example "No credit with this UTR in the bank statement". The group sees it.',
        ]);

        try {
            $review->reject($payment, $data['reason'], $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        $this->toast("{$payment->reference} rejected. The group has been told why.");

        return back();
    }

    /** The screenshot the group uploaded, from private storage. */
    public function proof(Payment $payment): StreamedResponse
    {
        abort_if($payment->proof_path === null || ! Storage::disk('local')->exists($payment->proof_path), 404);

        return Storage::disk('local')->response($payment->proof_path);
    }

    public function receipt(Payment $payment): Response
    {
        return Inertia::render('admin/payments/receipt', ReceiptData::for($payment));
    }
}
