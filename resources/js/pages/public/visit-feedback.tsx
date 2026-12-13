import { Head, useForm } from '@inertiajs/react';
import { CheckCircle2, Star } from 'lucide-react';
import { useState } from 'react';
import { PublicShell } from '@/components/public/public-shell';
import { Button } from '@/components/ui/button';
import { Field, TextArea } from '@/design-system';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { store } from '@/routes/visit-feedback';

type Props = {
    token: string;
    company: { name: string | null; logo: string | null };
    visit: { place: string | null; on: string | null; name: string | null };
    answered: boolean;
};

const words = ['', 'Poor', 'Not great', 'Okay', 'Good', 'Excellent'];

/** A visitor rates their site visit, from the link the salesperson sent. */
export default function VisitFeedback({
    token,
    company,
    visit,
    answered,
}: Props) {
    const form = useForm({ rating: 0, comments: '' });
    const [hover, setHover] = useState(0);
    const shown = hover || form.data.rating;

    return (
        <PublicShell company={company}>
            <Head title="Your site visit" />
            <section className="rounded-lg border border-line bg-surface p-6">
                {answered ? (
                    <div className="flex flex-col items-center gap-3 py-6 text-center">
                        <CheckCircle2
                            className="size-10 text-shoal"
                            aria-hidden="true"
                        />
                        <h1 className="text-lg font-semibold">
                            Thank you for your feedback
                        </h1>
                        <p className="text-sm text-ink-muted">
                            {company.name} has received it.
                        </p>
                    </div>
                ) : (
                    <form
                        className="flex flex-col gap-5"
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.post(store(token).url, {
                                preserveScroll: true,
                            });
                        }}
                    >
                        <div>
                            <h1 className="text-lg font-semibold">
                                {visit.name
                                    ? `How was your visit, ${visit.name.split(' ')[0]}?`
                                    : 'How was your visit?'}
                            </h1>
                            <p className="mt-1 text-sm text-ink-muted">
                                {visit.place ?? 'Your site visit'}
                                {visit.on && <>, {formatDate(visit.on)}</>}
                            </p>
                        </div>

                        <fieldset>
                            <legend className="mb-2 text-xs font-medium text-ink-muted">
                                Your rating
                            </legend>
                            <div
                                className="flex items-center gap-1"
                                onMouseLeave={() => setHover(0)}
                            >
                                {[1, 2, 3, 4, 5].map((n) => (
                                    <label
                                        key={n}
                                        className="cursor-pointer rounded-md p-1 focus-within:outline-2 focus-within:outline-focus"
                                        onMouseEnter={() => setHover(n)}
                                    >
                                        <input
                                            type="radio"
                                            name="rating"
                                            value={n}
                                            checked={form.data.rating === n}
                                            onChange={() =>
                                                form.setData('rating', n)
                                            }
                                            className="sr-only"
                                        />
                                        <Star
                                            className={cn(
                                                'size-9',
                                                n <= shown
                                                    ? 'fill-amber text-amber'
                                                    : 'text-line-strong',
                                            )}
                                            aria-hidden="true"
                                        />
                                        <span className="sr-only">
                                            {n} of 5, {words[n]}
                                        </span>
                                    </label>
                                ))}
                                <span className="ml-2 text-sm text-ink-muted">
                                    {words[shown]}
                                </span>
                            </div>
                            {form.errors.rating && (
                                <p
                                    className="mt-1 text-xs text-coral-ink"
                                    role="alert"
                                >
                                    {form.errors.rating}
                                </p>
                            )}
                        </fieldset>

                        <Field
                            label="Anything you'd like to tell us"
                            htmlFor="comments"
                            error={form.errors.comments}
                            optional
                        >
                            <TextArea
                                id="comments"
                                rows={4}
                                maxLength={2000}
                                value={form.data.comments}
                                onChange={(e) =>
                                    form.setData('comments', e.target.value)
                                }
                                placeholder="What you liked, and anything that would help you decide"
                            />
                        </Field>

                        <Button
                            type="submit"
                            disabled={form.processing || form.data.rating === 0}
                        >
                            Send feedback
                        </Button>
                    </form>
                )}
            </section>
        </PublicShell>
    );
}
