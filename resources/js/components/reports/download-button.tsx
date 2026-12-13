import { Download } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { download } from '@/routes/reports';

/**
 * A CSV download of one report, for the period on screen and the project in
 * the switcher. A plain link, so the browser handles the file.
 */
export function DownloadButton({
    file,
    range,
    label = 'Download CSV',
}: {
    file:
        | 'leads'
        | 'campaigns'
        | 'lead-quality'
        | 'sales'
        | 'receipts'
        | 'dues'
        | 'inventory'
        | 'team'
        | 'construction';
    range: string;
    label?: string;
}) {
    return (
        <Button variant="outline" size="sm" asChild>
            <a href={download(file, { query: { range } }).url} download>
                <Download />
                {label}
            </a>
        </Button>
    );
}
