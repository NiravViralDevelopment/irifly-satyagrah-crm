import { Head } from '@inertiajs/react';
import { Building } from 'lucide-react';
import Heading from '@/components/heading';
import { ImageUpload } from '@/components/image-upload';
import { edit } from '@/routes/group';
import { destroy, update } from '@/routes/group/logo';

/** Owners and admins: the group's logo, shown to everyone in the group. */
export default function GroupSettings({
    group,
}: {
    group: { name: string; logo: string | null; plan: string | null };
}) {
    return (
        <>
            <Head title="Group settings" />

            <h1 className="sr-only">Group settings</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Group logo"
                    description={`Shown at the top of the menu for everyone in ${group.name}.`}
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
