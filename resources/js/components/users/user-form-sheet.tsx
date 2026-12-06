import { Form } from '@inertiajs/react';
import { useState } from 'react';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import { Field, PhoneInput, SelectInput } from '@/design-system';
import { store, update } from '@/routes/users';
import type { Option, TeamMember } from '@/types/crm';

export const roleHelp: Record<string, string> = {
    owner: 'Runs the company account. There is one owner.',
    admin: 'Sees every lead and adds, changes and turns off people.',
    manager:
        'Sees and manages every lead, imports and exports. Cannot add people.',
    agent: 'Sees only the leads assigned to them or added by them.',
};

/** Add someone to the company, or change a person's name, mobile and role. */
export function UserFormSheet({
    open,
    onOpenChange,
    member = null,
    roles,
    passwordHint,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    member?: TeamMember | null;
    roles: Option[];
    passwordHint: string;
}) {
    const editing = member !== null;
    const [role, setRole] = useState<string>(member?.role?.value ?? 'agent');

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent
                side="right"
                className="w-full gap-0 overflow-y-auto bg-surface p-0 sm:max-w-md"
            >
                <SheetHeader className="border-b border-line px-6 py-4">
                    <SheetTitle className="text-base font-semibold text-ink">
                        {editing ? `Edit ${member.name}` : 'Add user'}
                    </SheetTitle>
                    <SheetDescription className="text-sm text-ink-muted">
                        {editing
                            ? 'Changes apply the next time they open a page.'
                            : 'You set their first password. Share it with them; they can change it in Settings.'}
                    </SheetDescription>
                </SheetHeader>

                <Form
                    key={`${member?.id ?? 'new'}-${open ? 'open' : 'closed'}`}
                    {...(editing ? update.form(member.id) : store.form())}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="flex flex-col"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="flex flex-col gap-4 px-6 py-5">
                                {(errors as Record<string, string>).form && (
                                    <p
                                        role="alert"
                                        className="rounded-md bg-coral-soft px-3 py-2 text-sm text-coral-ink"
                                    >
                                        {
                                            (errors as Record<string, string>)
                                                .form
                                        }
                                    </p>
                                )}
                                <Field
                                    label="Full name"
                                    htmlFor="user-name"
                                    error={errors.name}
                                >
                                    <Input
                                        id="user-name"
                                        name="name"
                                        required
                                        maxLength={120}
                                        autoComplete="off"
                                        defaultValue={member?.name ?? ''}
                                        aria-invalid={
                                            errors.name ? true : undefined
                                        }
                                    />
                                </Field>

                                {editing ? (
                                    <div className="flex flex-col gap-1.5">
                                        <span className="text-xs font-medium text-ink-muted">
                                            Email
                                        </span>
                                        <span className="text-sm text-ink">
                                            {member.email}
                                        </span>
                                    </div>
                                ) : (
                                    <Field
                                        label="Email"
                                        htmlFor="user-email"
                                        error={errors.email}
                                        hint="They sign in with this email."
                                    >
                                        <Input
                                            id="user-email"
                                            name="email"
                                            type="email"
                                            required
                                            autoComplete="off"
                                            aria-invalid={
                                                errors.email ? true : undefined
                                            }
                                        />
                                    </Field>
                                )}

                                <PhoneInput
                                    label="Mobile number (optional)"
                                    name="phone"
                                    defaultValue={member?.phone ?? null}
                                    error={errors.phone}
                                />

                                <Field
                                    label="Role"
                                    htmlFor="user-role"
                                    error={errors.role}
                                    hint={roleHelp[role]}
                                >
                                    <SelectInput
                                        id="user-role"
                                        name="role"
                                        options={roles}
                                        value={role}
                                        onChange={(e) =>
                                            setRole(e.target.value)
                                        }
                                        invalid={Boolean(errors.role)}
                                    />
                                </Field>

                                {!editing && (
                                    <>
                                        <Field
                                            label="Password"
                                            htmlFor="user-password"
                                            error={errors.password}
                                            hint={passwordHint}
                                        >
                                            <PasswordInput
                                                id="user-password"
                                                name="password"
                                                required
                                                autoComplete="new-password"
                                            />
                                        </Field>
                                        <Field
                                            label="Confirm password"
                                            htmlFor="user-password-confirmation"
                                        >
                                            <PasswordInput
                                                id="user-password-confirmation"
                                                name="password_confirmation"
                                                required
                                                autoComplete="new-password"
                                            />
                                        </Field>
                                    </>
                                )}
                            </div>

                            <div className="sticky bottom-0 flex justify-end gap-2 border-t border-line bg-surface px-6 py-3">
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => onOpenChange(false)}
                                >
                                    Cancel
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    {editing ? 'Save changes' : 'Add user'}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </SheetContent>
        </Sheet>
    );
}
