import { Form, Head, router } from '@inertiajs/react';
import { Plus, RotateCcw, Send, Trash2 } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { ToggleField } from '@/components/platform/toggle-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Field, StatusBadge, TextArea } from '@/design-system';
import { formatPhoneIN } from '@/lib/format';
import { cn } from '@/lib/utils';
import {
    destroy as destroyTemplate,
    reset as resetTemplate,
    store as storeTemplate,
    update as updateTemplate,
} from '@/routes/whatsapp/templates';
import { edit, test, update } from '@/routes/whatsapp/settings';
import type { WhatsAppSettingsProps, WhatsAppTemplate } from '@/types/whatsapp';

const triggerWords: Record<string, string> = {
    visit_confirmation: 'Automatic: site visit booked',
    visit_reminder: 'Automatic: evening before a visit',
    booking_confirmation: 'Automatic: sale recorded',
    payment_receipt: 'Automatic: payment recorded',
    daily_report: 'Automatic: evening report to managers',
};

function TemplateCard({ template }: { template: WhatsAppTemplate }) {
    const [deleting, setDeleting] = useState(false);

    return (
        <li className="rounded-md border border-line p-4">
            <Form
                {...updateTemplate.form(template.id)}
                options={{ preserveScroll: true }}
                className="flex flex-col gap-3"
            >
                {({ errors, processing, isDirty }) => (
                    <>
                        <div className="flex flex-wrap items-center gap-2">
                            <Input
                                name="name"
                                defaultValue={template.name}
                                maxLength={80}
                                aria-label="Template name"
                                className="h-8 max-w-64 font-medium"
                            />
                            <StatusBadge
                                tone={template.trigger ? 'tide' : 'neutral'}
                            >
                                {template.trigger
                                    ? triggerWords[template.trigger]
                                    : template.custom
                                      ? 'Your own, for salespeople'
                                      : 'For salespeople'}
                            </StatusBadge>
                            {template.changed && (
                                <StatusBadge tone="amber">Reworded</StatusBadge>
                            )}
                        </div>
                        <Field
                            label="Message"
                            htmlFor={`t-${template.id}`}
                            error={errors.body ?? errors.name}
                        >
                            <TextArea
                                id={`t-${template.id}`}
                                name="body"
                                rows={template.key === 'daily_report' ? 3 : 4}
                                maxLength={1000}
                                defaultValue={template.body}
                            />
                        </Field>
                        <div className="flex flex-wrap gap-2">
                            <Button size="sm" disabled={processing || !isDirty}>
                                Save
                            </Button>
                            {template.changed && (
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="ghost"
                                    onClick={() =>
                                        router.post(
                                            resetTemplate(template.id).url,
                                            {},
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    <RotateCcw />
                                    Original wording
                                </Button>
                            )}
                            {template.custom && (
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="ghost"
                                    className="text-coral-ink"
                                    disabled={deleting}
                                    onClick={() => {
                                        setDeleting(true);
                                        router.delete(
                                            destroyTemplate(template.id).url,
                                            {
                                                preserveScroll: true,
                                                onFinish: () =>
                                                    setDeleting(false),
                                            },
                                        );
                                    }}
                                >
                                    <Trash2 />
                                    Delete
                                </Button>
                            )}
                        </div>
                    </>
                )}
            </Form>
        </li>
    );
}

/** Owners and admins: the group's WhatsApp Business account, automatic messages and templates. */
export default function WhatsAppSettings({
    settings,
    isDemoGroup,
    providers,
    templates,
    placeholders,
    hasPhone,
}: WhatsAppSettingsProps) {
    const [provider, setProvider] = useState(settings.provider);
    const [testing, setTesting] = useState(false);
    const [adding, setAdding] = useState(false);
    const demo = provider === 'demo';
    const automaticTemplates = templates.filter((t) => t.trigger);
    const manualTemplates = templates.filter((t) => !t.trigger);

    return (
        <>
            <Head title="WhatsApp" />
            <h1 className="sr-only">WhatsApp</h1>

            <div className="space-y-10">
                <div className="space-y-6">
                    <div className="flex flex-wrap items-start justify-between gap-3">
                        <Heading
                            variant="small"
                            title="WhatsApp Business"
                            description="Your team messages leads and customers from the company's WhatsApp number, and visit, booking and payment messages go out on their own. Every message is logged on the timeline."
                        />
                        <StatusBadge
                            tone={
                                settings.ready
                                    ? settings.provider === 'demo'
                                        ? 'amber'
                                        : 'shoal'
                                    : 'neutral'
                            }
                        >
                            {settings.ready
                                ? settings.provider === 'demo'
                                    ? 'On, demo'
                                    : 'On'
                                : 'Off'}
                        </StatusBadge>
                    </div>

                    <Form
                        {...update.form()}
                        options={{ preserveScroll: true }}
                        className="flex flex-col gap-5"
                    >
                        {({ errors, processing }) => (
                            <>
                                <fieldset className="flex flex-col gap-2">
                                    <legend className="mb-1 text-sm font-medium text-ink">
                                        Account
                                    </legend>
                                    {providers.map((p) => (
                                        <label
                                            key={p.value}
                                            className={cn(
                                                'flex items-center gap-2.5 rounded-md border px-3 py-2.5 text-sm',
                                                provider === p.value
                                                    ? 'border-tide bg-tide-soft/50'
                                                    : 'border-line',
                                                !p.available &&
                                                    'cursor-not-allowed opacity-60',
                                            )}
                                        >
                                            <input
                                                type="radio"
                                                name="provider"
                                                value={p.value}
                                                checked={provider === p.value}
                                                disabled={!p.available}
                                                onChange={() =>
                                                    setProvider(p.value)
                                                }
                                                className="size-4 accent-tide"
                                            />
                                            <span className="flex-1 text-ink">
                                                {p.label}
                                            </span>
                                            {!p.available && (
                                                <span className="text-xs text-ink-muted">
                                                    {p.value === 'demo'
                                                        ? 'Demo groups only'
                                                        : 'Coming soon'}
                                                </span>
                                            )}
                                        </label>
                                    ))}
                                    {errors.provider && (
                                        <p className="text-xs text-coral-ink">
                                            {errors.provider}
                                        </p>
                                    )}
                                    {!isDemoGroup &&
                                        !providers.some((p) => p.available) && (
                                            <p className="text-sm text-ink-muted">
                                                Connecting your own WhatsApp
                                                Business account is on the way.
                                                Irifly support will set it up
                                                with you once your account with
                                                Interakt, Gupshup or Meta is
                                                approved.
                                            </p>
                                        )}
                                </fieldset>

                                {demo ? (
                                    <p className="rounded-md border border-amber/40 bg-amber-soft px-3 py-2 text-sm text-amber-ink">
                                        Demo account: messages are recorded in
                                        the CRM, with delivery and read ticks,
                                        but nothing is sent to anyone.
                                    </p>
                                ) : (
                                    <div className="grid gap-5 sm:grid-cols-2">
                                        <Field
                                            label="WhatsApp Business number"
                                            htmlFor="sender_number"
                                            error={errors.sender_number}
                                            hint="The number customers see."
                                        >
                                            <Input
                                                id="sender_number"
                                                name="sender_number"
                                                inputMode="tel"
                                                defaultValue={
                                                    settings.senderNumber
                                                        ? formatPhoneIN(
                                                              settings.senderNumber,
                                                          )
                                                        : ''
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label="API key"
                                            htmlFor="api_key"
                                            error={errors.api_key}
                                            hint={
                                                settings.hasApiKey
                                                    ? 'Saved. Leave blank to keep it.'
                                                    : 'From your WhatsApp provider.'
                                            }
                                        >
                                            <Input
                                                id="api_key"
                                                name="api_key"
                                                type="password"
                                                autoComplete="off"
                                                placeholder={
                                                    settings.hasApiKey
                                                        ? '••••••••'
                                                        : ''
                                                }
                                            />
                                        </Field>
                                    </div>
                                )}

                                <div className="flex flex-col gap-3 rounded-md border border-line p-4">
                                    <ToggleField
                                        name="enabled"
                                        label="Send WhatsApp messages from the CRM"
                                        hint="Off: WhatsApp buttons open a chat in the salesperson's own WhatsApp, and nothing goes out automatically."
                                        defaultChecked={settings.enabled}
                                    />
                                </div>

                                <div className="flex flex-col gap-3">
                                    <Heading
                                        variant="small"
                                        title="Automatic messages"
                                        description="Each uses the template of the same name below. Customers without a mobile number are skipped."
                                    />
                                    <div className="flex flex-col gap-3 rounded-md border border-line p-4">
                                        {settings.automatic.map((a) => (
                                            <ToggleField
                                                key={a.key}
                                                name={a.key}
                                                label={a.label}
                                                hint={a.when}
                                                defaultChecked={a.on}
                                            />
                                        ))}
                                    </div>
                                </div>

                                <div className="flex flex-wrap gap-2">
                                    <Button disabled={processing}>Save</Button>
                                    {settings.ready && (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            disabled={testing || !hasPhone}
                                            title={
                                                hasPhone
                                                    ? undefined
                                                    : 'Add your mobile under Settings, Profile first.'
                                            }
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
                                            <Send />
                                            {testing
                                                ? 'Sending…'
                                                : 'Send me a test message'}
                                        </Button>
                                    )}
                                </div>
                            </>
                        )}
                    </Form>
                </div>

                <div className="space-y-4">
                    <Heading
                        variant="small"
                        title="Templates"
                        description="The wording of each message. Words in curly brackets are filled in when it is sent. With a real account, WhatsApp must approve a template's wording before it can be sent to customers."
                    />
                    <details className="rounded-md border border-line px-4 py-2 text-sm">
                        <summary className="cursor-pointer text-ink">
                            Words you can use
                        </summary>
                        <ul className="mt-2 grid gap-1 pb-2 sm:grid-cols-2">
                            {placeholders.map((p) => (
                                <li key={p.key} className="text-ink-muted">
                                    <code className="text-ink">{`{${p.key}}`}</code>{' '}
                                    {p.label}
                                </li>
                            ))}
                        </ul>
                    </details>

                    <h3 className="text-sm font-medium text-ink">
                        For salespeople to send
                    </h3>
                    <ul className="flex flex-col gap-3">
                        {manualTemplates.map((t) => (
                            <TemplateCard key={t.id} template={t} />
                        ))}
                    </ul>

                    {adding ? (
                        <Form
                            {...storeTemplate.form()}
                            options={{ preserveScroll: true }}
                            onSuccess={() => setAdding(false)}
                            className="flex flex-col gap-3 rounded-md border border-dashed border-line p-4"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <Field
                                        label="Name"
                                        htmlFor="new-name"
                                        error={errors.name}
                                    >
                                        <Input
                                            id="new-name"
                                            name="name"
                                            maxLength={80}
                                            placeholder="Festive offer"
                                            required
                                        />
                                    </Field>
                                    <Field
                                        label="Message"
                                        htmlFor="new-body"
                                        error={errors.body}
                                    >
                                        <TextArea
                                            id="new-body"
                                            name="body"
                                            rows={4}
                                            maxLength={1000}
                                            placeholder="Hello {name}, ..."
                                            required
                                        />
                                    </Field>
                                    <div className="flex gap-2">
                                        <Button size="sm" disabled={processing}>
                                            Add template
                                        </Button>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="ghost"
                                            onClick={() => setAdding(false)}
                                        >
                                            Cancel
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    ) : (
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => setAdding(true)}
                        >
                            <Plus />
                            Add a template
                        </Button>
                    )}

                    <h3 className="pt-2 text-sm font-medium text-ink">
                        Sent automatically
                    </h3>
                    <ul className="flex flex-col gap-3">
                        {automaticTemplates.map((t) => (
                            <TemplateCard key={t.id} template={t} />
                        ))}
                    </ul>
                </div>
            </div>
        </>
    );
}

WhatsAppSettings.layout = {
    breadcrumbs: [{ title: 'WhatsApp', href: edit() }],
};
