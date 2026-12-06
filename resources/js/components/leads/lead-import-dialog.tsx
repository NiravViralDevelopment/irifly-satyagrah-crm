import { CsvImportDialog } from '@/components/csv-import-dialog';
import { template, upload } from '@/routes/leads/csv';

export { ImportResultDialog } from '@/components/csv-import-dialog';

/** Upload a CSV of leads. */
export function LeadImportDialog({
    open,
    onOpenChange,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    return (
        <CsvImportDialog
            open={open}
            onOpenChange={onOpenChange}
            noun="leads"
            description="Upload a CSV file with one lead per row. Name and mobile are required. Rows with a mobile number you already have are skipped."
            form={upload.form()}
            templateUrl={template.url()}
        />
    );
}
