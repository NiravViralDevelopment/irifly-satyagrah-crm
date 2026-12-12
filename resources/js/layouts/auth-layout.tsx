import AuthLayoutTemplate from '@/layouts/auth/auth-irifly-layout';

export default function AuthLayout({
    title = '',
    description = '',
    back,
    children,
}: {
    title?: string;
    description?: string;
    back?: { href: string; label: string };
    children: React.ReactNode;
}) {
    return (
        <AuthLayoutTemplate title={title} description={description} back={back}>
            {children}
        </AuthLayoutTemplate>
    );
}
