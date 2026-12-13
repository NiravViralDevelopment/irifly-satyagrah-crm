import { Form, Head, Link, router } from '@inertiajs/react';
import { KeyRound, Send } from 'lucide-react';
import { useState } from 'react';
import { CopyButton } from '@/components/campaigns/copy-button';
import { ConfirmDialog } from '@/components/confirm-dialog';
import Heading from '@/components/heading';
import { ToggleField } from '@/components/platform/toggle-field';
import { Button } from '@/components/ui/button';
import { StatusBadge } from '@/design-system';
import { formatDate, formatPhoneIN, formatTime } from '@/lib/format';
import { demoLead, edit, key, update } from '@/routes/ad-leads';
import { index as campaignsIndex } from '@/routes/campaigns';
import { show as showLead } from '@/routes/leads';

type Platform = {
    value: 'google_ads' | 'meta';
    label: string;
    live: boolean;
    enabled: boolean;
    demo: boolean;
    runsDemo: boolean;
    webhookUrl: string | null;
    key: string | null;
    lastLeadAt: string | null;
    lastTestAt: string | null;
    campaigns: number;
};

type RecentLead = {
    id: number;
    platform: string;
    name: string | null;
    mobile: string | null;
    campaign: string | null;
    outcome: 'created' | 'repeat' | 'skipped';
    demo: boolean;
    receivedAt: string;
    leadId: number | null;
};

type Props = {
    isDemoGroup: boolean;
    platforms: Platform[];
    recent: RecentLead[];
};

function when(iso: string): string {
    return `${formatDate(iso)}, ${formatTime(iso)}`;
}

const outcomeWords: Record<RecentLead['outcome'], string> = {
    created: 'New lead',
    repeat: 'Already a lead',
    skipped: 'Skipped, no Indian mobile',
};

function Row({ label, value }: { label: string; value: React.ReactNode }) {
    return (
        <div className="flex flex-col gap-1 sm:flex-row sm:items-center sm:gap-3">
            <span className="w-28 shrink-0 text-[13px] text-ink-muted">
                {label}
            </span>
            <div className="flex min-w-0 flex-1 items-center gap-2">
                {value}
            </div>
        </div>
    );
}

function PlatformCard({
    platform,
    isDemoGroup,
}: {
    platform: Platform;
    isDemoGroup: boolean;
}) {
    const [renewing, setRenewing] = useState(false);
    const [busy, setBusy] = useState(false);
    const google = platform.value === 'google_ads';
    const status = platform.enabled
        ? platform.demo
            ? { tone: 'amber' as const, text: 'On, demo' }
            : { tone: 'shoal' as const, text: 'On' }
        : { tone: 'neutral' as const, text: 'Off' };

    return (
        <section className="flex flex-col gap-4 rounded-md border border-line p-4">
            <div className="flex flex-wrap items-start justify-between gap-2">
                <div className="min-w-0">
                    <h3 className="text-sm font-medium text-ink">
                        {platform.label}
                    </h3>
                    <p className="text-[13px] text-ink-muted">
                        {google
                            ? 'Leads from lead form ads arrive here the moment someone fills the form.'
                            : 'Leads from Facebook and Instagram instant forms.'}
                    </p>
                </div>
                <StatusBadge tone={status.tone}>{status.text}</StatusBadge>
            </div>

            <Form
                {...update.form(platform.value)}
                options={{ preserveScroll: true }}
                className="flex flex-col gap-3"
            >
                {({ errors, processing }) => (
                    <>
                        {platform.live || isDemoGroup ? (
                            <ToggleField
                                name="enabled"
                                label={
                                    google
                                        ? 'Take leads from Google Ads'
                                        : 'Take leads from Facebook and Instagram'
                                }
                                defaultChecked={platform.enabled}
                            />
                        ) : (
                            <input type="hidden" name="enabled" value="0" />
                        )}
                        {isDemoGroup && (
                            <ToggleField
                                name="demo"
                                label="Demo: sample leads and daily spend"
                                hint="For showing the CRM. A few sample leads arrive through the day, and each night the day's spend is added to this platform's campaigns. All of it is marked as demo."
                                defaultChecked={platform.demo}
                            />
                        )}
                        {!platform.live && !isDemoGroup && (
                            <p className="text-sm text-ink-muted">
                                Coming soon. This needs admin access to your
                                Meta Business account; Irifly support will
                                connect it with you.
                            </p>
                        )}
                        {(errors.enabled || errors.demo) && (
                            <p className="text-xs text-coral-ink">
                                {errors.enabled ?? errors.demo}
                            </p>
                        )}
                        {(platform.live || isDemoGroup) && (
                            <div>
                                <Button
                                    type="submit"
                                    size="sm"
                                    disabled={processing}
                                >
                                    Save
                                </Button>
                            </div>
                        )}
                    </>
                )}
            </Form>

            {google && platform.enabled && platform.webhookUrl && (
                <div className="flex flex-col gap-3 rounded-md bg-surface-sunken p-3">
                    <Row
                        label="Webhook URL"
                        value={
                            <>
                                <code className="min-w-0 flex-1 truncate text-[13px]">
                                    {platform.webhookUrl}
                                </code>
                                <CopyButton
                                    text={platform.webhookUrl}
                                    label="Copy"
                                />
                            </>
                        }
                    />
                    {platform.key && (
                        <Row
                            label="Key"
                            value={
                                <>
                                    <code className="min-w-0 flex-1 truncate text-[13px]">
                                        {platform.key}
                                    </code>
                                    <CopyButton
                                        text={platform.key}
                                        label="Copy"
                                    />
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => setRenewing(true)}
                                    >
                                        <KeyRound />
                                        New key
                                    </Button>
                                </>
                            }
                        />
                    )}
                    <ol className="list-decimal space-y-1 pl-5 text-[13px] text-ink-muted">
                        <li>
                            In Google Ads, open the lead form asset of your
                            campaign and go to Lead delivery.
                        </li>
                        <li>
                            Under Webhook integration, paste the URL and the key
                            above.
                        </li>
                        <li>
                            Press Send test data. The time below changes when
                            the CRM receives it.
                        </li>
                        <li>
                            On the{' '}
                            <Link
                                href={campaignsIndex()}
                                className="text-tide-ink underline-offset-2 hover:underline"
                            >
                                Campaigns
                            </Link>{' '}
                            page, set the campaign's platform to Google Ads and
                            paste its campaign ID, so its leads are tagged with
                            it.
                        </li>
                    </ol>
                    <p className="text-[13px] text-ink">
                        {platform.lastTestAt
                            ? `Test data received ${when(platform.lastTestAt)}.`
                            : 'No test data received yet.'}
                    </p>
                </div>
            )}

            <dl className="grid gap-x-6 gap-y-1 text-[13px] sm:grid-cols-2">
                <div className="flex gap-2">
                    <dt className="text-ink-muted">Last lead</dt>
                    <dd className="text-ink">
                        {platform.lastLeadAt ? when(platform.lastLeadAt) : '-'}
                    </dd>
                </div>
                <div className="flex gap-2">
                    <dt className="text-ink-muted">Linked campaigns</dt>
                    <dd className="text-ink">{platform.campaigns}</dd>
                </div>
            </dl>

            {platform.runsDemo && (
                <div>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        disabled={busy}
                        onClick={() =>
                            router.post(
                                demoLead(platform.value).url,
                                {},
                                {
                                    preserveScroll: true,
                                    onStart: () => setBusy(true),
                                    onFinish: () => setBusy(false),
                                },
                            )
                        }
                    >
                        <Send />
                        Send a demo lead now
                    </Button>
                </div>
            )}

            {google && (
                <p className="text-[13px] text-ink-muted">
                    Spend: type it on the Campaigns page for now. Daily spend
                    from Google Ads comes in on its own once Google Ads API
                    access is set up.
                </p>
            )}

            <ConfirmDialog
                open={renewing}
                onOpenChange={setRenewing}
                title="Make a new key?"
                description="The old key stops working at once. Paste the new key into every lead form in Google Ads, or their leads will be refused."
                confirmLabel="Make a new key"
                onConfirm={() =>
                    router.post(
                        key().url,
                        {},
                        {
                            preserveScroll: true,
                            onFinish: () => setRenewing(false),
                        },
                    )
                }
            />
        </section>
    );
}

/** Settings, Ad leads: Google Ads, Facebook and Instagram lead forms. */
export default function AdLeadsSettings({
    isDemoGroup,
    platforms,
    recent,
}: Props) {
    return (
        <>
            <Head title="Ad leads" />
            <h1 className="sr-only">Ad leads</h1>
            <div className="space-y-10">
                <div className="space-y-6">
                    <Heading
                        variant="small"
                        title="Ad leads"
                        description="Leads from ad lead forms come straight into the CRM, tagged with their campaign and handed to your lead rotation. A number already in the CRM is not added twice; the new enquiry goes on that lead's timeline."
                    />
                    <div className="flex flex-col gap-4">
                        {platforms.map((p) => (
                            <PlatformCard
                                key={p.value}
                                platform={p}
                                isDemoGroup={isDemoGroup}
                            />
                        ))}
                    </div>
                </div>

                <div className="space-y-3">
                    <Heading
                        variant="small"
                        title="Latest ad leads"
                        description="The last twenty lead forms received, newest first."
                    />
                    {recent.length === 0 ? (
                        <p className="text-sm text-ink-muted">
                            No ad leads yet.
                        </p>
                    ) : (
                        <ul className="divide-y divide-line rounded-md border border-line">
                            {recent.map((r) => (
                                <li
                                    key={r.id}
                                    className="flex items-start justify-between gap-4 px-3 py-2.5 text-sm"
                                >
                                    <span className="min-w-0 flex-1">
                                        <span className="flex items-center gap-2">
                                            {r.leadId ? (
                                                <Link
                                                    href={showLead(r.leadId)}
                                                    className="truncate font-medium text-tide-ink hover:underline"
                                                >
                                                    {r.name ?? 'Ad enquiry'}
                                                </Link>
                                            ) : (
                                                <span className="truncate font-medium text-ink">
                                                    {r.name ?? 'Ad enquiry'}
                                                </span>
                                            )}
                                            {r.demo && (
                                                <StatusBadge tone="amber">
                                                    Demo
                                                </StatusBadge>
                                            )}
                                        </span>
                                        <span className="block truncate text-[13px] text-ink-muted">
                                            {[
                                                r.platform,
                                                r.campaign,
                                                r.mobile
                                                    ? formatPhoneIN(r.mobile)
                                                    : null,
                                            ]
                                                .filter(Boolean)
                                                .join(', ')}
                                        </span>
                                    </span>
                                    <span className="shrink-0 text-right text-[13px] text-ink-muted">
                                        <span
                                            className={
                                                r.outcome === 'skipped'
                                                    ? 'block text-coral-ink'
                                                    : 'block text-ink'
                                            }
                                        >
                                            {outcomeWords[r.outcome]}
                                        </span>
                                        {when(r.receivedAt)}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </div>
        </>
    );
}

AdLeadsSettings.layout = {
    breadcrumbs: [{ title: 'Ad leads', href: edit() }],
};
