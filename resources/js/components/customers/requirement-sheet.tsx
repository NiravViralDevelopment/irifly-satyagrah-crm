import { Form } from '@inertiajs/react';
import { RequirementFields } from '@/components/customers/requirement-fields';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import { store, update } from '@/routes/customers/requirements';
import type { CustomerOptions, IntentValue, Requirement } from '@/types/crm';

/** Add or edit one requirement of a customer. */
export function RequirementSheet({
    open,
    onOpenChange,
    customerId,
    customerName,
    requirement = null,
    defaultIntent,
    options,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    customerId: number;
    customerName: string;
    requirement?: Requirement | null;
    defaultIntent: IntentValue;
    options: CustomerOptions;
}) {
    const editing = requirement !== null;

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent
                side="right"
                className="w-full gap-0 overflow-y-auto bg-surface p-0 sm:max-w-xl"
            >
                <SheetHeader className="border-b border-line px-6 py-4">
                    <SheetTitle className="text-base font-semibold text-ink">
                        {editing ? 'Edit requirement' : 'Add requirement'}
                    </SheetTitle>
                    <SheetDescription className="text-sm text-ink-muted">
                        What {customerName} is looking for, or the property they
                        want to sell or rent out.
                    </SheetDescription>
                </SheetHeader>

                <Form
                    key={`${requirement?.id ?? 'new'}-${open ? 'open' : 'closed'}`}
                    {...(editing
                        ? update.form({
                              customer: customerId,
                              requirement: requirement.id,
                          })
                        : store.form(customerId))}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="flex flex-col"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="px-6 py-5">
                                <RequirementFields
                                    options={options}
                                    requirement={requirement}
                                    defaultIntent={defaultIntent}
                                    errors={
                                        errors as Record<
                                            string,
                                            string | undefined
                                        >
                                    }
                                    showStatus={editing}
                                />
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
                                    {editing
                                        ? 'Save requirement'
                                        : 'Add requirement'}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </SheetContent>
        </Sheet>
    );
}
