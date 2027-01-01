import { Form } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import {
    useFormSheet,
    useUnsavedChanges,
} from '@/components/admin/form-sheet-context';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

/** Uploads an Excel file and lists what is wrong with its rows. */
export default function ImportForm({
    action,
    method,
    sampleUrl,
    description,
}: Pick<ComponentProps<typeof Form>, 'action' | 'method'> & {
    sampleUrl: string;
    description: string;
}) {
    const { requestClose } = useFormSheet();

    return (
        // A file that was edited after choosing it can no longer be sent, so
        // it has to be chosen again after an error.
        <Form
            action={action}
            method={method}
            disableWhileProcessing
            resetOnError
            className="flex flex-col gap-5"
        >
            {({ processing, errors, isDirty }) => {
                const { file: fileError, ...rowErrors } = errors;
                const rowMessages = Object.entries(rowErrors);

                return (
                    <>
                        <UnsavedChanges when={isDirty} />

                        <div className="grid gap-2 text-sm">
                            <p className="text-muted-foreground">
                                {description}
                            </p>
                            <p>
                                <a
                                    href={sampleUrl}
                                    className="font-medium underline underline-offset-4"
                                >
                                    Download the sample Excel file
                                </a>
                            </p>
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="file">Excel file</Label>
                            <Input
                                id="file"
                                name="file"
                                type="file"
                                required
                                accept=".xlsx"
                                aria-invalid={Boolean(fileError)}
                                aria-describedby="file-hint"
                            />
                            <p
                                id="file-hint"
                                className="text-sm text-muted-foreground"
                            >
                                .xlsx, up to 1,000 rows and 2 MB. If any row is
                                wrong, nothing is imported.
                            </p>
                            <InputError message={fileError} />
                            {rowMessages.length > 0 && (
                                <ul className="grid max-h-80 gap-2 overflow-y-auto rounded-lg border p-3 text-sm">
                                    {rowMessages.map(([row, message]) => (
                                        <li key={row}>{message}</li>
                                    ))}
                                </ul>
                            )}
                        </div>

                        <div className="flex flex-wrap gap-2">
                            <Button type="submit" disabled={processing}>
                                {processing && <Spinner />}
                                Import
                            </Button>
                            <Button variant="outline" onClick={requestClose}>
                                Cancel
                            </Button>
                        </div>
                    </>
                );
            }}
        </Form>
    );
}

/** <Form> only exposes its state to its children, where hooks cannot run. */
function UnsavedChanges({ when }: { when: boolean }) {
    useUnsavedChanges(when);

    return null;
}
