import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';

/** An empty screen is an invitation to act: one icon, one sentence, one action. */
export function EmptyState({
    icon: Icon,
    title,
    description,
    action,
}: {
    icon: LucideIcon;
    title: string;
    description?: string;
    action?: ReactNode;
}) {
    return (
        <div className="flex flex-col items-center gap-3 px-6 py-12 text-center">
            <Icon
                className="size-8 text-ink-muted"
                strokeWidth={1.75}
                aria-hidden="true"
            />
            <div className="space-y-1">
                <p className="text-base font-semibold text-ink">{title}</p>
                {description && (
                    <p className="max-w-sm text-sm text-ink-muted">
                        {description}
                    </p>
                )}
            </div>
            {action}
        </div>
    );
}
