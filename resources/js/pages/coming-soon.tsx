import { Head, Link } from '@inertiajs/react';
import { Hammer } from 'lucide-react';
import { appNavigation } from '@/components/app-navigation';
import { Button } from '@/components/ui/button';
import { EmptyState, Panel } from '@/design-system';
import { index as leadsIndex } from '@/routes/leads';

type Props = { module: string; label: string; description: string };

/** A module in the group's plan whose screens are still being built. */
export default function ComingSoon({ module, label, description }: Props) {
    const item = appNavigation
        .flatMap((g) => g.items)
        .find((i) => i.href === `/${module}`);
    const title = item?.title ?? label;

    return (
        <>
            <Head title={title} />
            <div className="mx-auto w-full max-w-content p-6">
                <Panel>
                    <EmptyState
                        icon={item?.icon ?? Hammer}
                        title={`${label} is on the way`}
                        description={`${description} It is included in your plan and opens here as soon as it is ready.`}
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
