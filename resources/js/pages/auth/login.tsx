import { Form, Head, usePage } from '@inertiajs/react';
import { ArrowRight, CalendarDays, LockKeyhole, Mail } from 'lucide-react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
/* @chisel-registration */
import { register } from '@/routes';
/* @end-chisel-registration */
import { store } from '@/routes/login';
import { request } from '@/routes/password';

/** An icon inside the left edge of a field. */
function FieldIcon({
    icon: Icon,
    children,
}: {
    icon: typeof Mail;
    children: React.ReactNode;
}) {
    return (
        <div className="relative">
            <Icon
                aria-hidden="true"
                className="pointer-events-none absolute top-1/2 left-3.5 z-10 size-4 -translate-y-1/2 text-ink-muted"
            />
            {children}
        </div>
    );
}

type Props = {
    status?: string;
    canResetPassword: boolean;
};

export default function Login({ status, canResetPassword }: Props) {
    const { signupsOpen } = usePage().props;

    return (
        <>
            <Head title="Sign in" />

            {status && (
                <p
                    role="status"
                    className="-mt-2 rounded-lg bg-shoal-soft px-3.5 py-2.5 text-sm text-shoal-ink"
                >
                    {status}
                </p>
            )}

            <Form
                {...store.form()}
                resetOnSuccess={['password']}
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-6">
                            <div className="grid gap-2">
                                <Label htmlFor="email">Email address</Label>
                                <FieldIcon icon={Mail}>
                                    <Input
                                        id="email"
                                        type="email"
                                        name="email"
                                        required
                                        autoFocus
                                        tabIndex={1}
                                        autoComplete="email"
                                        placeholder="you@company.com"
                                        className="h-11 bg-surface pl-10"
                                    />
                                </FieldIcon>
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <div className="flex items-center">
                                    <Label htmlFor="password">Password</Label>
                                    {canResetPassword && (
                                        <TextLink
                                            href={request()}
                                            className="ml-auto text-sm"
                                            tabIndex={5}
                                        >
                                            Forgot your password?
                                        </TextLink>
                                    )}
                                </div>
                                <FieldIcon icon={LockKeyhole}>
                                    <PasswordInput
                                        id="password"
                                        name="password"
                                        required
                                        tabIndex={2}
                                        autoComplete="current-password"
                                        placeholder="Your password"
                                        className="h-11 bg-surface pl-10"
                                    />
                                </FieldIcon>
                                <InputError message={errors.password} />
                            </div>

                            <div className="flex items-center space-x-3">
                                <Checkbox
                                    id="remember"
                                    name="remember"
                                    tabIndex={3}
                                    className="data-[state=checked]:border-shoal data-[state=checked]:bg-shoal"
                                />
                                <Label
                                    htmlFor="remember"
                                    className="font-normal"
                                >
                                    Keep me signed in on this device
                                </Label>
                            </div>

                            <Button
                                type="submit"
                                size="lg"
                                className="group ir-cta mt-2 h-11 w-full"
                                tabIndex={4}
                                disabled={processing}
                                data-test="login-button"
                            >
                                {processing ? <Spinner /> : null}
                                Sign in
                                {!processing && (
                                    <ArrowRight className="transition-transform group-hover:translate-x-0.5" />
                                )}
                            </Button>
                        </div>

                        {/* @chisel-registration */}
                        {signupsOpen ? (
                            <div className="text-center text-sm text-muted-foreground">
                                Don't have an account?{' '}
                                <TextLink href={register()} tabIndex={5}>
                                    Sign up
                                </TextLink>
                            </div>
                        ) : (
                            <p className="flex items-center justify-center gap-1.5 text-sm text-muted-foreground">
                                <CalendarDays
                                    className="size-4"
                                    aria-hidden="true"
                                />
                                New to Irifly?
                                <TextLink href="/#demo" tabIndex={5}>
                                    Book a demo
                                </TextLink>
                            </p>
                        )}
                        {/* @end-chisel-registration */}
                    </>
                )}
            </Form>
        </>
    );
}

Login.layout = {
    title: 'Welcome back',
    description:
        'Sign in to manage your leads, units and sales, right where your team left off.',
};
