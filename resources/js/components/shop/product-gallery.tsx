import { useState } from 'react';
import { cn } from '@/lib/utils';
import type { StoreProductDetail } from '@/types';

export default function ProductGallery({
    name,
    images,
}: {
    name: string;
    images: StoreProductDetail['images'];
}) {
    const [selectedId, setSelectedId] = useState(images[0]?.id);
    const selected = images.find((image) => image.id === selectedId);

    if (selected === undefined) {
        return (
            <div className="flex aspect-square items-center justify-center rounded-xl border bg-muted text-muted-foreground">
                No image
            </div>
        );
    }

    return (
        <div className="grid gap-4">
            <img
                src={selected.url}
                alt={name}
                className="aspect-square w-full rounded-xl border bg-muted object-cover"
            />
            {images.length > 1 && (
                <ul className="grid grid-cols-5 gap-3">
                    {images.map((image, index) => (
                        <li key={image.id}>
                            <button
                                type="button"
                                aria-label={`Show image ${index + 1} of ${images.length}`}
                                aria-pressed={image.id === selected.id}
                                onClick={() => setSelectedId(image.id)}
                                className={cn(
                                    'block w-full overflow-hidden rounded-md border outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                                    image.id === selected.id &&
                                        'border-primary ring-1 ring-primary',
                                )}
                            >
                                <img
                                    src={image.url}
                                    alt=""
                                    className="aspect-square w-full object-cover"
                                />
                            </button>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
