import { Head, Link } from '@inertiajs/react';
import { Hammer } from 'lucide-react';
import { appNavigation } from '@/components/app-navigation';
import { Button } from '@/components/ui/button';
import { EmptyState, Panel } from '@/design-system';
import { index as leadsIndex } from '@/routes/leads';

/** Placeholder for modules of the product plan whose screens are not built yet. */
export default function ComingSoon({ module }: { module: string }) {
    const item = appNavigation
        .flatMap((g) => g.items)
        .find((i) => i.href === `/${module}`);
    const title = item?.title ?? module;

    return (
        <>
            <Head title={title} />
            <div className="mx-auto w-full max-w-content p-6">
                <Panel>
                    <EmptyState
                        icon={item?.icon ?? Hammer}
                        title={`${title} is on the way`}
                        description="This module is part of the Irifly plan and is built after Lead management."
                        action={
                            <Button variant="outline" asChild>
                                <Link href={leadsIndex()}>Go to leads</Link>
                            </Button>
                        }
                    />
                </Panel>
            </div>
        </>
    );
}
