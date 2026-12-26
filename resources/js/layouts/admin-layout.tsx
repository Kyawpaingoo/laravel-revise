import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import AppLogo from '@/components/app-logo';
import FlashMessages from '@/components/flash-messages';
import { Alert, AlertDescription } from '@/components/ui/alert';
import UserMenu from '@/components/user-menu';
import { cn } from '@/lib/utils';
import { home } from '@/routes';
import { dashboard } from '@/routes/admin';
import { index as categoriesIndex } from '@/routes/admin/categories';
import { index as productsIndex } from '@/routes/admin/products';

type NavigationItem = {
    title: string;
    href: string;
};

const navigation: NavigationItem[] = [
    { title: 'Dashboard', href: dashboard.url() },
    { title: 'Products', href: productsIndex.url() },
    { title: 'Categories', href: categoriesIndex.url() },
];

function isActivePath(currentPath: string, href: string): boolean {
    return (
        currentPath === href ||
        (href !== dashboard.url() && currentPath.startsWith(`${href}/`))
    );
}

function NavigationLinks({ currentPath }: { currentPath: string }) {
    return navigation.map((item) => {
        const isActive = isActivePath(currentPath, item.href);

        return (
            <Link
                key={item.href}
                href={item.href}
                aria-current={isActive ? 'page' : undefined}
                className={cn(
                    'rounded-md px-3 py-2 text-sm font-medium transition-colors hover:bg-sidebar-accent hover:text-sidebar-accent-foreground',
                    isActive &&
                        'bg-sidebar-accent text-sidebar-accent-foreground',
                )}
            >
                {item.title}
            </Link>
        );
    });
}

export default function AdminLayout({ children }: { children: ReactNode }) {
    const { name, auth, flash } = usePage().props;
    const { url } = usePage();
    const currentPath = url.split('?')[0];

    return (
        <div className="flex min-h-screen">
            <aside className="hidden w-64 shrink-0 flex-col border-r border-sidebar-border bg-sidebar text-sidebar-foreground md:flex">
                <div className="flex h-16 items-center border-b border-sidebar-border px-4">
                    <Link href={dashboard()}>
                        <AppLogo name={`${name} Admin`} />
                    </Link>
                </div>
                <nav
                    aria-label="Admin"
                    className="flex flex-1 flex-col gap-1 p-3"
                >
                    <NavigationLinks currentPath={currentPath} />
                </nav>
                <div className="border-t border-sidebar-border p-3">
                    <Link
                        href={home()}
                        className="block rounded-md px-3 py-2 text-sm text-muted-foreground hover:bg-sidebar-accent hover:text-sidebar-accent-foreground"
                    >
                        &larr; Back to store
                    </Link>
                </div>
            </aside>

            <div className="flex min-w-0 flex-1 flex-col">
                <header className="flex h-16 items-center justify-between gap-4 border-b px-4 sm:px-6">
                    <Link href={dashboard()} className="md:hidden">
                        <AppLogo name="Admin" />
                    </Link>
                    <div className="ml-auto">
                        {auth.user && (
                            <UserMenu
                                user={auth.user}
                                canAccessAdmin={auth.can.accessAdmin}
                            />
                        )}
                    </div>
                </header>
                <nav
                    aria-label="Admin"
                    className="flex gap-1 overflow-x-auto border-b px-4 py-2 md:hidden"
                >
                    <NavigationLinks currentPath={currentPath} />
                </nav>
                <main className="flex-1 p-4 sm:p-6">
                    <div className="mb-6 grid gap-3 empty:hidden">
                        <FlashMessages />
                        {flash.status && (
                            <Alert variant="success">
                                <AlertDescription>
                                    {flash.status}
                                </AlertDescription>
                            </Alert>
                        )}
                    </div>
                    {children}
                </main>
            </div>
        </div>
    );
}
