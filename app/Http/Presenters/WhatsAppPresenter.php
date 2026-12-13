<?php

namespace App\Http\Presenters;

use App\Enums\Module;
use App\Enums\WhatsAppTrigger;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppSetting;
use App\Models\WhatsAppTemplate;

/** WhatsApp messages, settings and templates as the pages need them. */
final class WhatsAppPresenter
{
    /**
     * Whether WhatsApp buttons send through the CRM, shared with every page.
     *
     * @return array{ready: bool, demo: bool}|null
     */
    public static function shared(User $user): ?array
    {
        $company = $user->company;

        if ($company === null || ! $company->hasModule(Module::WhatsApp)) {
            return null;
        }

        $settings = WhatsAppSetting::forCompany($company->id);

        return ['ready' => $settings->isReady(), 'demo' => $settings->isDemo()];
    }

    /**
     * "WhatsApp: site visit confirmation", "WhatsApp message (demo, not sent)".
     *
     * @param  array<string, mixed>  $meta
     */
    public static function timelineTitle(array $meta): string
    {
        $trigger = WhatsAppTrigger::tryFrom((string) ($meta['trigger'] ?? ''));
        $title = $trigger === null || $trigger === WhatsAppTrigger::Manual
            ? 'WhatsApp message sent'
            : 'WhatsApp: '.mb_strtolower($trigger->label());

        return $title.(($meta['demo'] ?? false) ? ' (demo, not sent)' : '');
    }

    /** @return array<string, mixed> */
    public static function message(WhatsAppMessage $m): array
    {
        $subject = match (true) {
            $m->lead_id !== null && $m->relationLoaded('lead') && $m->lead !== null => ['kind' => 'lead', 'id' => $m->lead->id, 'name' => $m->lead->name],
            $m->customer_id !== null && $m->relationLoaded('customer') && $m->customer !== null => ['kind' => 'customer', 'id' => $m->customer->id, 'name' => $m->customer->name],
            default => null,
        };

        return [
            'id' => $m->id,
            'to' => $m->to_number,
            'recipientName' => $m->recipient_name,
            'subject' => $subject,
            'toTeam' => $m->recipient_user_id !== null,
            'body' => $m->body,
            'trigger' => ['value' => $m->trigger->value, 'label' => $m->trigger->label()],
            'status' => ['value' => $m->status->value, 'label' => $m->status->label()],
            'demo' => $m->is_demo,
            'error' => $m->error,
            'sentBy' => $m->relationLoaded('sender') && $m->sender !== null ? $m->sender->name : null,
            'createdAt' => $m->created_at->toIso8601String(),
            'deliveredAt' => $m->delivered_at?->toIso8601String(),
            'readAt' => $m->read_at?->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    public static function template(WhatsAppTemplate $t): array
    {
        $default = WhatsAppTemplate::DEFAULTS[$t->key] ?? null;

        return [
            'id' => $t->id,
            'key' => $t->key,
            'name' => $t->name,
            'body' => $t->body,
            'category' => $t->category,
            'manual' => $t->isManual(),
            'custom' => $default === null,
            'trigger' => WhatsAppTrigger::tryFrom($t->key)?->value,
            'changed' => $default !== null && $default['body'] !== $t->body,
        ];
    }
}
