import type { ReactNode } from 'react';

/** Label and value rows for a record's details. Empty values read "Not set". */
export function DetailList({
    items,
}: {
    items: { label: string; value: ReactNode }[];
}) {
    return (
        <dl className="divide-y divide-line">
            {items.map((d) => (
                <div
                    key={d.label}
                    className="grid grid-cols-[104px_1fr] gap-3 px-4 py-2.5 text-sm"
                >
                    <dt className="text-ink-muted">{d.label}</dt>
                    <dd className="min-w-0 break-words text-ink">
                        {d.value === null ||
                        d.value === undefined ||
                        d.value === '' ? (
                            <span className="text-ink-muted">Not set</span>
                        ) : (
                            d.value
                        )}
                    </dd>
                </div>
            ))}
        </dl>
    );
}
