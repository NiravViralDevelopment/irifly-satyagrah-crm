import { Form } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import type { ImportResult } from '@/types/crm';

/** Upload a CSV of records. Valid rows are added; the rest are listed with the reason. */
export function CsvImportDialog({
    open,
    onOpenChange,
    noun,
    description,
    form,
    templateUrl,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** Plural, lower case: "leads". */
    noun: string;
    description: string;
    form: {
        action: string;
        method: 'post' | 'get' | 'put' | 'patch' | 'delete';
    };
    templateUrl: string;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="bg-surface sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Import {noun}</DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </DialogHeader>

                <a
                    href={templateUrl}
                    className="inline-flex w-fit items-center gap-2 text-sm font-medium text-tide-ink hover:underline"
                >
                    <Download className="size-4" aria-hidden="true" />
                    Download the template
                </a>

                <Form
                    {...form}
                    onSuccess={() => onOpenChange(false)}
                    className="flex flex-col gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="flex flex-col gap-1.5">
                                <label
                                    htmlFor="csv-import-file"
                                    className="text-xs font-medium text-ink-muted"
                                >
                                    CSV file, up to 2 MB and 5,000 rows
                                </label>
                                <input
                                    id="csv-import-file"
                                    name="file"
                                    type="file"
                                    accept=".csv,text/csv"
                                    required
                                    className="text-sm text-ink file:mr-3 file:h-control-sm file:rounded-md file:border file:border-line-strong file:bg-surface file:px-3 file:text-sm file:font-medium file:text-ink hover:file:bg-surface-sunken"
                                />
                                {errors.file && (
                                    <p className="text-xs text-coral-ink">
                                        {errors.file}
                                    </p>
                                )}
                            </div>
                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => onOpenChange(false)}
                                >
                                    Cancel
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Import {noun}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

/** What happened in the last import: counts and the first 50 skipped rows. */
export function ImportResultDialog({
    result,
    onClose,
    noun = 'leads',
}: {
    result: ImportResult | null;
    onClose: () => void;
    noun?: string;
}) {
    return (
        <Dialog
            open={result !== null && result.errors.length > 0}
            onOpenChange={(o) => !o && onClose()}
        >
            <DialogContent className="bg-surface sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        Imported {result?.imported ?? 0}, skipped{' '}
                        {result?.skipped ?? 0}
                    </DialogTitle>
                    <DialogDescription>
                        Fix these rows in your file and import it again; added{' '}
                        {noun} are not duplicated.
                    </DialogDescription>
                </DialogHeader>
                <ul className="max-h-72 space-y-1.5 overflow-y-auto rounded-md border border-line bg-surface-sunken p-3 text-[13px] text-ink">
                    {result?.errors.map((e) => (
                        <li key={e}>{e}</li>
                    ))}
                </ul>
                <DialogFooter>
                    <Button onClick={onClose}>Done</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
