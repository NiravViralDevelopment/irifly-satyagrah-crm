import QRCode from 'qrcode';
import { useEffect, useState } from 'react';
import { Skeleton } from '@/components/ui/skeleton';

/**
 * A UPI QR code drawn in the browser from the payment link, so the amount and
 * reference are fixed and the payer cannot mistype them.
 */
export function UpiQr({ link, size = 240 }: { link: string; size?: number }) {
    const [svg, setSvg] = useState<string | null>(null);
    const [failed, setFailed] = useState(false);

    useEffect(() => {
        let cancelled = false;

        QRCode.toString(link, {
            type: 'svg',
            errorCorrectionLevel: 'M',
            margin: 1,
            color: { dark: '#0d2240', light: '#ffffff' },
        })
            .then((markup) => {
                if (!cancelled) {
                    setSvg(markup);
                }
            })
            .catch(() => {
                if (!cancelled) {
                    setFailed(true);
                }
            });

        return () => {
            cancelled = true;
        };
    }, [link]);

    if (failed) {
        return (
            <p className="text-sm text-coral-ink">
                The QR code could not be drawn. Pay to the UPI ID below instead.
            </p>
        );
    }

    if (svg === null) {
        return (
            <Skeleton
                className="rounded-md"
                style={{ width: size, height: size }}
            />
        );
    }

    return (
        <div
            role="img"
            aria-label="UPI QR code for this payment"
            className="rounded-md bg-white p-2 [&>svg]:h-full [&>svg]:w-full"
            style={{ width: size, height: size }}
            dangerouslySetInnerHTML={{ __html: svg }}
        />
    );
}
