import type { ImgHTMLAttributes } from 'react';

import { cn } from '@/lib/utils';

/**
 * The Irifly mark (bird rising from a shoal). A full-colour raster image, so it
 * cannot be recoloured with CSS. On dark grounds the navy parts lose contrast:
 * place it on a light tile (see the Irifly design system, Logo).
 */
export default function AppLogoIcon({
    className,
    alt = '',
    ...props
}: ImgHTMLAttributes<HTMLImageElement>) {
    return (
        <img
            src="/images/irifly-mark.png"
            alt={alt}
            width={147}
            height={128}
            decoding="async"
            className={cn('object-contain', className)}
            {...props}
        />
    );
}
