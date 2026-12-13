import { router } from '@inertiajs/react';
import {
    Download,
    FileSignature,
    Link2,
    MessageCircle,
    RefreshCw,
    X,
} from 'lucide-react';
import { useState } from 'react';
import { CopyButton } from '@/components/campaigns/copy-button';
import { Button } from '@/components/ui/button';
import { Panel, StatusBadge } from '@/design-system';
import { formatDate, formatTime } from '@/lib/format';
import { destroy, store } from '@/routes/bookings/signature';

export type BookingSignatureInfo = {
    id: number;
    status: 'waiting' | 'signed' | 'expired' | 'cancelled';
    signerName: string;
    link: string | null;
    sentAt: string;
    sentBy: string | null;
    expiresAt: string;
    viewedAt: string | null;
    signedAt: string | null;
    signedName: string | null;
    signedIp: string | null;
    pdfUrl: string | null;
};

function at(iso: string): string {
    return `${formatDate(iso)}, ${formatTime(iso)}`;
}

/** wa.me link with the signing link typed in, for groups without WhatsApp in the CRM. */
function waLink(mobile: string, name: string, link: string): string {
    const digits = mobile.replace(/\D/g, '');
    const text = `Namaste ${name.split(' ')[0]}, please read your booking form and sign it on your phone: ${link}`;

    return `https://wa.me/${digits.length === 10 ? `91${digits}` : digits}?text=${encodeURIComponent(text)}`;
}

/** Signing the booking form on screen: send the link, follow it, download the signed copy. */
export function SignaturePanel({
    bookingId,
    signature,
    canSend,
    whatsappReady,
    buyerMobile,
}: {
    bookingId: number;
    signature: BookingSignatureInfo | null;
    canSend: boolean;
    whatsappReady: boolean;
    buyerMobile: string | null;
}) {
    const [busy, setBusy] = useState(false);
    const send = (whatsapp: boolean) =>
        router.post(
            store(bookingId).url,
            { whatsapp: whatsapp ? 1 : 0 },
            {
                preserveScroll: true,
                onStart: () => setBusy(true),
                onFinish: () => setBusy(false),
            },
        );

    const sendButtons = (again: boolean) =>
        canSend && (
            <div className="flex flex-wrap gap-2">
                {whatsappReady && (
                    <Button
                        size="sm"
                        disabled={busy}
                        onClick={() => send(true)}
                    >
                        <MessageCircle />
                        {again
                            ? 'Send a new link on WhatsApp'
                            : 'Send on WhatsApp'}
                    </Button>
                )}
                <Button
                    size="sm"
                    variant={whatsappReady ? 'outline' : 'default'}
                    disabled={busy}
                    onClick={() => send(false)}
                >
                    {again ? <RefreshCw /> : <Link2 />}
                    {again ? 'Make a new link' : 'Make a signing link'}
                </Button>
            </div>
        );

    const status = signature
        ? {
              waiting: { tone: 'amber' as const, text: 'Waiting' },
              signed: { tone: 'shoal' as const, text: 'Signed' },
              expired: { tone: 'neutral' as const, text: 'Link expired' },
              cancelled: { tone: 'neutral' as const, text: 'Link cancelled' },
          }[signature.status]
        : null;

    return (
        <Panel
            title="Signature"
            actions={
                status && (
                    <StatusBadge tone={status.tone}>{status.text}</StatusBadge>
                )
            }
        >
            <div className="flex flex-col gap-3 px-4 py-3 text-sm">
                {!signature && (
                    <>
                        <p className="text-ink-muted">
                            Send the buyer a private link to read the booking
                            form and sign it on their phone. You get a signed
                            PDF with a record of when and where it was signed.
                        </p>
                        {sendButtons(false)}
                    </>
                )}

                {signature?.status === 'waiting' && signature.link && (
                    <>
                        <p className="text-ink">
                            Waiting for {signature.signerName} to sign.
                            <span className="block text-[13px] text-ink-muted">
                                Sent {at(signature.sentAt)}
                                {signature.sentBy
                                    ? ` by ${signature.sentBy}`
                                    : ''}
                                .{' '}
                                {signature.viewedAt
                                    ? `Opened ${at(signature.viewedAt)}.`
                                    : 'Not opened yet.'}{' '}
                                Works until {formatDate(signature.expiresAt)}.
                            </span>
                        </p>
                        <div className="flex items-center gap-2 rounded-md bg-surface-sunken px-2.5 py-1.5">
                            <code className="min-w-0 flex-1 truncate text-[13px]">
                                {signature.link}
                            </code>
                            <CopyButton text={signature.link} label="Copy" />
                        </div>
                        <div className="flex flex-wrap gap-2">
                            {!whatsappReady && buyerMobile && (
                                <Button size="sm" variant="outline" asChild>
                                    <a
                                        href={waLink(
                                            buyerMobile,
                                            signature.signerName,
                                            signature.link,
                                        )}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        <MessageCircle />
                                        Open in WhatsApp
                                    </a>
                                </Button>
                            )}
                            {canSend && (
                                <Button
                                    size="sm"
                                    variant="ghost"
                                    disabled={busy}
                                    onClick={() =>
                                        router.delete(destroy(bookingId).url, {
                                            preserveScroll: true,
                                            onStart: () => setBusy(true),
                                            onFinish: () => setBusy(false),
                                        })
                                    }
                                >
                                    <X />
                                    Cancel the link
                                </Button>
                            )}
                        </div>
                    </>
                )}

                {signature?.status === 'signed' && signature.signedAt && (
                    <>
                        <p className="flex items-start gap-2 text-ink">
                            <FileSignature className="mt-0.5 size-4 shrink-0 text-shoal-ink" />
                            <span>
                                Signed by {signature.signedName} on{' '}
                                {at(signature.signedAt)}.
                                <span className="block text-[13px] text-ink-muted">
                                    From IP address {signature.signedIp}. The
                                    signed PDF has the full record.
                                </span>
                            </span>
                        </p>
                        <div className="flex flex-wrap gap-2">
                            {signature.pdfUrl && (
                                <Button size="sm" variant="outline" asChild>
                                    <a href={signature.pdfUrl}>
                                        <Download />
                                        Signed PDF
                                    </a>
                                </Button>
                            )}
                        </div>
                        {canSend && (
                            <details className="text-[13px] text-ink-muted">
                                <summary className="cursor-pointer">
                                    The sale changed? Ask them to sign again
                                </summary>
                                <div className="mt-2">{sendButtons(true)}</div>
                            </details>
                        )}
                    </>
                )}

                {(signature?.status === 'expired' ||
                    signature?.status === 'cancelled') && (
                    <>
                        <p className="text-ink-muted">
                            The last link, sent {formatDate(signature.sentAt)},{' '}
                            {signature.status === 'expired'
                                ? 'expired before it was signed'
                                : 'was cancelled'}
                            .
                        </p>
                        {sendButtons(true)}
                    </>
                )}
            </div>
        </Panel>
    );
}
