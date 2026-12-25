import {
    createContext,
    useContext,
    useEffect,
    useId,
    useRef,
    useState,
} from 'react';
import type { ComponentProps, ReactNode } from 'react';
import { cn } from '@/lib/utils';

type DropdownMenuContextValue = {
    open: boolean;
    setOpen: (open: boolean) => void;
    menuId: string;
};

const DropdownMenuContext = createContext<DropdownMenuContextValue | null>(
    null,
);

function useDropdownMenu(): DropdownMenuContextValue {
    const context = useContext(DropdownMenuContext);

    if (context === null) {
        throw new Error('DropdownMenu parts must be used inside <DropdownMenu>.');
    }

    return context;
}

/**
 * Minimal menu: toggled by its trigger, closed by Escape, an outside click,
 * or choosing an item.
 */
export function DropdownMenu({
    children,
    className,
}: {
    children: ReactNode;
    className?: string;
}) {
    const [open, setOpen] = useState(false);
    const containerRef = useRef<HTMLDivElement>(null);
    const menuId = useId();

    useEffect(() => {
        if (!open) {
            return;
        }

        function handlePointerDown(event: PointerEvent): void {
            if (!containerRef.current?.contains(event.target as Node)) {
                setOpen(false);
            }
        }

        function handleKeyDown(event: KeyboardEvent): void {
            if (event.key === 'Escape') {
                setOpen(false);
            }
        }

        document.addEventListener('pointerdown', handlePointerDown);
        document.addEventListener('keydown', handleKeyDown);

        return () => {
            document.removeEventListener('pointerdown', handlePointerDown);
            document.removeEventListener('keydown', handleKeyDown);
        };
    }, [open]);

    return (
        <DropdownMenuContext value={{ open, setOpen, menuId }}>
            <div ref={containerRef} className={cn('relative', className)}>
                {children}
            </div>
        </DropdownMenuContext>
    );
}

export function DropdownMenuTrigger({
    className,
    onClick,
    ...props
}: ComponentProps<'button'>) {
    const { open, setOpen, menuId } = useDropdownMenu();

    return (
        <button
            type="button"
            data-slot="dropdown-menu-trigger"
            aria-haspopup="menu"
            aria-expanded={open}
            aria-controls={menuId}
            className={cn(
                'rounded-md outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                className,
            )}
            onClick={(event) => {
                onClick?.(event);
                setOpen(!open);
            }}
            {...props}
        />
    );
}

export function DropdownMenuContent({
    className,
    align = 'end',
    ...props
}: ComponentProps<'div'> & { align?: 'start' | 'end' }) {
    const { open, setOpen, menuId } = useDropdownMenu();

    if (!open) {
        return null;
    }

    return (
        <div
            id={menuId}
            role="menu"
            data-slot="dropdown-menu-content"
            className={cn(
                'absolute top-full z-50 mt-2 min-w-48 overflow-hidden rounded-md border bg-popover p-1 text-popover-foreground shadow-md',
                align === 'end' ? 'right-0' : 'left-0',
                className,
            )}
            onClick={(event) => {
                if ((event.target as HTMLElement).closest('[role="menuitem"]')) {
                    setOpen(false);
                }
            }}
            {...props}
        />
    );
}

export const dropdownMenuItemClasses =
    'relative flex w-full cursor-pointer items-center gap-2 rounded-sm px-2 py-1.5 text-sm outline-none select-none hover:bg-accent hover:text-accent-foreground focus-visible:bg-accent focus-visible:text-accent-foreground [&_svg]:size-4 [&_svg]:shrink-0';

export function DropdownMenuLabel({
    className,
    ...props
}: ComponentProps<'div'>) {
    return (
        <div
            data-slot="dropdown-menu-label"
            className={cn('px-2 py-1.5 text-sm font-medium', className)}
            {...props}
        />
    );
}

export function DropdownMenuSeparator({
    className,
    ...props
}: ComponentProps<'div'>) {
    return (
        <div
            role="separator"
            data-slot="dropdown-menu-separator"
            className={cn('-mx-1 my-1 h-px bg-border', className)}
            {...props}
        />
    );
}
