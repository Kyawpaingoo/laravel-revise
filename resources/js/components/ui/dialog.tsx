import { useEffect, useRef } from 'react';
import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

export type DialogProps = Omit<ComponentProps<'dialog'>, 'open'> & {
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/**
 * Modal built on the native <dialog>, which traps focus, closes on Escape and
 * returns focus to the opener. Label it with `aria-labelledby`.
 */
export function Dialog({
    open,
    onOpenChange,
    className,
    children,
    ...props
}: DialogProps) {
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
            data-slot="dialog"
            onClose={() => onOpenChange(false)}
            onClick={(event) => {
                if (event.target === event.currentTarget) {
                    onOpenChange(false);
                }
            }}
            className={cn(
                'm-auto w-[calc(100%-2rem)] max-w-lg rounded-lg border bg-background p-0 text-foreground shadow-lg backdrop:bg-black/50',
                className,
            )}
            {...props}
        >
            {open && <div className="grid gap-4 p-6">{children}</div>}
        </dialog>
    );
}

export function DialogHeader({ className, ...props }: ComponentProps<'div'>) {
    return (
        <div
            data-slot="dialog-header"
            className={cn('flex flex-col gap-2', className)}
            {...props}
        />
    );
}

export function DialogTitle({ className, ...props }: ComponentProps<'h2'>) {
    return (
        <h2
            data-slot="dialog-title"
            className={cn('text-lg leading-none font-semibold', className)}
            {...props}
        />
    );
}

export function DialogDescription({
    className,
    ...props
}: ComponentProps<'p'>) {
    return (
        <p
            data-slot="dialog-description"
            className={cn('text-sm text-muted-foreground', className)}
            {...props}
        />
    );
}

export function DialogFooter({ className, ...props }: ComponentProps<'div'>) {
    return (
        <div
            data-slot="dialog-footer"
            className={cn(
                'flex flex-col-reverse gap-2 sm:flex-row sm:justify-end',
                className,
            )}
            {...props}
        />
    );
}
