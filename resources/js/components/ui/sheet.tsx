import { useEffect, useRef } from 'react';
import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

export type SheetProps = Omit<ComponentProps<'dialog'>, 'open'> & {
    open: boolean;
    /** Called when the user asks to close; the sheet stays until `open` changes. */
    onCloseRequest: () => void;
};

/**
 * Modal panel on the right edge of the screen, built on the native <dialog>.
 * Clicking outside does not close it, so a stray click never loses form input.
 * Label it with `aria-labelledby`.
 */
export function Sheet({
    open,
    onCloseRequest,
    className,
    children,
    ...props
}: SheetProps) {
    const dialogRef = useRef<HTMLDialogElement>(null);

    useEffect(() => {
        const dialog = dialogRef.current;

        if (open && !dialog?.open) {
            dialog?.showModal();
        } else if (!open && dialog?.open) {
            dialog.close();
        }
    }, [open]);

    return (
        <dialog
            ref={dialogRef}
            data-slot="sheet"
            // React also passes on these events from dialogs and file inputs inside.
            onCancel={(event) => {
                if (event.target === event.currentTarget) {
                    event.preventDefault();
                    onCloseRequest();
                }
            }}
            onClose={(event) => {
                // Browsers may close on a repeated Escape without asking first.
                if (event.target === event.currentTarget && open) {
                    event.currentTarget.showModal();
                    onCloseRequest();
                }
            }}
            className={cn(
                'fixed inset-y-0 right-0 left-auto m-0 h-dvh max-h-none w-full max-w-xl translate-x-full flex-col border-l bg-background p-0 text-foreground shadow-lg transition-[translate,display,overlay] transition-discrete duration-200 ease-out backdrop:bg-black/50 open:flex open:translate-x-0 motion-reduce:transition-none starting:open:translate-x-full',
                className,
            )}
            {...props}
        >
            {children}
        </dialog>
    );
}

export function SheetHeader({ className, ...props }: ComponentProps<'div'>) {
    return (
        <div
            data-slot="sheet-header"
            className={cn('flex shrink-0 flex-col gap-3 border-b px-4 py-4 sm:px-6', className)}
            {...props}
        />
    );
}

export function SheetTitle({ className, ...props }: ComponentProps<'h2'>) {
    return (
        <h2
            data-slot="sheet-title"
            className={cn('text-lg font-semibold break-words', className)}
            {...props}
        />
    );
}

export function SheetDescription({ className, ...props }: ComponentProps<'p'>) {
    return (
        <p
            data-slot="sheet-description"
            className={cn('text-sm text-muted-foreground', className)}
            {...props}
        />
    );
}

export function SheetBody({ className, ...props }: ComponentProps<'div'>) {
    return (
        <div
            data-slot="sheet-body"
            className={cn('relative min-h-0 flex-1 overflow-y-auto overscroll-contain p-4 sm:p-6', className)}
            {...props}
        />
    );
}
