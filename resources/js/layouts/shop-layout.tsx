import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import AppLogo from '@/components/app-logo';
import FlashMessages from '@/components/flash-messages';
import { Badge } from '@/components/ui/badge';
import { buttonVariants } from '@/components/ui/button';
import UserMenu from '@/components/user-menu';
import { home, login, register } from '@/routes';
import { show as cartShow } from '@/routes/cart';
import { index as productsIndex } from '@/routes/products';

export default function ShopLayout({ children }: { children: ReactNode }) {
    const { name, auth, cart } = usePage().props;

    return (
        <div className="flex min-h-screen flex-col">
            <header className="sticky top-0 z-40 border-b bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/60">
                <div className="mx-auto flex h-16 w-full max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                    <div className="flex items-center gap-2 sm:gap-6">
                        <Link href={home()} aria-label={`${name} home`}>
                            <AppLogo name={name} compact />
                        </Link>
                        <nav aria-label="Store">
                            <Link
                                href={productsIndex()}
                                className={buttonVariants({
                                    variant: 'ghost',
                                    size: 'sm',
                                })}
                            >
                                Products
                            </Link>
                        </nav>
                    </div>

                    <nav
                        aria-label="Account"
                        className="flex items-center gap-2"
                    >
                        <Link
                            href={cartShow()}
                            aria-label={`Cart, ${cart.count} items`}
                            className={buttonVariants({
                                variant: 'ghost',
                                size: 'sm',
                            })}
                        >
                            Cart
                            {cart.count > 0 && (
                                <Badge className="tabular-nums">
                                    {cart.count}
                                </Badge>
                            )}
                        </Link>
                        {auth.user ? (
                            <UserMenu
                                user={auth.user}
                                canAccessAdmin={auth.can.accessAdmin}
                            />
                        ) : (
                            <>
                                <Link
                                    href={login()}
                                    className={buttonVariants({
                                        variant: 'ghost',
                                        size: 'sm',
                                    })}
                                >
                                    Log in
                                </Link>
                                <Link
                                    href={register()}
                                    className={buttonVariants({ size: 'sm' })}
                                >
                                    Sign up
                                </Link>
                            </>
                        )}
                    </nav>
                </div>
            </header>

            <main className="mx-auto w-full max-w-7xl flex-1 px-4 py-8 sm:px-6 lg:px-8">
                <div className="mb-6 empty:hidden">
                    <FlashMessages />
                </div>
                {children}
            </main>

            <footer className="border-t">
                <div className="mx-auto max-w-7xl px-4 py-6 text-sm text-muted-foreground sm:px-6 lg:px-8">
                    &copy; {new Date().getFullYear()} {name}
                </div>
            </footer>
        </div>
    );
}
