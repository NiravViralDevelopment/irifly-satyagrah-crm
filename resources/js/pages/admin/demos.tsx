import { Head, router } from '@inertiajs/react';
import { CalendarCheck, Mail, MessageCircle, Phone, Undo2 } from 'lucide-react';
import { useState } from 'react';
import { TabBar } from '@/components/platform/tab-bar';
import { Button } from '@/components/ui/button';
import { EmptyState, PageHeader, Pagination, Panel } from '@/design-system';
import { formatDate, formatPhoneIN, formatTime } from '@/lib/format';
import {
    index as demosIndex,
    update as demosUpdate,
} from '@/routes/admin/demos';
import type { Paginated } from '@/types/platform';

type Demo = {
    id: number;
    name: string;
    mobile: string;
    email: string | null;
    business: string | null;
    city: string | null;
    teamSize: string | null;
    message: string | null;
    at: string;
    contactedAt: string | null;
    contactedBy: string | null;
};

/** Demo requests from the landing page. Call new ones within a working day. */
export default function DemoRequests({
    demos,
    tab,
    counts,
}: {
    demos: Paginated<Demo>;
    tab: 'new' | 'contacted';
    counts: { new: number; contacted: number };
}) {
    const [busy, setBusy] = useState<number | null>(null);

    const mark = (demo: Demo, contacted: boolean) =>
        router.patch(
            demosUpdate(demo.id).url,
            { contacted },
            {
                preserveScroll: true,
                onStart: () => setBusy(demo.id),
                onFinish: () => setBusy(null),
            },
        );

    return (
        <>
            <Head title="Demo requests" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Demo requests"
                    description={
                        counts.new > 0
                            ? `${counts.new} waiting for a call. People who asked on the landing page expect one within a working day.`
                            : 'Everyone who asked for a demo has been contacted.'
                    }
                />
                <Panel>
                    <TabBar
                        label="Demo requests"
                        tabs={[
                            {
                                value: 'new',
                                label: 'To call',
                                count: counts.new,
                            },
                            {
                                value: 'contacted',
                                label: 'Contacted',
                                count: counts.contacted,
                            },
                        ]}
                        value={tab}
                        onChange={(next) =>
                            router.get(
                                demosIndex().url,
                                next === 'new' ? {} : { tab: next },
                                { preserveState: true, replace: true },
                            )
                        }
                    />
                    {demos.data.length === 0 ? (
                        <EmptyState
                            icon={CalendarCheck}
                            title={
                                tab === 'new'
                                    ? 'No one waiting for a call'
                                    : 'No one contacted yet'
                            }
                            description={
                                tab === 'new'
                                    ? 'Requests from the Book a demo form on the landing page appear here.'
                                    : undefined
                            }
                        />
                    ) : (
                        <ul className="divide-y divide-line">
                            {demos.data.map((d) => (
                                <li
                                    key={d.id}
                                    className="flex flex-col gap-3 px-4 py-4 md:flex-row md:items-start md:justify-between"
                                >
                                    <div className="min-w-0">
                                        <p className="font-medium text-ink">
                                            {d.name}
                                            {d.business && (
                                                <span className="font-normal text-ink-muted">
                                                    , {d.business}
                                                </span>
                                            )}
                                        </p>
                                        <p className="text-sm text-ink-muted">
                                            {[
                                                d.city,
                                                d.teamSize &&
                                                    `${d.teamSize} people`,
                                                `asked ${formatDate(d.at)} at ${formatTime(d.at)}`,
                                            ]
                                                .filter(Boolean)
                                                .join(', ')}
                                        </p>
                                        {d.message && (
                                            <p className="mt-2 max-w-prose text-sm whitespace-pre-line text-ink">
                                                {d.message}
                                            </p>
                                        )}
                                        <div className="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm">
                                            <a
                                                href={`tel:${d.mobile}`}
                                                className="inline-flex items-center gap-1.5 text-tide-ink hover:underline"
                                            >
                                                <Phone
                                                    className="size-3.5"
                                                    aria-hidden="true"
                                                />
                                                {formatPhoneIN(d.mobile)}
                                            </a>
                                            <a
                                                href={`https://wa.me/${d.mobile.replace(/\D/g, '')}`}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="inline-flex items-center gap-1.5 text-tide-ink hover:underline"
                                            >
                                                <MessageCircle
                                                    className="size-3.5"
                                                    aria-hidden="true"
                                                />
                                                WhatsApp
                                            </a>
                                            {d.email && (
                                                <a
                                                    href={`mailto:${d.email}`}
                                                    className="inline-flex items-center gap-1.5 text-tide-ink hover:underline"
                                                >
                                                    <Mail
                                                        className="size-3.5"
                                                        aria-hidden="true"
                                                    />
                                                    {d.email}
                                                </a>
                                            )}
                                        </div>
                                        {d.contactedAt && (
                                            <p className="mt-2 text-xs text-ink-muted">
                                                Contacted{' '}
                                                {formatDate(d.contactedAt)}
                                                {d.contactedBy &&
                                                    ` by ${d.contactedBy}`}
                                            </p>
                                        )}
                                    </div>
                                    {d.contactedAt ? (
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            disabled={busy === d.id}
                                            onClick={() => mark(d, false)}
                                        >
                                            <Undo2 />
                                            Move back to call
                                        </Button>
                                    ) : (
                                        <Button
                                            size="sm"
                                            disabled={busy === d.id}
                                            onClick={() => mark(d, true)}
                                        >
                                            <CalendarCheck />
                                            Mark as contacted
                                        </Button>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                    <Pagination page={demos} noun="requests" />
                </Panel>
            </div>
        </>
    );
}
