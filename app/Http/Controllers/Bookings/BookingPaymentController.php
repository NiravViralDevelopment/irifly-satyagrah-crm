<?php

namespace App\Http\Controllers\Bookings;

use App\Actions\Bookings\BookingPayments;
use App\Enums\PaymentMode;
use App\Enums\ReceiptStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Support\CurrentCompany;
use App\Support\IndianInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Payments received against a sale, and the schedule they fall due on. */
class BookingPaymentController extends Controller
{
    public function store(Request $request, Booking $booking, BookingPayments $payments): RedirectResponse
    {
        Gate::authorize('update', $booking);
        $request->merge(['amount' => IndianInput::rupees($request->input('amount'))]);

        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'paid_on' => ['required', 'date', 'before_or_equal:'.CurrentCompany::today()],
            'mode' => ['required', Rule::enum(PaymentMode::class)],
            'instrument' => ['nullable', 'string', 'max:80'],
            'bank' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', Rule::enum(ReceiptStatus::class)],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'amount.required' => 'Enter the amount received.',
            'amount.integer' => 'Enter the amount in rupees, such as 5,00,000.',
            'paid_on.before_or_equal' => 'A payment cannot be dated in the future.',
        ]);

        $payment = $payments->record($booking, [
            'amount' => (int) $data['amount'] * 100,
            'paid_on' => (string) $data['paid_on'],
            'mode' => (string) $data['mode'],
            'instrument' => $data['instrument'] ?? null,
            'bank' => $data['bank'] ?? null,
            'status' => $data['status'] ?? null,
            'notes' => $data['notes'] ?? null,
        ], $request->user());

        $this->toast("Receipt {$payment->reference} recorded.");

        return back();
    }

    public function status(Request $request, Booking $booking, BookingPayment $payment, BookingPayments $payments): RedirectResponse
    {
        Gate::authorize('update', $booking);
        abort_unless($payment->booking_id === $booking->id, 404);

        $data = $request->validate(['status' => ['required', Rule::enum(ReceiptStatus::class)]]);
        $status = ReceiptStatus::from($data['status']);
        $payments->setStatus($payment, $status, $request->user());

        $this->toast("Receipt {$payment->reference} marked ".mb_strtolower($status->label()).'.');

        return back();
    }

    public function destroy(Request $request, Booking $booking, BookingPayment $payment, BookingPayments $payments): RedirectResponse
    {
        // Removing money from the record stays with managers.
        Gate::authorize('cancel', $booking);
        abort_unless($payment->booking_id === $booking->id, 404);

        $payments->remove($payment, $request->user());
        $this->toast("Receipt {$payment->reference} removed.");

        return back();
    }

    /** Replace the whole payment schedule. */
    public function schedule(Request $request, Booking $booking, BookingPayments $payments): RedirectResponse
    {
        Gate::authorize('update', $booking);

        $request->merge([
            'installments' => collect((array) $request->input('installments', []))
                ->filter(fn ($row): bool => is_array($row) && (trim((string) ($row['label'] ?? '')) !== '' || ($row['amount'] ?? '') !== ''))
                ->map(fn (array $row): array => [
                    'label' => trim((string) ($row['label'] ?? '')),
                    'amount' => IndianInput::rupees($row['amount'] ?? null),
                    'due_on' => ($row['due_on'] ?? '') === '' ? null : $row['due_on'],
                ])->values()->all(),
        ]);

        $data = $request->validate([
            'installments' => ['present', 'array', 'max:60'],
            'installments.*.label' => ['required', 'string', 'max:80'],
            'installments.*.amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'installments.*.due_on' => ['nullable', 'date'],
        ], [
            'installments.*.label.required' => 'Name each instalment, such as "On agreement".',
            'installments.*.amount.required' => 'Enter an amount for each instalment.',
            'installments.*.amount.integer' => 'Enter amounts in rupees, such as 5,00,000.',
        ]);

        $rows = array_map(fn (array $r): array => [
            'label' => $r['label'],
            'amount' => (int) $r['amount'] * 100,
            'due_on' => $r['due_on'] ?? null,
        ], $data['installments']);

        $total = array_sum(array_column($rows, 'amount'));

        if ($total > $booking->net_value) {
            return back()->withErrors([
                'installments' => 'The instalments add up to more than the net value of the sale.',
            ]);
        }

        $payments->setSchedule($booking, array_values($rows), $request->user());
        $this->toast('Payment schedule saved.');

        return back();
    }
}
