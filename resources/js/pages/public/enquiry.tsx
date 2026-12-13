import { Form, Head } from '@inertiajs/react';
import { CheckCircle2, Phone } from 'lucide-react';
import { PublicShell } from '@/components/public/public-shell';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Field, PhoneInput, SelectInput, TextArea } from '@/design-system';
import { store } from '@/routes/enquiry';
import type { Option } from '@/types/crm';

type Props = {
    slug: string;
    company: { name: string | null; logo: string | null; phone: string | null };
    campaign: { code: string; name: string } | null;
    projects: Option[];
    projectId: number | null;
    utm: Record<string, string>;
    sent: boolean;
};

/** The public enquiry form a group links from its ads and website. */
export default function Enquiry({
    slug,
    company,
    campaign,
    projects,
    projectId,
    utm,
    sent,
}: Props) {
    return (
        <PublicShell company={company}>
            <Head title={`Enquire with ${company.name ?? 'us'}`} />
            <section className="relative rounded-lg border border-line bg-surface p-6">
                {sent ? (
                    <div className="flex flex-col items-center gap-3 py-6 text-center">
                        <CheckCircle2
                            className="size-10 text-shoal"
                            aria-hidden="true"
                        />
                        <h1 className="text-lg font-semibold">
                            Thank you, we'll call you soon
                        </h1>
                        <p className="text-sm text-ink-muted">
                            Someone from {company.name} will be in touch
                            shortly.
                        </p>
                        {company.phone && (
                            <a
                                href={`tel:${company.phone}`}
                                className="inline-flex items-center gap-1.5 text-sm text-tide-ink hover:underline"
                            >
                                <Phone className="size-4" aria-hidden="true" />
                                Or call {company.phone}
                            </a>
                        )}
                    </div>
                ) : (
                    <Form
                        {...store.form(slug)}
                        options={{ preserveScroll: true }}
                        className="flex flex-col gap-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div>
                                    <h1 className="text-lg font-semibold">
                                        Tell us what you're looking for
                                    </h1>
                                    <p className="mt-1 text-sm text-ink-muted">
                                        Leave your number and we'll call you
                                        back with details, prices and a time for
                                        a site visit.
                                    </p>
                                </div>

                                <Field
                                    label="Your name"
                                    htmlFor="e-name"
                                    error={errors.name}
                                >
                                    <Input
                                        id="e-name"
                                        name="name"
                                        required
                                        maxLength={150}
                                        autoComplete="name"
                                        aria-invalid={
                                            errors.name ? true : undefined
                                        }
                                    />
                                </Field>

                                <PhoneInput
                                    label="Mobile number"
                                    name="mobile"
                                    required
                                    error={errors.mobile}
                                />

                                <Field
                                    label="Email"
                                    htmlFor="e-email"
                                    error={errors.email}
                                    optional
                                >
                                    <Input
                                        id="e-email"
                                        name="email"
                                        type="email"
                                        autoComplete="email"
                                    />
                                </Field>

                                {projects.length > 0 && (
                                    <Field
                                        label="Project you're interested in"
                                        htmlFor="e-project"
                                        error={errors.project_id}
                                        optional
                                    >
                                        <SelectInput
                                            id="e-project"
                                            name="project_id"
                                            options={projects}
                                            placeholder="Not sure yet"
                                            defaultValue={
                                                projectId
                                                    ? String(projectId)
                                                    : ''
                                            }
                                        />
                                    </Field>
                                )}

                                <Field
                                    label="What you're looking for"
                                    htmlFor="e-message"
                                    error={errors.message}
                                    optional
                                >
                                    <TextArea
                                        id="e-message"
                                        name="message"
                                        rows={3}
                                        maxLength={1000}
                                        placeholder="2 BHK, budget around 80 lakh, moving in next year"
                                    />
                                </Field>

                                {/* People never see this field; form-filling bots fill it. */}
                                <div
                                    aria-hidden="true"
                                    className="absolute -left-[9999px] h-0 w-0 overflow-hidden"
                                >
                                    <label>
                                        Website
                                        <input
                                            type="text"
                                            name="website"
                                            tabIndex={-1}
                                            autoComplete="off"
                                        />
                                    </label>
                                </div>
                                {campaign && (
                                    <input
                                        type="hidden"
                                        name="c"
                                        value={campaign.code}
                                    />
                                )}
                                {Object.entries(utm).map(([k, v]) => (
                                    <input
                                        key={k}
                                        type="hidden"
                                        name={k}
                                        value={v}
                                    />
                                ))}

                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Request a call back
                                </Button>
                                <p className="text-xs text-ink-muted">
                                    We use your details only to contact you
                                    about this enquiry.
                                </p>
                            </>
                        )}
                    </Form>
                )}
            </section>
        </PublicShell>
    );
}
