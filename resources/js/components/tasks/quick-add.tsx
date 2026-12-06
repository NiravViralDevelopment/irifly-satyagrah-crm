import { Form } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { quickDates } from '@/lib/tasks';
import { cn } from '@/lib/utils';
import { store } from '@/routes/tasks';
import type { FollowUpSubject } from '@/types/crm';

/** Type a task and press Enter. A date is one tap; everything else can wait. */
export function QuickAddTask({
    related = null,
    compact = false,
}: {
    related?: FollowUpSubject | null;
    compact?: boolean;
}) {
    const [date, setDate] = useState('');
    const quick = quickDates();

    return (
        <Form
            {...store.form()}
            options={{ preserveScroll: true }}
            resetOnSuccess={['title']}
            onSuccess={() => setDate('')}
            className={cn(
                'flex flex-col gap-2',
                compact ? 'px-4 py-3' : 'border-b border-line px-4 py-3',
            )}
        >
            {({ processing, errors }) => (
                <>
                    {related && (
                        <>
                            <input
                                type="hidden"
                                name="related_type"
                                value={related.kind}
                            />
                            <input
                                type="hidden"
                                name="related_id"
                                value={related.id}
                            />
                        </>
                    )}
                    <input type="hidden" name="due_date" value={date} />
                    <div className="flex gap-2">
                        <Input
                            name="title"
                            required
                            maxLength={200}
                            placeholder={
                                related
                                    ? `Add a task about ${related.name}`
                                    : 'Add a task, then press Enter'
                            }
                            aria-label="New task"
                            aria-invalid={errors.title ? true : undefined}
                            autoComplete="off"
                        />
                        <Button
                            type="submit"
                            variant="outline"
                            disabled={processing}
                            aria-label="Add task"
                        >
                            {processing ? <Spinner /> : <Plus />}
                            {!compact && 'Add'}
                        </Button>
                    </div>
                    <div className="flex flex-wrap items-center gap-1.5 text-xs text-ink-muted">
                        <span>Due</span>
                        {[{ label: 'No date', value: '' }, ...quick].map(
                            (q) => (
                                <button
                                    key={q.label}
                                    type="button"
                                    aria-pressed={date === q.value}
                                    onClick={() => setDate(q.value)}
                                    className={cn(
                                        'rounded-full border px-2 py-0.5 font-medium',
                                        date === q.value
                                            ? 'border-tide bg-tide-soft text-tide-ink'
                                            : 'border-line text-ink hover:bg-surface-sunken',
                                    )}
                                >
                                    {q.label}
                                </button>
                            ),
                        )}
                    </div>
                    {errors.title && (
                        <p className="text-xs text-coral-ink">{errors.title}</p>
                    )}
                </>
            )}
        </Form>
    );
}
