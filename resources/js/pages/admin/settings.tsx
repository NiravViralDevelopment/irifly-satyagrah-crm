import { Form, Head } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { ToggleField } from '@/components/platform/toggle-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Field, PageHeader, Panel, TextArea } from '@/design-system';
import { update } from '@/routes/admin/settings';

type Props = { settings: Record<string, string> };

function Section({
    title,
    description,
    children,
}: {
    title: string;
    description: string;
    children: ReactNode;
}) {
    return (
        <Panel>
            <div className="grid gap-6 px-5 py-5 md:grid-cols-[minmax(0,16rem)_1fr]">
                <div>
                    <h2 className="text-base font-semibold text-ink">
                        {title}
                    </h2>
                    <p className="mt-1 text-sm text-ink-muted">{description}</p>
                </div>
                <div className="grid gap-4 sm:grid-cols-2">{children}</div>
            </div>
        </Panel>
    );
}

export default function PlatformSettings({ settings }: Props) {
    return (
        <>
            <Head title="Platform settings" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Settings"
                    description="How groups pay Irifly, what receipts say and what happens around renewals."
                />

                <Form
                    {...update.form()}
                    options={{ preserveScroll: true }}
                    className="flex flex-col gap-6"
                >
                    {({ errors, processing, recentlySuccessful }) => (
                        <>
                            <Section
                                title="Your business"
                                description="Printed on every receipt."
                            >
                                <Field
                                    label="Business name"
                                    htmlFor="s-name"
                                    error={errors.business_name}
                                    className="sm:col-span-2"
                                >
                                    <Input
                                        id="s-name"
                                        name="business_name"
                                        required
                                        maxLength={150}
                                        defaultValue={settings.business_name}
                                    />
                                </Field>
                                <Field
                                    label="Address"
                                    htmlFor="s-address"
                                    error={errors.business_address}
                                    optional
                                    className="sm:col-span-2"
                                >
                                    <TextArea
                                        id="s-address"
                                        name="business_address"
                                        rows={2}
                                        maxLength={255}
                                        defaultValue={settings.business_address}
                                    />
                                </Field>
                                <Field
                                    label="Receipt prefix"
                                    htmlFor="s-prefix"
                                    error={errors.invoice_prefix}
                                    hint="2 to 6 capital letters. Receipts read IRF-2026-0001."
                                >
                                    <Input
                                        id="s-prefix"
                                        name="invoice_prefix"
                                        required
                                        maxLength={6}
                                        className="uppercase"
                                        defaultValue={settings.invoice_prefix}
                                    />
                                </Field>
                                <Field
                                    label="Support email"
                                    htmlFor="s-email"
                                    error={errors.support_email}
                                    optional
                                >
                                    <Input
                                        id="s-email"
                                        name="support_email"
                                        type="email"
                                        defaultValue={settings.support_email}
                                    />
                                </Field>
                                <Field
                                    label="Support phone"
                                    htmlFor="s-phone"
                                    error={errors.support_phone}
                                    optional
                                >
                                    <Input
                                        id="s-phone"
                                        name="support_phone"
                                        maxLength={20}
                                        defaultValue={settings.support_phone}
                                    />
                                </Field>
                            </Section>

                            <Section
                                title="UPI payments"
                                description="Groups renew by scanning a QR for this UPI ID. Payments come straight to your account; you verify them under Payments."
                            >
                                <Field
                                    label="UPI ID"
                                    htmlFor="s-vpa"
                                    error={errors.upi_vpa}
                                    hint="Such as iriflytech@okaxis. Leave empty to turn QR payments off."
                                >
                                    <Input
                                        id="s-vpa"
                                        name="upi_vpa"
                                        maxLength={256}
                                        defaultValue={settings.upi_vpa}
                                        autoComplete="off"
                                    />
                                </Field>
                                <Field
                                    label="Name shown in the UPI app"
                                    htmlFor="s-payee"
                                    error={errors.upi_payee_name}
                                    optional
                                >
                                    <Input
                                        id="s-payee"
                                        name="upi_payee_name"
                                        maxLength={60}
                                        defaultValue={settings.upi_payee_name}
                                    />
                                </Field>
                            </Section>

                            <Section
                                title="Renewals and new accounts"
                                description="What happens around a group's end date, and who can open an account."
                            >
                                <Field
                                    label="Grace period (days)"
                                    htmlFor="s-grace"
                                    error={errors.grace_days}
                                    hint="The CRM stays open this long after the end date."
                                >
                                    <Input
                                        id="s-grace"
                                        name="grace_days"
                                        type="number"
                                        min={0}
                                        max={60}
                                        required
                                        defaultValue={settings.grace_days}
                                    />
                                </Field>
                                <Field
                                    label="First reminder (days before)"
                                    htmlFor="s-remind"
                                    error={errors.reminder_days}
                                    hint="A second reminder goes the day before."
                                >
                                    <Input
                                        id="s-remind"
                                        name="reminder_days"
                                        type="number"
                                        min={1}
                                        max={30}
                                        required
                                        defaultValue={settings.reminder_days}
                                    />
                                </Field>
                                <div className="sm:col-span-2">
                                    <ToggleField
                                        name="allow_signups"
                                        label="Let new companies sign up on their own"
                                        hint="They must choose a plan and pay before they can use the CRM. When off, only you open accounts, from Groups."
                                        defaultChecked={
                                            settings.allow_signups === '1'
                                        }
                                    />
                                </div>
                            </Section>

                            <div className="flex items-center justify-end gap-3">
                                {recentlySuccessful && (
                                    <span className="text-sm text-ink-muted">
                                        Saved
                                    </span>
                                )}
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Save settings
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}
