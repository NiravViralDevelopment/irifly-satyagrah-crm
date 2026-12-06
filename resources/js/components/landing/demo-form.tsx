import { Form } from '@inertiajs/react';
import { CircleCheck } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Field, SelectInput, TextArea } from '@/design-system';
import { store as storeDemo } from '@/routes/demo';

/** Book a demo: saved for Irifly's team and emailed to the super admins. */
export function DemoForm({ teamSizes }: { teamSizes: string[] }) {
    const [sent, setSent] = useState(false);

    if (sent) {
        return (
            <div
                role="status"
                className="flex flex-col items-start gap-3 rounded-xl bg-surface p-6 text-ink shadow-overlay sm:p-8"
            >
                <CircleCheck
                    className="size-8 text-shoal-ink"
                    aria-hidden="true"
                />
                <h3 className="text-xl font-semibold">Thank you</h3>
                <p className="text-ink-muted">
                    We will call you within a working day to set up your demo.
                    Keep the number of units in your project handy and we will
                    show Irifly with your own numbering.
                </p>
                <Button variant="outline" onClick={() => setSent(false)}>
                    Send another request
                </Button>
            </div>
        );
    }

    return (
        <Form
            {...storeDemo.form()}
            options={{ preserveScroll: true }}
            resetOnSuccess
            onSuccess={() => setSent(true)}
            className="flex flex-col gap-4 rounded-xl bg-surface p-6 text-ink shadow-overlay sm:p-8"
        >
            {({ errors, processing }) => (
                <>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Your name"
                            htmlFor="d-name"
                            error={errors.name}
                        >
                            <Input
                                id="d-name"
                                name="name"
                                required
                                maxLength={120}
                                autoComplete="name"
                                aria-invalid={!!errors.name || undefined}
                            />
                        </Field>
                        <Field
                            label="Mobile number"
                            htmlFor="d-mobile"
                            error={errors.mobile}
                        >
                            <Input
                                id="d-mobile"
                                name="mobile"
                                type="tel"
                                inputMode="tel"
                                required
                                autoComplete="tel"
                                placeholder="98765 43210"
                                aria-invalid={!!errors.mobile || undefined}
                            />
                        </Field>
                        <Field
                            label="Company or firm"
                            htmlFor="d-business"
                            error={errors.business}
                            optional
                        >
                            <Input
                                id="d-business"
                                name="business"
                                maxLength={150}
                                autoComplete="organization"
                            />
                        </Field>
                        <Field
                            label="City"
                            htmlFor="d-city"
                            error={errors.city}
                            optional
                        >
                            <Input
                                id="d-city"
                                name="city"
                                maxLength={80}
                                autoComplete="address-level2"
                            />
                        </Field>
                        <Field
                            label="Email"
                            htmlFor="d-email"
                            error={errors.email}
                            optional
                        >
                            <Input
                                id="d-email"
                                name="email"
                                type="email"
                                maxLength={190}
                                autoComplete="email"
                            />
                        </Field>
                        <Field
                            label="Team size"
                            htmlFor="d-team"
                            error={errors.team_size}
                            optional
                        >
                            <SelectInput
                                id="d-team"
                                name="team_size"
                                placeholder="Choose"
                                defaultValue=""
                                options={teamSizes.map((s) => ({
                                    value: s,
                                    label: `${s} people`,
                                }))}
                            />
                        </Field>
                    </div>
                    <Field
                        label="Tell us about your projects"
                        htmlFor="d-message"
                        error={errors.message}
                        optional
                    >
                        <TextArea
                            id="d-message"
                            name="message"
                            rows={3}
                            maxLength={1000}
                            placeholder="2 towers in Pune, about 180 flats, 8 people in sales"
                        />
                    </Field>
                    {/* Left empty by people; bots tend to fill it in. */}
                    <div aria-hidden="true" className="absolute -left-[9999px]">
                        <label htmlFor="d-website">Website</label>
                        <input
                            id="d-website"
                            name="website"
                            tabIndex={-1}
                            autoComplete="off"
                        />
                    </div>
                    <Button
                        type="submit"
                        size="lg"
                        disabled={processing}
                        className="w-full sm:w-auto sm:self-start"
                    >
                        {processing && <Spinner />}
                        Book my demo
                    </Button>
                    <p className="text-xs text-ink-muted">
                        We only use these details to arrange your demo.
                    </p>
                </>
            )}
        </Form>
    );
}
