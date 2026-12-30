import { useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type { StoreProductDetail } from '@/types';

export default function ProductGallery({
    name,
    images,
}: {
    name: string;
    images: StoreProductDetail['images'];
}) {
    const sliderRef = useRef<HTMLUListElement>(null);
    const [selectedIndex, setSelectedIndex] = useState(0);

    if (images.length === 0) {
        return (
            <div className="flex aspect-square items-center justify-center rounded-xl border bg-muted text-muted-foreground">
                No image
            </div>
        );
    }

    function showImage(index: number) {
        const slider = sliderRef.current;

        slider?.scrollTo({ left: index * slider.clientWidth });
    }

    function handleScroll() {
        const slider = sliderRef.current;

        if (slider !== null && slider.clientWidth > 0) {
            setSelectedIndex(
                Math.round(slider.scrollLeft / slider.clientWidth),
            );
        }
    }

    return (
        <div className="grid min-w-0 gap-4 self-start">
            <div className="relative min-w-0 overflow-hidden rounded-xl border bg-muted">
                <ul
                    ref={sliderRef}
                    onScroll={handleScroll}
                    tabIndex={images.length > 1 ? 0 : undefined}
                    aria-label={`Images of ${name}`}
                    className="flex snap-x snap-mandatory [scrollbar-width:none] overflow-x-auto outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:ring-inset motion-safe:scroll-smooth [&::-webkit-scrollbar]:hidden"
                >
                    {images.map((image, index) => (
                        <li
                            key={image.id}
                            className="w-full shrink-0 snap-center snap-always"
                        >
                            <img
                                src={image.url}
                                alt={
                                    images.length > 1
                                        ? `${name}, image ${index + 1} of ${images.length}`
                                        : name
                                }
                                fetchPriority={index === 0 ? 'high' : 'auto'}
                                decoding="async"
                                draggable={false}
                                className="aspect-square w-full object-cover"
                            />
                        </li>
                    ))}
                </ul>
                {images.length > 1 && (
                    <>
                        <Button
                            variant="outline"
                            size="icon"
                            aria-label="Previous image"
                            disabled={selectedIndex === 0}
                            onClick={() => showImage(selectedIndex - 1)}
                            className="absolute top-1/2 left-3 -translate-y-1/2 rounded-full"
                        >
                            <span aria-hidden="true">←</span>
                        </Button>
                        <Button
                            variant="outline"
                            size="icon"
                            aria-label="Next image"
                            disabled={selectedIndex === images.length - 1}
                            onClick={() => showImage(selectedIndex + 1)}
                            className="absolute top-1/2 right-3 -translate-y-1/2 rounded-full"
                        >
                            <span aria-hidden="true">→</span>
                        </Button>
                    </>
                )}
            </div>
            {images.length > 1 && (
                <ul className="grid grid-cols-5 gap-3">
                    {images.map((image, index) => (
                        <li key={image.id}>
                            <button
                                type="button"
                                aria-label={`Show image ${index + 1} of ${images.length}`}
                                aria-pressed={index === selectedIndex}
                                onClick={() => showImage(index)}
                                className={cn(
                                    'block w-full overflow-hidden rounded-md border outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                                    index === selectedIndex &&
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
