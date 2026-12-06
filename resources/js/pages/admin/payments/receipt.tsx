import { Receipt } from '@/components/platform/receipt';
import { index as paymentsIndex } from '@/routes/admin/payments';
import type { ReceiptProps } from '@/types/platform';

export default function AdminPaymentReceipt(props: ReceiptProps) {
    return (
        <Receipt
            {...props}
            backHref={paymentsIndex().url}
            backLabel="Back to payments"
        />
    );
}
