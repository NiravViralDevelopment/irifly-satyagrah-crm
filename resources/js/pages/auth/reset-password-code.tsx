import { Form, Head } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { request } from '@/routes/password';
import { reset } from '@/routes/password/code';

/** Step two: the code from the email, and the new password. */
export default function ResetPasswordCode({ email }: { email: string }) {
    return (
        <>
            <Head title="Set a new password" />

            <div className="space-y-6">
                <p className="text-sm text-muted-foreground">
                    We sent a six-digit code to{' '}
                    <span className="font-medium text-foreground">
                        {email || 'your email'}
                    </span>
                    . It works for 15 minutes.
                </p>

                <Form {...reset.form()} resetOnSuccess={['password']}>
                    {({ processing, errors }) => (
                        <div className="grid gap-5">
                            <input type="hidden" name="email" value={email} />

                            <div className="grid gap-2">
                                <Label htmlFor="code">
                                    Code from the email
                                </Label>
                                <Input
                                    id="code"
                                    name="code"
                                    inputMode="numeric"
                                    autoComplete="one-time-code"
                                    maxLength={6}
                                    autoFocus
                                    placeholder="123456"
                                    className="text-center text-lg tracking-[0.5em] tabular-nums"
                                />
                                <InputError message={errors.code} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password">New password</Label>
                                <Input
                                    id="password"
                                    type="password"
                                    name="password"
                                    autoComplete="new-password"
                                />
                                <InputError message={errors.password} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password_confirmation">
                                    Type it again
                                </Label>
                                <Input
                                    id="password_confirmation"
                                    type="password"
                                    name="password_confirmation"
                                    autoComplete="new-password"
                                />
                                <InputError
                                    message={errors.password_confirmation}
                                />
                            </div>

                            <Button
                                className="ir-cta w-full"
                                disabled={processing}
                            >
                                {processing && (
                                    <LoaderCircle className="h-4 w-4 animate-spin" />
                                )}
                                Set the password
                            </Button>
                        </div>
                    )}
                </Form>

                <div className="space-x-1 text-center text-sm text-muted-foreground">
                    <span>No code yet?</span>
                    <TextLink href={request()}>Send another</TextLink>
                </div>
            </div>
        </>
    );
}

ResetPasswordCode.layout = {
    title: 'Set a new password',
    back: { href: request().url, label: 'Use a different email' },
};
