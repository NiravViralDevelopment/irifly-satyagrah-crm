import type { ImgHTMLAttributes } from 'react';

import { cn } from '@/lib/utils';

/**
 * The full Irifly logo: the bird and shoal with "irifly TECHNOLOGIES". Navy
 * lettering, so on dark grounds place it on a white tile. Set its height;
 * the width follows.
 */
export default function AppWordmark({
    className,
    alt = 'Irifly Technologies',
    ...props
}: ImgHTMLAttributes<HTMLImageElement>) {
    return (
        <img
            src="/images/irifly-logo.png"
            alt={alt}
            width={578}
            height={214}
            decoding="async"
            className={cn('h-8 w-auto max-w-none object-contain', className)}
            {...props}
        />
    );
}
