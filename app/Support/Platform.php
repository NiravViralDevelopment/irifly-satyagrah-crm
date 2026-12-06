<?php

namespace App\Support;

use App\Models\PlatformSetting;
use Illuminate\Support\Facades\Schema;

/**
 * Settings the super admin controls (Admin, Settings). Read once per request.
 */
final class Platform
{
    public const DEFAULTS = [
        'business_name' => 'Irifly Technologies',
        'business_address' => '',
        'business_gstin' => '',
        'upi_vpa' => '',
        'upi_payee_name' => 'Irifly Technologies',
        'gst_percent' => '18',
        'grace_days' => '7',
        'trial_days' => '14',
        'trial_plan' => 'starter',
        'allow_signups' => '1',
        'reminder_days' => '7',
        'support_email' => '',
        'support_phone' => '',
        'invoice_prefix' => 'IRF',
    ];

    /** Kept on the application container, so each request (and each test) reads fresh values. */
    private const BINDING = 'irifly.platform-settings';

    public static function get(string $key): string
    {
        if (! app()->bound(self::BINDING)) {
            $values = self::DEFAULTS;

            if (Schema::hasTable('platform_settings')) {
                foreach (PlatformSetting::query()->get(['key', 'value']) as $row) {
                    $values[$row->key] = (string) $row->value;
                }
            }

            app()->instance(self::BINDING, $values);
        }

        $values = app(self::BINDING);

        return $values[$key] ?? (self::DEFAULTS[$key] ?? '');
    }

    /**
     * @param  array<string, scalar|null>  $values
     */
    public static function set(array $values): void
    {
        foreach ($values as $key => $value) {
            if (array_key_exists($key, self::DEFAULTS)) {
                PlatformSetting::query()->updateOrCreate(['key' => $key], ['value' => $value === null ? '' : (string) $value]);
            }
        }

        self::flush();
    }

    /**
     * @return array<string, string>
     */
    public static function all(): array
    {
        return array_combine(array_keys(self::DEFAULTS), array_map(self::get(...), array_keys(self::DEFAULTS)));
    }

    public static function flush(): void
    {
        app()->forgetInstance(self::BINDING);
    }

    public static function graceDays(): int
    {
        return max(0, (int) self::get('grace_days'));
    }

    public static function trialDays(): int
    {
        return max(0, (int) self::get('trial_days'));
    }

    public static function gstPercent(): float
    {
        return max(0.0, (float) self::get('gst_percent'));
    }

    public static function signupsOpen(): bool
    {
        return self::get('allow_signups') === '1';
    }
}
