import type { KeyboardEvent, ReactNode } from 'react';
import { cn } from '@/lib/utils';

export type Column<T> = {
    key: string;
    header: string;
    cell: (row: T) => ReactNode;
    align?: 'left' | 'right';
    className?: string;
};

/**
 * The main working surface: leads, deals, invoices and payments are tables first.
 * Comfortable rows (44px) hold a name line and a meta line. Rows open with a
 * click or Enter; j and k move between rows.
 */
export function DataTable<T>({
    columns,
    rows,
    rowKey,
    onOpen,
    rowLabel,
    empty,
    selection,
    className,
}: {
    columns: Column<T>[];
    rows: T[];
    rowKey: (row: T) => string;
    onOpen?: (row: T) => void;
    /** Accessible name for a row, such as the lead's name. */
    rowLabel?: (row: T) => string;
    empty?: ReactNode;
    /** Row selection for bulk actions. Keys come from rowKey. */
    selection?: {
        selected: Set<string>;
        onChange: (next: Set<string>) => void;
    };
    className?: string;
}) {
    if (rows.length === 0 && empty) {
        return <>{empty}</>;
    }

    const onKeyDown = (e: KeyboardEvent<HTMLTableRowElement>, row: T) => {
        const tr = e.currentTarget;

        if (e.target !== tr) {
            return;
        }

        if (e.key === 'Enter' && onOpen) {
            e.preventDefault();
            onOpen(row);
        } else if (e.key === 'j' || e.key === 'ArrowDown') {
            e.preventDefault();
            (tr.nextElementSibling as HTMLElement | null)?.focus();
        } else if (e.key === 'k' || e.key === 'ArrowUp') {
            e.preventDefault();
            (tr.previousElementSibling as HTMLElement | null)?.focus();
        } else if (e.key === 'x' && selection) {
            e.preventDefault();
            toggle(rowKey(row));
        }
    };

    const keys = rows.map(rowKey);
    const allSelected =
        selection !== undefined &&
        keys.length > 0 &&
        keys.every((k) => selection.selected.has(k));
    const someSelected =
        selection !== undefined && keys.some((k) => selection.selected.has(k));

    const toggle = (key: string) => {
        if (!selection) {
            return;
        }

        const next = new Set(selection.selected);

        if (next.has(key)) {
            next.delete(key);
        } else {
            next.add(key);
        }

        selection.onChange(next);
    };

    const checkbox = 'size-4 cursor-pointer rounded-sm accent-[var(--tide)]';

    return (
        <div className={cn('overflow-x-auto', className)}>
            <table className="w-full border-collapse text-sm">
                <thead>
                    <tr>
                        {selection && (
                            <th
                                scope="col"
                                className="h-9 w-10 bg-surface-sunken pl-4"
                            >
                                <input
                                    type="checkbox"
                                    className={checkbox}
                                    aria-label={
                                        allSelected
                                            ? 'Clear selection'
                                            : 'Select all on this page'
                                    }
                                    checked={allSelected}
                                    ref={(el) => {
                                        if (el) {
                                            el.indeterminate =
                                                someSelected && !allSelected;
                                        }
                                    }}
                                    onChange={() =>
                                        selection.onChange(
                                            allSelected
                                                ? new Set()
                                                : new Set([
                                                      ...selection.selected,
                                                      ...keys,
                                                  ]),
                                        )
                                    }
                                />
                            </th>
                        )}
                        {columns.map((col) => (
                            <th
                                key={col.key}
                                scope="col"
                                className={cn(
                                    'h-9 bg-surface-sunken px-3 text-xs font-medium tracking-[0.01em] whitespace-nowrap text-ink-muted',
                                    col.align === 'right'
                                        ? 'text-right'
                                        : 'text-left',
                                    col.className,
                                )}
                            >
                                {col.header}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {rows.map((row) => (
                        <tr
                            key={rowKey(row)}
                            aria-selected={
                                selection
                                    ? selection.selected.has(rowKey(row))
                                    : undefined
                            }
                            tabIndex={onOpen ? 0 : undefined}
                            aria-label={rowLabel?.(row)}
                            onClick={onOpen ? () => onOpen(row) : undefined}
                            onKeyDown={(e) => onKeyDown(e, row)}
                            className={cn(
                                'border-t border-line',
                                onOpen &&
                                    'cursor-pointer hover:bg-surface-sunken focus-visible:bg-tide-soft focus-visible:outline-none',
                                selection?.selected.has(rowKey(row)) &&
                                    'bg-tide-soft hover:bg-tide-soft',
                            )}
                        >
                            {selection && (
                                <td
                                    className="w-10 pl-4"
                                    onClick={(e) => e.stopPropagation()}
                                >
                                    <input
                                        type="checkbox"
                                        className={checkbox}
                                        aria-label={`Select ${rowLabel?.(row) ?? 'row'}`}
                                        checked={selection.selected.has(
                                            rowKey(row),
                                        )}
                                        onChange={() => toggle(rowKey(row))}
                                    />
                                </td>
                            )}
                            {columns.map((col) => (
                                <td
                                    key={col.key}
                                    className={cn(
                                        'h-row px-3 py-1.5 align-middle',
                                        col.align === 'right' &&
                                            'text-right tabular-nums',
                                        col.className,
                                    )}
                                >
                                    {col.cell(row)}
                                </td>
                            ))}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
