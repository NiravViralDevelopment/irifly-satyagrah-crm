import { Receipt } from '@/components/platform/receipt';
import { index as subscriptionIndex } from '@/routes/subscription';
import type { ReceiptProps } from '@/types/platform';

export default function SubscriptionReceipt(props: ReceiptProps) {
    return (
        <Receipt
            {...props}
            backHref={subscriptionIndex().url}
            backLabel="Back to subscription"
        />
    );
}
