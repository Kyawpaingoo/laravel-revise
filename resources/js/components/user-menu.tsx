import { Link } from '@inertiajs/react';
import { Avatar } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
    dropdownMenuItemClasses,
} from '@/components/ui/dropdown-menu';
import { home, logout } from '@/routes';
import { dashboard } from '@/routes/admin';
import { index as ordersIndex } from '@/routes/orders';
import type { User } from '@/types';

export default function UserMenu({
    user,
    canAccessAdmin,
}: {
    user: User;
    canAccessAdmin: boolean;
}) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger aria-label="Open user menu">
                <Avatar src={user.avatar_url} name={user.name} />
            </DropdownMenuTrigger>
            <DropdownMenuContent>
                <DropdownMenuLabel>
                    <div className="truncate">{user.name}</div>
                    <div className="truncate text-xs font-normal text-muted-foreground">
                        {user.email}
                    </div>
                </DropdownMenuLabel>
                <DropdownMenuSeparator />
                <Link
                    href={home()}
                    role="menuitem"
                    className={dropdownMenuItemClasses}
                >
                    Store
                </Link>
                <Link
                    href={ordersIndex()}
                    role="menuitem"
                    className={dropdownMenuItemClasses}
                >
                    My orders
                </Link>
                {canAccessAdmin && (
                    <Link
                        href={dashboard()}
                        role="menuitem"
                        className={dropdownMenuItemClasses}
                    >
                        Admin panel
                    </Link>
                )}
                <DropdownMenuSeparator />
                <Link
                    href={logout()}
                    as="button"
                    role="menuitem"
                    className={dropdownMenuItemClasses}
                >
                    Log out
                </Link>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
