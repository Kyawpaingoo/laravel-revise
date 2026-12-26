import { router } from '@inertiajs/react';
import { useCallback, useId, useMemo, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import AdminNotices from '@/components/admin/admin-notices';
import { FormSheetContext } from '@/components/admin/form-sheet-context';
import ConfirmDialog from '@/components/confirm-dialog';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetBody,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';

/**
 * Shows a create or edit form over its list page. The URL decides whether it is
 * open, so closing it visits the list.
 */
export default function FormSheet({
    open,
    closeUrl,
    title,
    description,
    className,
    children,
}: {
    open: boolean;
    closeUrl: string;
    title: string;
    description?: string;
    className?: string;
    children: ReactNode;
}) {
    const titleId = useId();
    const unsavedIds = useRef(new Set<string>());
    const [isClosing, setIsClosing] = useState(false);
    const [isConfirmingClose, setIsConfirmingClose] = useState(false);

    const reportUnsaved = useCallback(
        (id: string, hasUnsavedChanges: boolean) => {
            if (hasUnsavedChanges) {
                unsavedIds.current.add(id);
            } else {
                unsavedIds.current.delete(id);
            }
        },
        [],
    );

    const close = useCallback(() => {
        setIsConfirmingClose(false);
        router.get(
            closeUrl,
            {},
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setIsClosing(true),
                onFinish: () => setIsClosing(false),
            },
        );
    }, [closeUrl]);

    const requestClose = useCallback(() => {
        if (unsavedIds.current.size > 0) {
            setIsConfirmingClose(true);
        } else {
            close();
        }
    }, [close]);

    const context = useMemo(
        () => ({ requestClose, reportUnsaved }),
        [requestClose, reportUnsaved],
    );

    return (
        <>
            <Sheet
                open={open && !isClosing}
                onCloseRequest={requestClose}
                aria-labelledby={titleId}
                className={className}
            >
                {open && (
                    <FormSheetContext value={context}>
                        <SheetHeader>
                            <div className="flex items-start justify-between gap-4">
                                <div className="grid min-w-0 gap-1">
                                    <SheetTitle id={titleId}>
                                        {title}
                                    </SheetTitle>
                                    {description && (
                                        <SheetDescription>
                                            {description}
                                        </SheetDescription>
                                    )}
                                </div>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    aria-label="Close"
                                    onClick={requestClose}
                                >
                                    <svg
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2"
                                        strokeLinecap="round"
                                        aria-hidden="true"
                                    >
                                        <path d="M18 6 6 18M6 6l12 12" />
                                    </svg>
                                </Button>
                            </div>
                            <AdminNotices />
                        </SheetHeader>
                        <SheetBody>{children}</SheetBody>
                    </FormSheetContext>
                )}
            </Sheet>

            <ConfirmDialog
                open={isConfirmingClose}
                onOpenChange={setIsConfirmingClose}
                onConfirm={close}
                title="Discard unsaved changes?"
                description="What you changed since the last save will be lost."
                confirmLabel="Discard"
            />
        </>
    );
}
