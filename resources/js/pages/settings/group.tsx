import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { Building } from 'lucide-react';
import Heading from '@/components/heading';
import { ImageUpload } from '@/components/image-upload';
import { edit } from '@/routes/group';
import { update as updateEmails } from '@/routes/group/emails';
import { destroy, update } from '@/routes/group/logo';

/** Owners and admins: the group's logo, shown to everyone in the group. */
export default function GroupSettings({
    group,
}: {
    group: {
        name: string;
        logo: string | null;
        plan: string | null;
        dailySalesReport: boolean;
    };
}) {
    const [daily, setDaily] = useState(group.dailySalesReport);

    return (
        <>
            <Head title="Group settings" />

            <h1 className="sr-only">Group settings</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Group logo"
                    description={`Shown at the top right of every page for everyone in ${group.name}.`}
                />
                <ImageUpload
                    current={group.logo}
                    fallback={
                        <Building
                            className="size-8 text-ink-muted"
                            aria-hidden="true"
                        />
                    }
                    field="logo"
                    uploadUrl={update().url}
                    removeUrl={destroy().url}
                    shape="tile"
                    label="logo"
                    hint="A square or wide logo works best. JPG, PNG or WebP, up to 5 MB."
                />
            </div>

            <div className="mt-10 space-y-4">
                <Heading
                    variant="small"
                    title="Emails"
                    description="What Irifly sends your team, besides each person's morning list of follow-ups and tasks."
                />
                <label className="flex items-start gap-2.5">
                    <input
                        type="checkbox"
                        className="mt-0.5 size-4 accent-tide"
                        checked={daily}
                        onChange={(e) => {
                            const next = e.target.checked;
                            setDaily(next);
                            router.patch(
                                updateEmails().url,
                                { daily_sales_report: next },
                                {
                                    preserveScroll: true,
                                    onError: () => setDaily(!next),
                                },
                            );
                        }}
                    />
                    <span>
                        <span className="block text-sm font-medium text-ink">
                            Evening sales report
                        </span>
                        <span className="block text-[13px] text-ink-muted">
                            At 8 pm, owners, admins and managers get the day's
                            new leads, site visits, bookings and money received.
                            Nothing is sent on a day with nothing to report.
                        </span>
                    </span>
                </label>
            </div>
        </>
    );
}

GroupSettings.layout = {
    breadcrumbs: [
        {
            title: 'Group settings',
            href: edit(),
        },
    ],
};
