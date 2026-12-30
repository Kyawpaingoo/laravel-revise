import InputError from '@/components/input-error';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

type Field = {
    name: string;
    label: string;
    autoComplete: string;
    type?: string;
    optional?: boolean;
    wide?: boolean;
    maxLength?: number;
    defaultValue?: string;
};

const fields: Field[] = [
    { name: 'name', label: 'Full name', autoComplete: 'shipping name' },
    {
        name: 'phone',
        label: 'Phone',
        type: 'tel',
        autoComplete: 'shipping tel',
        maxLength: 30,
    },
    {
        name: 'line1',
        label: 'Address',
        autoComplete: 'shipping address-line1',
        wide: true,
    },
    {
        name: 'line2',
        label: 'Address line 2 (optional)',
        autoComplete: 'shipping address-line2',
        optional: true,
        wide: true,
    },
    {
        name: 'city',
        label: 'Township or city',
        autoComplete: 'shipping address-level2',
    },
    {
        name: 'state',
        label: 'State or region',
        autoComplete: 'shipping address-level1',
    },
    {
        name: 'postal_code',
        label: 'Postal code',
        autoComplete: 'shipping postal-code',
        maxLength: 20,
    },
    {
        name: 'country',
        label: 'Country',
        autoComplete: 'shipping country-name',
        maxLength: 100,
        defaultValue: 'Myanmar',
    },
];

export default function AddressFields({
    errors,
}: {
    errors: Record<string, string>;
}) {
    return (
        <div className="grid gap-5 sm:grid-cols-2">
            {fields.map((field) => (
                <div
                    key={field.name}
                    className={cn(
                        'grid content-start gap-2',
                        field.wide && 'sm:col-span-2',
                    )}
                >
                    <Label htmlFor={field.name}>{field.label}</Label>
                    <Input
                        id={field.name}
                        name={field.name}
                        type={field.type ?? 'text'}
                        autoComplete={field.autoComplete}
                        required={!field.optional}
                        maxLength={field.maxLength ?? 255}
                        defaultValue={field.defaultValue}
                        aria-invalid={Boolean(errors[field.name])}
                    />
                    <InputError message={errors[field.name]} />
                </div>
            ))}
            <Label htmlFor="save_address" className="font-normal sm:col-span-2">
                <Checkbox
                    id="save_address"
                    name="save_address"
                    value="1"
                    defaultChecked
                />
                Save this address for next time
            </Label>
        </div>
    );
}
