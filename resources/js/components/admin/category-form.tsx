import { Form } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import {
    useFormSheet,
    useUnsavedChanges,
} from '@/components/admin/form-sheet-context';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select } from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import type { CategoryFormData, CategoryOption } from '@/types';

/** The fields shared by the create and edit category sheets. */
export default function CategoryForm({
    action,
    method,
    category,
    parents,
    submitLabel,
}: Pick<ComponentProps<typeof Form>, 'action' | 'method'> & {
    category?: CategoryFormData;
    parents: CategoryOption[];
    submitLabel: string;
}) {
    const { requestClose } = useFormSheet();

    return (
        <Form
            action={action}
            method={method}
            disableWhileProcessing
            className="flex flex-col gap-5"
        >
            {({ processing, errors, isDirty }) => (
                <>
                    <UnsavedChanges when={isDirty} />

                    <div className="grid gap-2">
                        <Label htmlFor="name">Name</Label>
                        <Input
                            id="name"
                            name="name"
                            required
                            maxLength={255}
                            defaultValue={category?.name}
                            aria-invalid={Boolean(errors.name)}
                        />
                        <InputError message={errors.name} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="slug">Slug (optional)</Label>
                        <Input
                            id="slug"
                            name="slug"
                            maxLength={255}
                            autoCapitalize="none"
                            spellCheck={false}
                            defaultValue={category?.slug}
                            aria-invalid={Boolean(errors.slug)}
                            aria-describedby="slug-hint"
                        />
                        <p
                            id="slug-hint"
                            className="text-sm text-muted-foreground"
                        >
                            Used in the web address. Leave blank to create it
                            from the name.
                        </p>
                        <InputError message={errors.slug} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="parent_id">Parent category</Label>
                        <Select
                            id="parent_id"
                            name="parent_id"
                            defaultValue={category?.parent_id ?? ''}
                            aria-invalid={Boolean(errors.parent_id)}
                        >
                            <option value="">None (top level)</option>
                            {parents.map((parent) => (
                                <option key={parent.id} value={parent.id}>
                                    {'— '.repeat(parent.depth)}
                                    {parent.name}
                                </option>
                            ))}
                        </Select>
                        <InputError message={errors.parent_id} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="position">Position</Label>
                        <Input
                            id="position"
                            name="position"
                            type="number"
                            min={0}
                            step={1}
                            required
                            defaultValue={category?.position ?? 0}
                            aria-invalid={Boolean(errors.position)}
                            aria-describedby="position-hint"
                        />
                        <p
                            id="position-hint"
                            className="text-sm text-muted-foreground"
                        >
                            Lower numbers are listed first.
                        </p>
                        <InputError message={errors.position} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="is_active" className="font-normal">
                            <Checkbox
                                id="is_active"
                                name="is_active"
                                value="1"
                                defaultChecked={category?.is_active ?? true}
                                aria-invalid={Boolean(errors.is_active)}
                            />
                            Active
                        </Label>
                        <InputError message={errors.is_active} />
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <Button type="submit" disabled={processing}>
                            {processing && <Spinner />}
                            {submitLabel}
                        </Button>
                        <Button variant="outline" onClick={requestClose}>
                            Cancel
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}

/** <Form> only exposes its state to its children, where hooks cannot run. */
function UnsavedChanges({ when }: { when: boolean }) {
    useUnsavedChanges(when);

    return null;
}
