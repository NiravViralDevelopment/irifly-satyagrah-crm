import { Link, usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { WelcomePanel } from '@/components/auth/welcome-panel';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

/**
 * Sign-in, sign-up and password pages: the form on the left, Irifly's
 * welcome panel on the right. Phones get the form alone, under the logo.
 */
export default function AuthIriflyLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { name, loginImage } = usePage().props;

    return (
        <div className="grid min-h-dvh bg-canvas lg:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)]">
            <main className="flex flex-col px-6 py-8 sm:px-10">
                <Link
                    href={home()}
                    className="flex items-center gap-2.5 self-start"
                    aria-label={`${name}, home`}
                >
                    <span className="flex size-9 items-center justify-center rounded-lg border border-line bg-white">
                        <AppLogoIcon className="size-7" />
                    </span>
                    <span className="text-lg font-semibold tracking-[-0.02em] text-ink">
                        {name}
                    </span>
                </Link>

                <div className="mx-auto flex w-full max-w-sm flex-1 flex-col justify-center gap-8 py-12">
                    <div className="flex flex-col gap-2">
                        <h1 className="text-2xl font-semibold tracking-[-0.015em] text-ink">
                            {title}
                        </h1>
                        {description && (
                            <p className="text-sm text-ink-muted">
                                {description}
                            </p>
                        )}
                    </div>
                    {children}
                </div>

                <p className="text-xs text-ink-muted">
                    © {new Date().getFullYear()} Irifly Technologies
                </p>
            </main>

            <aside className="sticky top-0 hidden h-dvh p-3 lg:block">
                <div className="h-full overflow-hidden rounded-2xl">
                    <WelcomePanel name={name} image={loginImage} />
                </div>
            </aside>
        </div>
    );
}
