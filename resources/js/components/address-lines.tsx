import type { ShippingAddress } from '@/types';

export default function AddressLines({
    address,
}: {
    address: ShippingAddress;
}) {
    return (
        <address className="grid gap-1 text-sm break-words not-italic">
            <span className="font-medium">{address.name}</span>
            <span>{address.line1}</span>
            {address.line2 && <span>{address.line2}</span>}
            <span>
                {address.city}, {address.state} {address.postal_code}
            </span>
            <span>{address.country}</span>
            <span className="text-muted-foreground">{address.phone}</span>
        </address>
    );
}
