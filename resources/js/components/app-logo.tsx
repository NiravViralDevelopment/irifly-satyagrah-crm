import AppLogoIcon from '@/components/app-logo-icon';
import AppWordmark from '@/components/app-wordmark';

/**
 * The logo at the top of the menu: the full logo when the menu is open, the
 * bird alone when it is folded to icons. On the dark theme the lettering
 * turns white.
 */
export default function AppLogo() {
    return (
        <>
            <span className="flex items-center group-data-[collapsible=icon]:hidden">
                <AppWordmark className="h-10" />
            </span>
            <span className="hidden aspect-square size-8 items-center justify-center group-data-[collapsible=icon]:flex">
                <AppLogoIcon className="size-7" alt="Irifly" />
            </span>
        </>
    );
}
