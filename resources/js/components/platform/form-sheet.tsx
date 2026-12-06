import { Form } from '@inertiajs/react';
import type { ComponentProps, ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';

type FormProps = ComponentProps<typeof Form>;
type Errors = Record<string, string | undefined>;

type Shared = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description?: ReactNode;
    /** A Wayfinder form target, such as store.form() or update.form(id). */
    form: { action: string; method: string } & Partial<FormProps>;
    submitLabel: string;
    /** Turns the submit button red, for actions such as suspending a group. */
    destructive?: boolean;
    /** Keeps the form state apart for different records. */
    formKey?: string | number;
    transform?: FormProps['transform'];
    children: (state: { errors: Errors; processing: boolean }) => ReactNode;
};

function FormBody({
    form,
    onOpenChange,
    submitLabel,
    destructive,
    formKey,
    open,
    transform,
    children,
    sticky,
}: Shared & { sticky: boolean }) {
    return (
        <Form
            key={`${formKey ?? 'form'}-${open ? 'open' : 'closed'}`}
            {...(form as FormProps)}
            transform={transform}
            options={{ preserveScroll: true }}
            onSuccess={() => onOpenChange(false)}
            className="flex flex-col"
        >
            {({ processing, errors }) => {
                const all = errors as Errors;
                const general = all.form ?? all.payment ?? all.admin;

                return (
                    <>
                        <div
                            className={cn(
                                'flex flex-col gap-4',
                                sticky ? 'px-6 py-5' : 'py-2',
                            )}
                        >
                            {general && (
                                <p
                                    role="alert"
                                    className="rounded-md bg-coral-soft px-3 py-2 text-sm text-coral-ink"
                                >
                                    {general}
                                </p>
                            )}
                            {children({ errors: all, processing })}
                        </div>
                        <div
                            className={cn(
                                'flex justify-end gap-2',
                                sticky &&
                                    'sticky bottom-0 border-t border-line bg-surface px-6 py-3',
                            )}
                        >
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => onOpenChange(false)}
                            >
                                Cancel
                            </Button>
                            <Button
                                type="submit"
                                disabled={processing}
                                variant={
                                    destructive ? 'destructive' : 'default'
                                }
                            >
                                {processing && <Spinner />}
                                {submitLabel}
                            </Button>
                        </div>
                    </>
                );
            }}
        </Form>
    );
}

/** A form in a panel from the right, for records with several fields. */
export function FormSheet(props: Shared & { wide?: boolean }) {
    return (
        <Sheet open={props.open} onOpenChange={props.onOpenChange}>
            <SheetContent
                side="right"
                className={cn(
                    'w-full gap-0 overflow-y-auto bg-surface p-0',
                    props.wide ? 'sm:max-w-2xl' : 'sm:max-w-md',
                )}
            >
                <SheetHeader className="border-b border-line px-6 py-4">
                    <SheetTitle className="text-base font-semibold text-ink">
                        {props.title}
                    </SheetTitle>
                    {props.description && (
                        <SheetDescription className="text-sm text-ink-muted">
                            {props.description}
                        </SheetDescription>
                    )}
                </SheetHeader>
                <FormBody {...props} sticky />
            </SheetContent>
        </Sheet>
    );
}

/** A short form in a dialog, for one decision such as a reason or a date. */
export function FormDialog(props: Shared) {
    return (
        <Dialog open={props.open} onOpenChange={props.onOpenChange}>
            <DialogContent className="bg-surface sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{props.title}</DialogTitle>
                    {props.description && (
                        <DialogDescription>
                            {props.description}
                        </DialogDescription>
                    )}
                </DialogHeader>
                <FormBody {...props} sticky={false} />
            </DialogContent>
        </Dialog>
    );
}

/** One section heading inside a long form. */
export function FormSection({
    title,
    children,
}: {
    title: string;
    children: ReactNode;
}) {
    return (
        <fieldset className="flex flex-col gap-4 border-t border-line pt-4 first:border-t-0 first:pt-0">
            <legend className="float-left mb-1 w-full text-sm font-semibold text-ink">
                {title}
            </legend>
            {children}
        </fieldset>
    );
}
