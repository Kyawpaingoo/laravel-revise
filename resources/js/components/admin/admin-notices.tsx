import { usePage } from '@inertiajs/react';
import FlashMessages from '@/components/flash-messages';
import { Alert, AlertDescription } from '@/components/ui/alert';

/** The error and success messages of the last admin action. */
export default function AdminNotices() {
    const { flash } = usePage().props;

    return (
        <>
            <FlashMessages />
            {flash.status && (
                <Alert variant="success">
                    <AlertDescription>{flash.status}</AlertDescription>
                </Alert>
            )}
        </>
    );
}
