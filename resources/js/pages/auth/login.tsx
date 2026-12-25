import { Form, Head } from '@inertiajs/react';
import GoogleSignInButton from '@/components/google-sign-in-button';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator';
import { Spinner } from '@/components/ui/spinner';
import AuthLayout from '@/layouts/auth-layout';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

export default function Login({
    status,
    canResetPassword,
}: {
    status?: string | null;
    canResetPassword: boolean;
}) {
    return (
        <AuthLayout
            title="Log in to your account"
            description="Use Google or your email and password"
        >
            <Head title="Log in" />

            <div className="flex flex-col gap-6">
                {status && (
                    <Alert variant="success">
                        <AlertDescription>{status}</AlertDescription>
                    </Alert>
                )}

                <GoogleSignInButton />

                <div className="flex items-center gap-3 text-xs text-muted-foreground uppercase">
                    <Separator className="flex-1" />
                    or
                    <Separator className="flex-1" />
                </div>

                <Form
                    {...store.form()}
                    resetOnSuccess={['password']}
                    className="flex flex-col gap-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="email">Email</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    required
                                    autoFocus
                                    autoComplete="email"
                                    placeholder="you@example.com"
                                    aria-invalid={Boolean(errors.email)}
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <div className="flex items-center justify-between">
                                    <Label htmlFor="password">Password</Label>
                                    {canResetPassword && (
                                        <TextLink
                                            href={request()}
                                            className="text-sm"
                                        >
                                            Forgot password?
                                        </TextLink>
                                    )}
                                </div>
                                <Input
                                    id="password"
                                    type="password"
                                    name="password"
                                    required
                                    autoComplete="current-password"
                                    aria-invalid={Boolean(errors.password)}
                                />
                                <InputError message={errors.password} />
                            </div>

                            <Label htmlFor="remember" className="font-normal">
                                <Checkbox id="remember" name="remember" />
                                Remember me
                            </Label>

                            <Button
                                type="submit"
                                className="w-full"
                                disabled={processing}
                            >
                                {processing && <Spinner />}
                                Log in
                            </Button>
                        </>
                    )}
                </Form>

                <p className="text-center text-sm text-muted-foreground">
                    Don&apos;t have an account?{' '}
                    <TextLink href={register()}>Sign up</TextLink>
                </p>
            </div>
        </AuthLayout>
    );
}
