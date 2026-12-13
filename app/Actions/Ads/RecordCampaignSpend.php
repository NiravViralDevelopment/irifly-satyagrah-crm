<?php

namespace App\Actions\Ads;

use App\Models\Campaign;
use App\Models\CampaignSpend;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * One day's spend for a campaign as its ad platform reported it. The day is
 * replaced if it comes again, and the campaign's spend becomes the sum of
 * its days. Spend typed in before the first synced day is kept as one
 * manual row, so it is not lost.
 */
final class RecordCampaignSpend
{
    public function handle(Campaign $campaign, CarbonInterface $day, int $paise, string $source, bool $demo = false): void
    {
        DB::transaction(function () use ($campaign, $day, $paise, $source, $demo): void {
            $hasDays = CampaignSpend::query()->withoutGlobalScopes()->where('campaign_id', $campaign->id)->exists();

            if (! $hasDays && $campaign->spend > 0) {
                CampaignSpend::query()->withoutGlobalScopes()->create([
                    'company_id' => $campaign->company_id,
                    'campaign_id' => $campaign->id,
                    'spent_on' => $day->copy()->subDay()->toDateString(),
                    'amount' => $campaign->spend,
                    'source' => 'manual',
                    'is_demo' => false,
                ]);
            }

            $row = CampaignSpend::query()->withoutGlobalScopes()
                ->where('campaign_id', $campaign->id)
                ->where('source', $source)
                ->whereDate('spent_on', $day->toDateString())
                ->first() ?? new CampaignSpend;

            $row->forceFill([
                'company_id' => $campaign->company_id,
                'campaign_id' => $campaign->id,
                'spent_on' => $day->toDateString(),
                'source' => $source,
                'amount' => max(0, $paise),
                'is_demo' => $demo,
            ])->save();

            $campaign->forceFill([
                'spend' => (int) CampaignSpend::query()->withoutGlobalScopes()->where('campaign_id', $campaign->id)->sum('amount'),
                'spend_synced_at' => now(),
            ])->save();
        });
    }
}
