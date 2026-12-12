import AppLogoIcon from '@/components/app-logo-icon';
import AppWordmark from '@/components/app-wordmark';

/**
 * The logo at the top of the menu: the full logo when the menu is open, the
 * bird alone when it is folded to icons. On the dark theme it sits on a
 * white tile so the navy lettering stays readable.
 */
export default function AppLogo() {
    return (
        <>
            <span className="flex items-center rounded-md group-data-[collapsible=icon]:hidden dark:bg-white dark:px-2 dark:py-1">
                <AppWordmark className="h-10" />
            </span>
            <span className="hidden aspect-square size-8 items-center justify-center rounded-md bg-white group-data-[collapsible=icon]:flex">
                <AppLogoIcon className="size-7" alt="Irifly" />
            </span>
        </>
    );
}
