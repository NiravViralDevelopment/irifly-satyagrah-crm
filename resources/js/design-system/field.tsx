import { ChevronDown } from 'lucide-react';
import type {
    ReactNode,
    SelectHTMLAttributes,
    TextareaHTMLAttributes,
} from 'react';
import { cn } from '@/lib/utils';
import type { Option } from '@/types/crm';

/** Label above, control, then an error or a hint. Errors say how to fix the problem. */
export function Field({
    label,
    htmlFor,
    error,
    hint,
    optional,
    className,
    children,
}: {
    label: string;
    htmlFor: string;
    error?: string;
    hint?: string;
    optional?: boolean;
    className?: string;
    children: ReactNode;
}) {
    return (
        <div className={cn('flex flex-col gap-1.5', className)}>
            <label
                htmlFor={htmlFor}
                className="text-xs font-medium text-ink-muted"
            >
                {label}
                {optional && <span className="font-normal"> (optional)</span>}
            </label>
            {children}
            {(error || hint) && (
                <p
                    id={`${htmlFor}-help`}
                    className={cn(
                        'text-xs',
                        error ? 'text-coral-ink' : 'text-ink-muted',
                    )}
                >
                    {error ?? hint}
                </p>
            )}
        </div>
    );
}

const control =
    'h-control-md w-full rounded-md border bg-surface px-3 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus';

/** Native select styled like the other controls; works with Inertia <Form> without extra wiring. */
export function SelectInput({
    options,
    placeholder,
    invalid,
    className,
    wrapperClassName,
    ...props
}: SelectHTMLAttributes<HTMLSelectElement> & {
    options: Option[];
    placeholder?: string;
    invalid?: boolean;
    wrapperClassName?: string;
}) {
    return (
        <div className={cn('relative', wrapperClassName)}>
            <select
                {...props}
                aria-invalid={invalid || undefined}
                className={cn(
                    control,
                    'appearance-none pr-8',
                    invalid ? 'border-coral' : 'border-line-strong',
                    className,
                )}
            >
                {placeholder !== undefined && (
                    <option value="">{placeholder}</option>
                )}
                {options.map((o) => (
                    <option key={o.value} value={o.value}>
                        {o.label}
                    </option>
                ))}
            </select>
            <ChevronDown
                aria-hidden="true"
                className="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-ink-muted"
            />
        </div>
    );
}

export function TextArea({
    invalid,
    className,
    ...props
}: TextareaHTMLAttributes<HTMLTextAreaElement> & { invalid?: boolean }) {
    return (
        <textarea
            {...props}
            aria-invalid={invalid || undefined}
            className={cn(
                'min-h-20 w-full rounded-md border bg-surface px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus',
                invalid ? 'border-coral' : 'border-line-strong',
                className,
            )}
        />
    );
}
