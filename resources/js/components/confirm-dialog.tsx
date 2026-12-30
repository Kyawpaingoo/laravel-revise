import { useId } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';

/** Asks the user to confirm a destructive action. */
export default function ConfirmDialog({
    open,
    onOpenChange,
    onConfirm,
    title,
    description,
    confirmLabel = 'Delete',
    cancelLabel = 'Cancel',
    processing = false,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onConfirm: () => void;
    title: string;
    description: string;
    confirmLabel?: string;
    cancelLabel?: string;
    processing?: boolean;
}) {
    const id = useId();

    return (
        <Dialog
            open={open}
            onOpenChange={onOpenChange}
            aria-labelledby={`${id}-title`}
            aria-describedby={`${id}-description`}
        >
            <DialogHeader>
                <DialogTitle id={`${id}-title`}>{title}</DialogTitle>
                <DialogDescription id={`${id}-description`}>
                    {description}
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button variant="outline" onClick={() => onOpenChange(false)}>
                    {cancelLabel}
                </Button>
                <Button
                    variant="destructive"
                    disabled={processing}
                    onClick={onConfirm}
                >
                    {processing && <Spinner />}
                    {confirmLabel}
                </Button>
            </DialogFooter>
        </Dialog>
    );
}
