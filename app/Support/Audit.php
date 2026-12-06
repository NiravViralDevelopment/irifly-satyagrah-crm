<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\Company;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

final class Audit
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public static function log(string $action, string $summary, ?Company $company = null, array $meta = []): AuditLog
    {
        return AuditLog::query()->create([
            'user_id' => Auth::id(),
            'company_id' => $company?->id,
            'action' => $action,
            'summary' => mb_substr($summary, 0, 255),
            'meta' => $meta ?: null,
            'ip' => Request::ip(),
        ]);
    }
}
