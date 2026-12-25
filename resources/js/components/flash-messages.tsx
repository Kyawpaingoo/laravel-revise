import { usePage } from '@inertiajs/react';
import { Alert, AlertDescription } from '@/components/ui/alert';

/**
 * Shows the session's error flash (e.g. a failed Google sign-in).
 * Pages show `status` themselves, because its wording depends on the page.
 */
export default function FlashMessages() {
    const { flash } = usePage().props;

    if (!flash.error) {
        return null;
    }

    return (
        <Alert variant="destructive">
            <AlertDescription>{flash.error}</AlertDescription>
        </Alert>
    );
}
