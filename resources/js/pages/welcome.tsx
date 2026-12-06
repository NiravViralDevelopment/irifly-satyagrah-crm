import { Head, Link, usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { dashboard, login } from '@/routes';
/* @chisel-registration */
import { register } from '@/routes';
/* @end-chisel-registration */

export default function Welcome() {
    const { auth, name, signupsOpen } = usePage().props;

    return (
        <>
            <Head title="Welcome" />
            <div className="flex min-h-svh flex-col bg-canvas text-ink">
                <header className="flex h-topbar items-center justify-between px-6 lg:px-8">
                    <div className="flex items-center gap-2">
                        <span className="flex size-8 items-center justify-center rounded-md bg-white">
                            <AppLogoIcon className="size-7" />
                        </span>
                        <span className="text-base font-semibold">{name}</span>
                    </div>
                    <nav className="flex items-center gap-2">
                        {auth.user ? (
                            <Button asChild>
                                <Link href={dashboard()}>Open dashboard</Link>
                            </Button>
                        ) : (
                            <>
                                <Button variant="ghost" asChild>
                                    <Link href={login()}>Log in</Link>
                                </Button>
                                {/* @chisel-registration */}
                                {signupsOpen && (
                                    <Button asChild>
                                        <Link href={register()}>
                                            Create an account
                                        </Link>
                                    </Button>
                                )}
                                {/* @end-chisel-registration */}
                            </>
                        )}
                    </nav>
                </header>

                <main className="flex flex-1 items-center px-6 pb-24 lg:px-8">
                    <div className="mx-auto w-full max-w-content">
                        <div className="max-w-xl">
                            <h1 className="text-5xl leading-[1.05] font-semibold tracking-tight sm:text-6xl">
                                From first enquiry to final payment.
                            </h1>
                            <p className="mt-5 text-lg text-ink-muted">
                                Leads, customers, properties, follow-ups and
                                site visits for every project in one place,
                                built for Indian real estate teams.
                            </p>
                        </div>
                    </div>
                </main>
            </div>
        </>
    );
}
