import { router } from '@inertiajs/react';
import { Check, Minus } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { SelectInput, StatusBadge } from '@/design-system';
import { moduleOpen, moduleSetting } from '@/lib/platform';
import type { ModuleSetting } from '@/lib/platform';
import { modules as groupModules } from '@/routes/admin/groups';
import type {
    GroupDetail,
    ModuleOption,
    ModuleValue,
    Plan,
} from '@/types/platform';

const choices = [
    { value: 'plan', label: 'Follow the plan' },
    { value: 'on', label: 'Always on' },
    { value: 'off', label: 'Always off' },
];

/**
 * Which modules this group can open. Each one follows the plan unless switched
 * on (to let a group use a bigger plan's module, say) or off for this group alone.
 */
export function ModulesEditor({
    group,
    plan,
    modules,
}: {
    group: GroupDetail;
    plan: Plan | null;
    modules: ModuleOption[];
}) {
    const initial = Object.fromEntries(
        modules.map((m) => [
            m.value,
            moduleSetting(m.value, group.moduleOverrides),
        ]),
    ) as Record<ModuleValue, ModuleSetting>;
    const [settings, setSettings] = useState(initial);
    const [saving, setSaving] = useState(false);
    const planModules = plan?.modules ?? [];
    const changed = modules.some((m) => settings[m.value] !== initial[m.value]);

    const overrides = Object.fromEntries(
        Object.entries(settings)
            .filter(([, v]) => v !== 'plan')
            .map(([k, v]) => [k, v === 'on']),
    ) as Partial<Record<ModuleValue, boolean>>;

    const save = () => {
        setSaving(true);
        router.put(
            groupModules(group.id).url,
            { overrides: settings },
            { preserveScroll: true, onFinish: () => setSaving(false) },
        );
    };

    return (
        <div>
            <ul className="divide-y divide-line">
                {modules.map((m) => {
                    const inPlan = planModules.includes(m.value);
                    const open = moduleOpen(m.value, planModules, overrides);

                    return (
                        <li
                            key={m.value}
                            className="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3"
                        >
                            <div className="min-w-0 flex-1 basis-64">
                                <p className="font-medium text-ink">
                                    {m.label}
                                </p>
                                <p className="text-[13px] text-ink-muted">
                                    {m.description}
                                </p>
                            </div>
                            <span className="flex w-28 items-center gap-1.5 text-[13px] text-ink-muted">
                                {inPlan ? (
                                    <Check
                                        className="size-4 text-tide-ink"
                                        aria-hidden="true"
                                    />
                                ) : (
                                    <Minus
                                        className="size-4"
                                        aria-hidden="true"
                                    />
                                )}
                                {inPlan ? 'In plan' : 'Not in plan'}
                            </span>
                            <SelectInput
                                aria-label={`${m.label} access`}
                                wrapperClassName="w-44"
                                value={settings[m.value]}
                                onChange={(e) =>
                                    setSettings((s) => ({
                                        ...s,
                                        [m.value]: e.target
                                            .value as ModuleSetting,
                                    }))
                                }
                                options={choices}
                            />
                            <span className="w-16 text-right">
                                {open ? (
                                    <StatusBadge tone="tide">Open</StatusBadge>
                                ) : (
                                    <StatusBadge>Closed</StatusBadge>
                                )}
                            </span>
                        </li>
                    );
                })}
            </ul>
            <div className="flex items-center justify-end gap-2 border-t border-line px-4 py-3">
                {changed && (
                    <span className="text-sm text-ink-muted">
                        Unsaved changes
                    </span>
                )}
                <Button
                    variant="outline"
                    disabled={!changed || saving}
                    onClick={() => setSettings(initial)}
                >
                    Undo
                </Button>
                <Button disabled={!changed || saving} onClick={save}>
                    {saving && <Spinner />}
                    Save module access
                </Button>
            </div>
        </div>
    );
}
