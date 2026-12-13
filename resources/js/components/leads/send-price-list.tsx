import { router } from '@inertiajs/react';
import { Send } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { priceListMessage, whatsappLink } from '@/lib/whatsapp';
import { shared } from '@/routes/leads';
import type { PriceListRef } from '@/types/crm';

/**
 * Sends one of the group's price lists to the lead on WhatsApp, from the
 * salesperson's own phone, and notes it on the lead's timeline.
 */
export function SendPriceList({
    lead,
    lists,
}: {
    lead: { id: number; name: string; mobile: string };
    lists: PriceListRef[];
}) {
    if (lists.length === 0) {
        return null;
    }

    const send = (list: PriceListRef) => {
        window.open(
            whatsappLink(
                lead.mobile,
                priceListMessage(lead.name, list.title, list.url),
            ),
            '_blank',
            'noopener,noreferrer',
        );
        router.post(
            shared(lead.id).url,
            { price_list_id: list.id },
            { preserveScroll: true, preserveState: true },
        );
    };

    if (lists.length === 1) {
        return (
            <Button variant="outline" onClick={() => send(lists[0])}>
                <Send />
                Send price list
            </Button>
        );
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button variant="outline">
                    <Send />
                    Send price list
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="min-w-56">
                <DropdownMenuLabel className="text-xs font-normal text-ink-muted">
                    Opens WhatsApp with the link typed in
                </DropdownMenuLabel>
                {lists.map((l) => (
                    <DropdownMenuItem key={l.id} onSelect={() => send(l)}>
                        {l.title}
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
