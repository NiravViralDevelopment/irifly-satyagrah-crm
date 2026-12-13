import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { Button } from '@/components/ui/button';

/** "Back to sign in" and the like, above a sign-in form. */
export function BackLink({
    href,
    children,
}: {
    href: NonNullable<InertiaLinkProps['href']>;
    children: string;
}) {
    return (
        <Button
            variant="ghost"
            size="sm"
            className="-ml-2 self-start text-ink-muted hover:text-ink"
            asChild
        >
            <Link href={href}>
                <ArrowLeft />
                {children}
            </Link>
        </Button>
    );
}
