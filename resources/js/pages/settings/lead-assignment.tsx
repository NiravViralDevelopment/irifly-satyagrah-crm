import { Head, useForm } from '@inertiajs/react';
import { Shuffle } from 'lucide-react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Field, OwnerAvatar, StatusBadge } from '@/design-system';
import { cn } from '@/lib/utils';
import { edit, update } from '@/routes/lead-assignment';
import type { Agent } from '@/types/crm';

type Person = Agent & { openLeads: number; projects: string[] };

type Props = {
    settings: {
        enabled: boolean;
        userIds: number[];
        maxOpenLeads: number | null;
    };
    people: Person[];
    next: Agent | null;
    hasProjects: boolean;
};

/** Owners and admins: hand new leads out automatically, in turn. */
export default function LeadAssignment({
    settings,
    people,
    next,
    hasProjects,
}: Props) {
    const form = useForm({
        enabled: settings.enabled,
        user_ids: settings.userIds,
        max_open_leads:
            settings.maxOpenLeads === null ? '' : String(settings.maxOpenLeads),
    });
    const chosen = new Set(form.data.user_ids);

    const toggle = (id: number) =>
        form.setData(
            'user_ids',
            chosen.has(id)
                ? form.data.user_ids.filter((x) => x !== id)
                : [...form.data.user_ids, id],
        );

    return (
        <>
            <Head title="Lead assignment" />
            <h1 className="sr-only">Lead assignment</h1>

            <form
                className="space-y-6"
                onSubmit={(e) => {
                    e.preventDefault();
                    form.put(update().url, { preserveScroll: true });
                }}
            >
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <Heading
                        variant="small"
                        title="Hand out new leads automatically"
                        description="New leads that nobody is chosen for go to the people below in turn: from the website form, imports, inquiries and calls. Anyone can still be reassigned by hand."
                    />
                    <StatusBadge tone={settings.enabled ? 'shoal' : 'neutral'}>
                        {settings.enabled ? 'On' : 'Off'}
                    </StatusBadge>
                </div>

                <label className="flex items-start gap-2.5 rounded-md border border-line p-4">
                    <input
                        type="checkbox"
                        checked={form.data.enabled}
                        onChange={(e) =>
                            form.setData('enabled', e.target.checked)
                        }
                        className="mt-0.5 size-4 accent-tide"
                    />
                    <span className="text-sm text-ink">
                        Assign new leads automatically
                        <span className="block text-xs text-ink-muted">
                            Off: new leads stay unassigned until a manager hands
                            them out.
                        </span>
                    </span>
                </label>

                <fieldset className="space-y-2">
                    <legend className="mb-1 text-xs font-medium text-ink-muted">
                        Who gets leads
                    </legend>
                    <ul className="divide-y divide-line rounded-md border border-line">
                        {people.map((p) => (
                            <li key={p.id}>
                                <label
                                    className={cn(
                                        'flex cursor-pointer items-center gap-3 px-3 py-2.5',
                                        chosen.has(p.id) && 'bg-tide-soft/40',
                                    )}
                                >
                                    <input
                                        type="checkbox"
                                        checked={chosen.has(p.id)}
                                        onChange={() => toggle(p.id)}
                                        className="size-4 accent-tide"
                                    />
                                    <OwnerAvatar
                                        initials={p.initials}
                                        name={p.name}
                                        avatar={p.avatar}
                                    />
                                    <span className="min-w-0 flex-1 text-sm">
                                        <span className="font-medium text-ink">
                                            {p.name}
                                        </span>
                                        <span className="text-ink-muted">
                                            {p.role && <>, {p.role}</>}
                                        </span>
                                        {hasProjects &&
                                            p.projects.length > 0 && (
                                                <span className="block text-xs text-ink-muted">
                                                    Only {p.projects.join(', ')}
                                                </span>
                                            )}
                                    </span>
                                    <span className="text-xs text-ink-muted tabular-nums">
                                        {p.openLeads} open
                                    </span>
                                </label>
                            </li>
                        ))}
                    </ul>
                    {form.errors.user_ids && (
                        <p className="text-xs text-coral-ink" role="alert">
                            {form.errors.user_ids}
                        </p>
                    )}
                    {hasProjects && (
                        <p className="text-xs text-ink-muted">
                            People limited to some projects only get leads for
                            those projects.
                        </p>
                    )}
                </fieldset>

                <Field
                    label="Most open leads per person"
                    htmlFor="max_open_leads"
                    error={form.errors.max_open_leads}
                    hint="Someone holding this many open leads is skipped until they close some."
                    optional
                    className="max-w-xs"
                >
                    <Input
                        id="max_open_leads"
                        inputMode="numeric"
                        value={form.data.max_open_leads}
                        onChange={(e) =>
                            form.setData(
                                'max_open_leads',
                                e.target.value.replace(/\D/g, ''),
                            )
                        }
                        placeholder="No limit"
                    />
                </Field>

                {settings.enabled && (
                    <p className="flex items-center gap-2 text-sm text-ink-muted">
                        <Shuffle className="size-4" aria-hidden="true" />
                        {next
                            ? `The next new lead goes to ${next.name}.`
                            : 'Everyone chosen is at their limit, so new leads stay unassigned for now.'}
                    </p>
                )}

                <Button disabled={form.processing}>Save</Button>
            </form>
        </>
    );
}

LeadAssignment.layout = {
    breadcrumbs: [{ title: 'Lead assignment', href: edit() }],
};
