import type { ImgHTMLAttributes } from 'react';

import { cn } from '@/lib/utils';

const BASE = 'w-auto max-w-none object-contain';

/**
 * The full Irifly logo, transparent: the bird and shoal with "irifly
 * TECHNOLOGIES". The navy lettering turns white on dark grounds: pass onDark
 * for a surface that is always dark; otherwise the logo follows the theme.
 * Set its height; the width follows.
 */
export default function AppWordmark({
    className,
    alt = 'Irifly Technologies',
    onDark = false,
    ...props
}: ImgHTMLAttributes<HTMLImageElement> & { onDark?: boolean }) {
    const shared = {
        width: 578,
        height: 214,
        decoding: 'async' as const,
        ...props,
    };

    if (onDark) {
        return (
            <img
                src="/images/irifly-logo-light.png"
                alt={alt}
                className={cn(BASE, 'h-8', className)}
                {...shared}
            />
        );
    }

    return (
        <>
            <img
                src="/images/irifly-logo.png"
                alt={alt}
                className={cn(BASE, 'h-8 dark:hidden', className)}
                {...shared}
            />
            <img
                src="/images/irifly-logo-light.png"
                alt=""
                aria-hidden="true"
                className={cn(BASE, 'hidden h-8 dark:block', className)}
                {...shared}
            />
        </>
    );
}
