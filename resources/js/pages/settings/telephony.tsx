import { Form, Head, router } from '@inertiajs/react';
import { Check, Copy } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { ToggleField } from '@/components/platform/toggle-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Field, SelectInput, StatusBadge } from '@/design-system';
import { formatPhoneIN } from '@/lib/format';
import { edit, test, update } from '@/routes/telephony';
import type { TelephonySettingsProps } from '@/types/calls';

function CopyLine({
    label,
    value,
    hint,
}: {
    label: string;
    value: string;
    hint: string;
}) {
    const [copied, setCopied] = useState(false);
    const id = `copy-${label.toLowerCase().replace(/\W+/g, '-')}`;

    return (
        <Field label={label} htmlFor={id} hint={hint}>
            <div className="flex gap-2">
                <Input
                    id={id}
                    readOnly
                    value={value}
                    className="font-mono text-xs"
                    onFocus={(e) => e.target.select()}
                />
                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    aria-label={`Copy ${label.toLowerCase()}`}
                    onClick={() => {
                        void navigator.clipboard?.writeText(value).then(() => {
                            setCopied(true);
                            window.setTimeout(() => setCopied(false), 2000);
                        });
                    }}
                >
                    {copied ? <Check /> : <Copy />}
                </Button>
            </div>
        </Field>
    );
}

/** Owners and admins: connect the group's Exotel account for recorded calls. */
export default function TelephonySettings({
    settings,
    webhooks,
    regions,
    ai,
}: TelephonySettingsProps) {
    const [testing, setTesting] = useState(false);

    return (
        <>
            <Head title="Telephony" />
            <h1 className="sr-only">Telephony</h1>

            <div className="space-y-10">
                <div className="space-y-6">
                    <div className="flex flex-wrap items-start justify-between gap-3">
                        <Heading
                            variant="small"
                            title="Calling through Exotel"
                            description="Call buttons ring the salesperson's mobile first, then the customer's, from your company number. Calls are recorded and logged on the lead or customer."
                        />
                        <StatusBadge
                            tone={settings.ready ? 'shoal' : 'neutral'}
                        >
                            {settings.ready ? 'On' : 'Off'}
                        </StatusBadge>
                    </div>

                    <Form
                        {...update.form()}
                        options={{ preserveScroll: true }}
                        className="flex flex-col gap-5"
                    >
                        {({ errors, processing }) => (
                            <>
                                <Field
                                    label="Account SID"
                                    htmlFor="account_sid"
                                    error={errors.account_sid}
                                    hint="In Exotel, under Settings, then API settings."
                                >
                                    <Input
                                        id="account_sid"
                                        name="account_sid"
                                        defaultValue={settings.accountSid ?? ''}
                                        autoComplete="off"
                                    />
                                </Field>
                                <div className="grid gap-5 sm:grid-cols-2">
                                    <Field
                                        label="API key"
                                        htmlFor="api_key"
                                        error={errors.api_key}
                                        hint={
                                            settings.hasCredentials
                                                ? 'Saved. Leave blank to keep it.'
                                                : undefined
                                        }
                                    >
                                        <Input
                                            id="api_key"
                                            name="api_key"
                                            type="password"
                                            autoComplete="off"
                                            placeholder={
                                                settings.hasCredentials
                                                    ? '••••••••'
                                                    : ''
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label="API token"
                                        htmlFor="api_token"
                                        error={errors.api_token}
                                        hint={
                                            settings.hasCredentials
                                                ? 'Saved. Leave blank to keep it.'
                                                : undefined
                                        }
                                    >
                                        <Input
                                            id="api_token"
                                            name="api_token"
                                            type="password"
                                            autoComplete="off"
                                            placeholder={
                                                settings.hasCredentials
                                                    ? '••••••••'
                                                    : ''
                                            }
                                        />
                                    </Field>
                                </div>
                                <div className="grid gap-5 sm:grid-cols-2">
                                    <Field
                                        label="ExoPhone"
                                        htmlFor="caller_id"
                                        error={errors.caller_id}
                                        hint="Your company number on Exotel. Customers see this number."
                                    >
                                        <Input
                                            id="caller_id"
                                            name="caller_id"
                                            inputMode="tel"
                                            defaultValue={
                                                settings.callerId
                                                    ? formatPhoneIN(
                                                          settings.callerId,
                                                      )
                                                    : ''
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label="Exotel region"
                                        htmlFor="subdomain"
                                        error={errors.subdomain}
                                        hint="Where your Exotel account is hosted."
                                    >
                                        <SelectInput
                                            id="subdomain"
                                            name="subdomain"
                                            defaultValue={settings.subdomain}
                                            options={regions}
                                        />
                                    </Field>
                                </div>

                                <div className="flex flex-col gap-3 rounded-md border border-line p-4">
                                    <ToggleField
                                        name="enabled"
                                        label="Call through Exotel"
                                        hint="Off: Call buttons open the phone's own dialler, and nothing is recorded."
                                        defaultChecked={settings.enabled}
                                    />
                                    <ToggleField
                                        name="record_calls"
                                        label="Record calls"
                                        hint="Recordings are kept in the CRM. Only the salesperson, their managers and owners can play them."
                                        defaultChecked={settings.recordCalls}
                                    />
                                    <ToggleField
                                        name="transcribe_calls"
                                        label="Write a transcript and summary of each call"
                                        hint={
                                            ai.transcripts && ai.summaries
                                                ? 'Works with Hindi, English, Gujarati, Marathi and other Indian languages. Summaries are written in English.'
                                                : 'Needs the transcript and summary services set up on the server first; see below.'
                                        }
                                        defaultChecked={
                                            settings.transcribeCalls
                                        }
                                    />
                                    <ToggleField
                                        name="missed_call_follow_ups"
                                        label="Plan a call back for missed calls"
                                        hint="Adds a follow-up for the person whose lead or customer called, or for the owner."
                                        defaultChecked={
                                            settings.missedCallFollowUps
                                        }
                                    />
                                    <ToggleField
                                        name="leads_from_unknown_callers"
                                        label="Add new callers as leads"
                                        hint="Someone calling from a number not in the CRM becomes a lead, with Phone call as the source."
                                        defaultChecked={
                                            settings.leadsFromUnknownCallers
                                        }
                                    />
                                    {errors.enabled && (
                                        <p className="text-xs text-coral-ink">
                                            {errors.enabled}
                                        </p>
                                    )}
                                </div>

                                <div className="flex flex-wrap gap-2">
                                    <Button disabled={processing}>Save</Button>
                                    {settings.hasCredentials && (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            disabled={testing}
                                            onClick={() => {
                                                setTesting(true);
                                                router.post(
                                                    test().url,
                                                    {},
                                                    {
                                                        preserveScroll: true,
                                                        onFinish: () =>
                                                            setTesting(false),
                                                    },
                                                );
                                            }}
                                        >
                                            {testing
                                                ? 'Checking…'
                                                : 'Test connection'}
                                        </Button>
                                    )}
                                </div>
                            </>
                        )}
                    </Form>
                </div>

                {webhooks && (
                    <div className="space-y-5">
                        <Heading
                            variant="small"
                            title="Connect Exotel to the CRM"
                            description="Paste these into Exotel once, so incoming and finished calls reach the CRM. Keep them private: anyone with them can send call records to your group."
                        />
                        <ol className="list-decimal space-y-1.5 pl-5 text-sm text-ink">
                            <li>
                                <span className="font-medium">Passthru</span>{' '}
                                with the incoming calls URL. The CRM finds the
                                caller, or adds them as a lead, before anyone
                                answers.
                            </li>
                            <li>
                                <span className="font-medium">Connect</span>,
                                with &ldquo;Dial whom&rdquo; set to the routing
                                URL and recording on. It rings the
                                caller&rsquo;s own salesperson first, then
                                backups from the lead rotation, then managers.
                            </li>
                            <li>
                                <span className="font-medium">Passthru</span>{' '}
                                with the incoming calls URL again, so the CRM
                                gets the outcome and recording.
                            </li>
                        </ol>
                        <p className="text-sm text-ink-muted">
                            Use the same flow for every ExoPhone, including the
                            numbers you give to campaigns.
                        </p>
                        <CopyLine
                            label="Incoming calls URL"
                            value={webhooks.incoming}
                            hint="Steps 1 and 3."
                        />
                        <CopyLine
                            label="Routing URL"
                            value={webhooks.route}
                            hint="Step 2, in the Connect step. Everyone who takes calls needs their mobile number on their profile."
                        />
                        <CopyLine
                            label="Call status URL"
                            value={webhooks.status}
                            hint="Sent automatically with calls made from the CRM. Nothing to set in Exotel."
                        />
                    </div>
                )}

                <div className="space-y-3">
                    <Heading
                        variant="small"
                        title="Transcripts and summaries"
                        description="Set up on the server by your developer."
                    />
                    <ul className="space-y-2 text-sm">
                        <li className="flex items-center justify-between gap-3">
                            <span>Transcripts (Sarvam AI)</span>
                            <StatusBadge
                                tone={ai.transcripts ? 'shoal' : 'amber'}
                            >
                                {ai.transcripts ? 'Ready' : 'Not set up'}
                            </StatusBadge>
                        </li>
                        <li className="flex items-center justify-between gap-3">
                            <span>Summaries (Claude)</span>
                            <StatusBadge
                                tone={ai.summaries ? 'shoal' : 'amber'}
                            >
                                {ai.summaries ? 'Ready' : 'Not set up'}
                            </StatusBadge>
                        </li>
                    </ul>
                </div>
            </div>
        </>
    );
}

TelephonySettings.layout = {
    breadcrumbs: [{ title: 'Telephony', href: edit() }],
};
