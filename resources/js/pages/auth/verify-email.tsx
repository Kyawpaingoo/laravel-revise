import { Form, Head, Link } from '@inertiajs/react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button, buttonVariants } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import AuthLayout from '@/layouts/auth-layout';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

export default function VerifyEmail({ status }: { status?: string | null }) {
    return (
        <AuthLayout
            title="Verify your email"
            description="Click the link we just emailed you to verify your address."
        >
            <Head title="Verify email" />

            <div className="flex flex-col gap-4">
                {status === 'verification-link-sent' && (
                    <Alert variant="success">
                        <AlertDescription>
                            A new verification link has been sent to your email
                            address.
                        </AlertDescription>
                    </Alert>
                )}

                <Form {...send.form()}>
                    {({ processing }) => (
                        <Button
                            type="submit"
                            className="w-full"
                            disabled={processing}
                        >
                            {processing && <Spinner />}
                            Resend verification email
                        </Button>
                    )}
                </Form>

                <Link
                    href={logout()}
                    as="button"
                    className={buttonVariants({
                        variant: 'ghost',
                        className: 'w-full',
                    })}
                >
                    Log out
                </Link>
            </div>
        </AuthLayout>
    );
}
