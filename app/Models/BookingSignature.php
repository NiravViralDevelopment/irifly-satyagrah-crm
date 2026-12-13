<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * A booking form sent to the buyer to sign on screen. The link works until it
 * expires, is replaced by a newer one or is cancelled. Once signed, the
 * drawn signature and the signed PDF are kept with an audit trail.
 *
 * @property int $id
 * @property int $company_id
 * @property int $booking_id
 * @property string $token
 * @property string $status pending, signed or cancelled
 * @property string $signer_name
 * @property string|null $signer_mobile
 * @property string $document_hash
 * @property int|null $requested_by
 * @property CarbonInterface $expires_at
 * @property CarbonInterface|null $viewed_at
 * @property CarbonInterface|null $signed_at
 * @property string|null $signed_name
 * @property string|null $signature_path
 * @property string|null $signed_ip
 * @property string|null $signed_user_agent
 * @property string|null $pdf_path
 * @property string|null $pdf_hash
 * @property CarbonInterface|null $cancelled_at
 * @property list<array{event: string, at: string, ip?: string|null, device?: string|null, by?: string|null}>|null $events
 * @property CarbonInterface $created_at
 */
class BookingSignature extends Model
{
    use BelongsToCompany;

    public const PENDING = 'pending';

    public const SIGNED = 'signed';

    public const CANCELLED = 'cancelled';

    /** Days a link works for. */
    public const DAYS = 14;

    protected $guarded = ['id', 'company_id'];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'booking_id' => 'integer',
            'requested_by' => 'integer',
            'expires_at' => 'datetime',
            'viewed_at' => 'datetime',
            'signed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'events' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Booking, $this>
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public static function newToken(): string
    {
        return Str::random(40);
    }

    /** The signature by its link token, whatever its state. Works without a signed-in user. */
    public static function forToken(string $token): ?self
    {
        $found = self::query()->withoutGlobalScopes()->where('token', $token)->first();

        return $found !== null && hash_equals($found->token, $token) ? $found : null;
    }

    public function isSigned(): bool
    {
        return $this->status === self::SIGNED;
    }

    /** Waiting to be signed and the link still works. */
    public function isOpen(): bool
    {
        return $this->status === self::PENDING && $this->expires_at->isFuture();
    }

    /** Adds a line to the audit trail; saved with the next save(). */
    public function event(string $event, ?Request $request = null, ?string $by = null): void
    {
        $line = ['event' => $event, 'at' => now()->toIso8601String()];
        $ip = $request?->ip();
        $device = $request !== null ? mb_substr((string) $request->userAgent(), 0, 255) : '';

        if ($ip !== null && $ip !== '') {
            $line['ip'] = $ip;
        }

        if ($device !== '') {
            $line['device'] = $device;
        }

        if ($by !== null && $by !== '') {
            $line['by'] = $by;
        }

        $events = $this->events ?? [];
        $events[] = $line;
        $this->events = $events;
    }
}
