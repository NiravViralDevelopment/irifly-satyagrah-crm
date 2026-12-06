import { useId, useState } from 'react';

/**
 * A checkbox that always submits 1 or 0, so turning something off is saved too.
 * (A plain checkbox sends nothing when it is unticked.)
 */
export function ToggleField({
    name,
    label,
    hint,
    defaultChecked,
    onChange,
}: {
    name: string;
    label: string;
    hint?: string;
    defaultChecked: boolean;
    onChange?: (checked: boolean) => void;
}) {
    const id = useId();
    const [checked, setChecked] = useState(defaultChecked);

    return (
        <div className="flex items-start gap-2.5">
            <input type="hidden" name={name} value={checked ? '1' : '0'} />
            <input
                id={id}
                type="checkbox"
                checked={checked}
                onChange={(e) => {
                    setChecked(e.target.checked);
                    onChange?.(e.target.checked);
                }}
                className="mt-0.5 size-4 accent-tide"
                aria-describedby={hint ? `${id}-hint` : undefined}
            />
            <label htmlFor={id} className="text-sm text-ink">
                {label}
                {hint && (
                    <span
                        id={`${id}-hint`}
                        className="block text-xs text-ink-muted"
                    >
                        {hint}
                    </span>
                )}
            </label>
        </div>
    );
}
