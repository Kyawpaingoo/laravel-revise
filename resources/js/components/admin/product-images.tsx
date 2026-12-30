import { router } from '@inertiajs/react';
import { useEffect, useId, useRef, useState } from 'react';
import type { ChangeEvent } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { shrinkImage } from '@/lib/shrink-image';
import { destroy, reorder, store } from '@/routes/admin/products/images';
import type { ProductDetail, ProductImage } from '@/types';

const MAX_IMAGES = 10;
const MAX_FILE_BYTES = 2048 * 1024;
const ACCEPTED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const REQUEST_FAILED = 'Something went wrong. Please try again.';

type UploadProgress = {
    fileName: string;
    current: number;
    total: number;
    percentage: number;
};

type UploadError = {
    fileName: string;
    message: string;
};

function validateType(file: File): string | null {
    return ACCEPTED_TYPES.includes(file.type)
        ? null
        : 'The image must be a JPG, PNG or WebP file.';
}

function validateSize(file: File): string | null {
    return file.size > MAX_FILE_BYTES
        ? 'The image must not be larger than 2 MB.'
        : null;
}

/**
 * Uploads one file and resolves when its visit has finished, with an error
 * message if it failed.
 *
 * The visit is async because Inertia cancels a running sync visit when another
 * one starts: saving the product form would abort the upload, and the reverse.
 */
function uploadFile(
    productId: number,
    file: File,
    onProgress: (percentage: number) => void,
): Promise<string | null> {
    return new Promise((resolve) => {
        let error: string | null = REQUEST_FAILED;

        router.post(
            store.url(productId),
            { image: file },
            {
                async: true,
                forceFormData: true,
                preserveScroll: true,
                preserveState: true,
                onProgress: (progress) => onProgress(progress?.percentage ?? 0),
                onSuccess: () => {
                    error = null;
                },
                onError: (errors) => {
                    error = errors.image ?? REQUEST_FAILED;
                },
                onHttpException: () => false,
                onNetworkError: () => false,
                onFinish: () => resolve(error),
            },
        );
    });
}

export default function ProductImages({ product }: { product: ProductDetail }) {
    const inputId = useId();
    const isMounted = useRef(true);
    const [upload, setUpload] = useState<UploadProgress | null>(null);
    const [uploadErrors, setUploadErrors] = useState<UploadError[]>([]);
    const [isSaving, setIsSaving] = useState(false);
    const [saveError, setSaveError] = useState<string>();
    const [imageToDelete, setImageToDelete] = useState<ProductImage | null>(
        null,
    );

    const { images } = product;
    const isFull = images.length >= MAX_IMAGES;
    const isBusy = upload !== null || isSaving;

    useEffect(() => {
        isMounted.current = true;

        return () => {
            isMounted.current = false;
        };
    }, []);

    async function uploadFiles(files: File[]) {
        let remainingSlots = MAX_IMAGES - images.length;
        let hasSentRequest = false;

        setSaveError(undefined);
        setUploadErrors([]);

        for (const [index, file] of files.entries()) {
            const progress = {
                fileName: file.name,
                current: index + 1,
                total: files.length,
            };
            let error = validateType(file);

            if (error === null && remainingSlots <= 0) {
                error = `A product can have at most ${MAX_IMAGES} images.`;
            }

            if (error === null) {
                setUpload({ ...progress, percentage: 0 });

                const image = await shrinkImage(file);

                if (!isMounted.current) {
                    return;
                }

                error = validateSize(image);

                if (error === null) {
                    hasSentRequest = true;
                    error = await uploadFile(product.id, image, (percentage) =>
                        setUpload({ ...progress, percentage }),
                    );
                }

                if (!isMounted.current) {
                    return;
                }

                if (error === null) {
                    remainingSlots--;
                }
            }

            if (error !== null) {
                const uploadError = { fileName: file.name, message: error };

                setUploadErrors((errors) => [...errors, uploadError]);
            }
        }

        if (!hasSentRequest) {
            setUpload(null);

            return;
        }

        // A failed request may still have saved its image, so always end with
        // the server's current list.
        router.reload({
            only: ['product'],
            preserveErrors: true,
            onHttpException: () => false,
            onNetworkError: () => false,
            onFinish: () => setUpload(null),
        });
    }

    function handleFilesChange(event: ChangeEvent<HTMLInputElement>) {
        const files = Array.from(event.target.files ?? []);

        // Without this, picking the same file again does not fire a change.
        event.target.value = '';

        if (files.length > 0 && !isBusy) {
            void uploadFiles(files);
        }
    }

    /** Visit options shared by the reorder and delete requests. */
    const saveOptions = {
        async: true,
        preserveScroll: true,
        preserveState: true,
        onStart: () => {
            setIsSaving(true);
            setSaveError(undefined);
            setUploadErrors([]);
        },
        onError: (errors: Record<string, string>) =>
            setSaveError(Object.values(errors)[0]),
        onHttpException: () => {
            setSaveError(REQUEST_FAILED);

            return false;
        },
        onNetworkError: () => {
            setSaveError(REQUEST_FAILED);

            return false;
        },
        onFinish: () => {
            setIsSaving(false);
            setImageToDelete(null);
        },
    };

    function moveImage(from: number, to: number) {
        const imageIds = images.map((image) => image.id);

        imageIds.splice(to, 0, ...imageIds.splice(from, 1));
        router.put(reorder.url(product.id), { images: imageIds }, saveOptions);
    }

    function deleteImage() {
        if (imageToDelete) {
            router.delete(
                destroy.url({ product: product.id, image: imageToDelete.id }),
                saveOptions,
            );
        }
    }

    return (
        <Card>
            <CardHeader>
                <div className="flex items-center justify-between gap-4">
                    <CardTitle>Images</CardTitle>
                    <span className="text-sm text-muted-foreground">
                        {images.length} of {MAX_IMAGES}
                    </span>
                </div>
                <CardDescription>
                    The first image is the main image in the store.
                </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-6">
                {images.length === 0 ? (
                    <p className="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground">
                        No images yet.
                    </p>
                ) : (
                    <ul className="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                        {images.map((image, index) => {
                            const number = index + 1;

                            return (
                                <li
                                    key={image.id}
                                    className="overflow-hidden rounded-lg border"
                                >
                                    <div className="relative aspect-square bg-muted">
                                        <img
                                            src={image.url}
                                            alt={`${product.name}, image ${number} of ${images.length}`}
                                            loading="lazy"
                                            className="size-full object-cover"
                                        />
                                        {index === 0 && (
                                            <Badge className="absolute top-2 left-2">
                                                Main image
                                            </Badge>
                                        )}
                                    </div>
                                    <div className="flex flex-wrap items-center justify-between gap-1 p-1">
                                        <div className="flex">
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`Move image ${number} earlier`}
                                                disabled={isBusy || index === 0}
                                                onClick={() =>
                                                    moveImage(index, index - 1)
                                                }
                                            >
                                                <span aria-hidden="true">
                                                    &larr;
                                                </span>
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`Move image ${number} later`}
                                                disabled={
                                                    isBusy ||
                                                    index === images.length - 1
                                                }
                                                onClick={() =>
                                                    moveImage(index, index + 1)
                                                }
                                            >
                                                <span aria-hidden="true">
                                                    &rarr;
                                                </span>
                                            </Button>
                                        </div>
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            className="text-destructive"
                                            aria-label={`Delete image ${number}`}
                                            disabled={isBusy}
                                            onClick={() =>
                                                setImageToDelete(image)
                                            }
                                        >
                                            Delete
                                        </Button>
                                    </div>
                                </li>
                            );
                        })}
                    </ul>
                )}

                <InputError message={saveError} />

                <div className="grid gap-2">
                    <Label htmlFor={inputId}>Add images</Label>
                    <Input
                        id={inputId}
                        type="file"
                        multiple
                        accept={ACCEPTED_TYPES.join(',')}
                        disabled={isBusy || isFull}
                        aria-invalid={uploadErrors.length > 0}
                        aria-describedby={`${inputId}-hint`}
                        onChange={handleFilesChange}
                    />
                    <p
                        id={`${inputId}-hint`}
                        className="text-sm text-muted-foreground"
                    >
                        {isFull
                            ? `This product has the maximum of ${MAX_IMAGES} images. Delete one to add another.`
                            : 'JPG, PNG or WebP, up to 2 MB each.'}
                    </p>

                    {upload && (
                        <div className="grid gap-1 text-sm">
                            <p role="status" className="break-words">
                                Uploading {upload.current} of {upload.total}:{' '}
                                {upload.fileName}
                            </p>
                            <progress
                                aria-label={`Upload progress of ${upload.fileName}`}
                                value={upload.percentage}
                                max={100}
                                className="h-2 w-full accent-primary"
                            />
                        </div>
                    )}

                    {uploadErrors.length > 0 && (
                        <ul
                            role="alert"
                            className="grid gap-1 text-sm text-destructive"
                        >
                            {uploadErrors.map((error, index) => (
                                <li key={index} className="break-words">
                                    {error.fileName}: {error.message}
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </CardContent>

            <ConfirmDialog
                open={imageToDelete !== null}
                onOpenChange={(open) => {
                    if (!open && !isSaving) {
                        setImageToDelete(null);
                    }
                }}
                onConfirm={deleteImage}
                title="Delete image?"
                description="The image is removed from the product. This cannot be undone."
                processing={isSaving}
            />
        </Card>
    );
}
