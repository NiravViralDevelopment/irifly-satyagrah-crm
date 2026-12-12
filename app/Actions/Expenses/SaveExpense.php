<?php

namespace App\Actions\Expenses;

use App\Enums\ExpenseStatus;
use App\Models\Expense;
use App\Models\User;
use App\Support\References;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Record, change, approve and remove business expenses. A manager's entry is
 * approved as it is saved; a sales agent's waits for a manager. An agent who
 * edits a rejected claim sends it back for approval.
 */
final class SaveExpense
{
    public const DISK = 'local';

    /**
     * @param  array<string, mixed>  $data  amount in paise
     */
    public function create(array $data, User $by, ?UploadedFile $receipt = null): Expense
    {
        return DB::transaction(function () use ($data, $by, $receipt): Expense {
            $expense = new Expense($data);
            $approved = $by->canManageLeads();
            $expense->forceFill([
                'company_id' => $by->company_id,
                'reference' => References::next(Expense::class, (int) $by->company_id, 'EXP'),
                'status' => $approved ? ExpenseStatus::Approved : ExpenseStatus::Pending,
                'reviewed_by' => $approved ? $by->id : null,
                'reviewed_at' => $approved ? now() : null,
                'created_by' => $by->id,
            ]);
            $this->attach($expense, $receipt);
            $expense->save();

            return $expense;
        });
    }

    /**
     * @param  array<string, mixed>  $data  amount in paise
     */
    public function update(Expense $expense, array $data, User $by, ?UploadedFile $receipt = null, bool $removeReceipt = false): Expense
    {
        return DB::transaction(function () use ($expense, $data, $by, $receipt, $removeReceipt): Expense {
            $expense->fill($data);

            if (! $by->canManageLeads() && $expense->status === ExpenseStatus::Rejected) {
                $expense->forceFill(['status' => ExpenseStatus::Pending, 'review_note' => null, 'reviewed_by' => null, 'reviewed_at' => null]);
            }

            if ($removeReceipt || $receipt !== null) {
                $this->dropReceipt($expense);
            }

            $this->attach($expense, $receipt);
            $expense->save();

            return $expense;
        });
    }

    public function review(Expense $expense, User $by, ExpenseStatus $decision, ?string $note): Expense
    {
        if ($decision === ExpenseStatus::Pending) {
            throw new InvalidArgumentException('Approve or reject the expense.');
        }

        if ($decision === ExpenseStatus::Rejected && trim((string) $note) === '') {
            throw new InvalidArgumentException('Say why it is rejected, so they can fix it.');
        }

        $expense->forceFill([
            'status' => $decision,
            'review_note' => $note !== null && trim($note) !== '' ? trim($note) : null,
            'reviewed_by' => $by->id,
            'reviewed_at' => now(),
        ])->save();

        return $expense;
    }

    public function delete(Expense $expense): void
    {
        $expense->delete();
    }

    private function attach(Expense $expense, ?UploadedFile $receipt): void
    {
        if ($receipt === null) {
            return;
        }

        $extension = strtolower($receipt->getClientOriginalExtension() ?: ($receipt->guessExtension() ?? 'bin'));
        $path = $receipt->storeAs('expenses/'.$expense->company_id, Str::uuid()->toString().'.'.$extension, self::DISK);

        if ($path === false) {
            throw new InvalidArgumentException('The receipt could not be saved. Try again.');
        }

        $expense->forceFill([
            'receipt_path' => $path,
            'receipt_name' => Str::limit($receipt->getClientOriginalName(), 250, ''),
            'receipt_mime' => (string) ($receipt->getMimeType() ?? 'application/octet-stream'),
        ]);
    }

    private function dropReceipt(Expense $expense): void
    {
        if ($expense->receipt_path !== null) {
            Storage::disk(self::DISK)->delete($expense->receipt_path);
        }

        $expense->forceFill(['receipt_path' => null, 'receipt_name' => null, 'receipt_mime' => null]);
    }
}
