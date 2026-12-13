import { Head, useForm } from '@inertiajs/react';
import { CheckCircle2, Download, FileSignature } from 'lucide-react';
import { BookingFormDocument } from '@/components/bookings/booking-form-document';
import type { BookingFormProps } from '@/components/bookings/booking-form-document';
import { SignaturePad } from '@/components/bookings/signature-pad';
import { PublicShell } from '@/components/public/public-shell';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Field } from '@/design-system';
import { formatDate, formatTime } from '@/lib/format';
import { pdf, store } from '@/routes/signatures';

type Props = {
    token: string;
    state: 'open' | 'signed' | 'closed';
    signerName: string;
    expiresAt: string;
    signedAt: string | null;
    signedName: string | null;
    canDownload: boolean;
    companyName: string | null;
    form: BookingFormProps | null;
};

/** The buyer's page for reading and signing their booking form on screen. */
export default function SignBooking({
    token,
    state,
    signerName,
    expiresAt,
    signedAt,
    signedName,
    canDownload,
    companyName,
    form,
}: Props) {
    const { data, setData, post, processing, errors } = useForm({
        name: signerName,
        agree: false,
        signature: null as string | null,
    });
    const company = {
        name: form?.company.name ?? companyName,
        logo: form?.company.logo ?? null,
    };

    return (
        <PublicShell company={company} wide>
            <Head title="Sign your booking form" />

            {state === 'closed' && (
                <section className="rounded-lg border border-line bg-surface p-6 text-center">
                    <h1 className="text-lg font-semibold">
                        This link no longer works
                    </h1>
                    <p className="mt-2 text-sm text-ink-muted">
                        It has expired or was replaced by a newer one. Ask{' '}
                        {company.name ?? 'the sales team'} to send you a new
                        link.
                    </p>
                </section>
            )}

            {state === 'signed' && (
                <section className="flex flex-col items-center gap-3 rounded-lg border border-line bg-surface p-6 text-center">
                    <CheckCircle2
                        className="size-10 text-shoal"
                        aria-hidden="true"
                    />
                    <h1 className="text-lg font-semibold">
                        Signed. Thank you, {signedName ?? signerName}
                    </h1>
                    {signedAt && (
                        <p className="text-sm text-ink-muted">
                            You signed on {formatDate(signedAt)} at{' '}
                            {formatTime(signedAt)}. {company.name} has a copy.
                        </p>
                    )}
                    {canDownload && (
                        <Button asChild>
                            <a href={pdf(token).url}>
                                <Download />
                                Download your signed copy
                            </a>
                        </Button>
                    )}
                </section>
            )}

            {state === 'open' && (
                <section className="flex items-start gap-3 rounded-lg border border-tide/30 bg-tide-soft/40 p-4 text-sm">
                    <FileSignature
                        className="mt-0.5 size-5 shrink-0 text-tide-ink"
                        aria-hidden="true"
                    />
                    <p>
                        <span className="font-medium">
                            Please read your booking form, then sign at the
                            bottom.
                        </span>{' '}
                        <span className="text-ink-muted">
                            This link works until {formatDate(expiresAt)}.
                        </span>
                    </p>
                </section>
            )}

            {form && state !== 'closed' && <BookingFormDocument {...form} />}

            {state === 'open' && (
                <section className="rounded-lg border border-line bg-surface p-6">
                    <h2 className="text-base font-semibold">Sign</h2>
                    <form
                        className="mt-4 flex flex-col gap-5"
                        onSubmit={(e) => {
                            e.preventDefault();
                            post(store(token).url, { preserveScroll: true });
                        }}
                    >
                        <Field
                            label="Your full name"
                            htmlFor="sign-name"
                            error={errors.name}
                        >
                            <Input
                                id="sign-name"
                                value={data.name}
                                onChange={(e) =>
                                    setData('name', e.target.value)
                                }
                                maxLength={150}
                                autoComplete="name"
                                required
                            />
                        </Field>

                        <label className="flex items-start gap-2.5 text-sm">
                            <input
                                type="checkbox"
                                checked={data.agree}
                                onChange={(e) =>
                                    setData('agree', e.target.checked)
                                }
                                className="mt-0.5 size-4 accent-tide"
                            />
                            <span>
                                I have read the booking form above and agree to
                                the declaration. I am signing it electronically.
                            </span>
                        </label>
                        {errors.agree && (
                            <p className="-mt-3 text-xs text-coral-ink">
                                {errors.agree}
                            </p>
                        )}

                        <div className="flex flex-col gap-1.5">
                            <span className="text-sm font-medium">
                                Your signature
                            </span>
                            <SignaturePad
                                invalid={Boolean(errors.signature)}
                                onChange={(png) => setData('signature', png)}
                            />
                            {errors.signature && (
                                <p className="text-xs text-coral-ink">
                                    {errors.signature}
                                </p>
                            )}
                        </div>

                        <p className="text-[13px] text-ink-muted">
                            When you sign, the time, your IP address and your
                            device are recorded with the form, and you get a
                            signed PDF copy.
                        </p>

                        <div>
                            <Button
                                type="submit"
                                disabled={
                                    processing ||
                                    !data.agree ||
                                    !data.signature ||
                                    data.name.trim().length < 2
                                }
                            >
                                {processing && <Spinner />}
                                Sign the booking form
                            </Button>
                        </div>
                    </form>
                </section>
            )}
        </PublicShell>
    );
}
