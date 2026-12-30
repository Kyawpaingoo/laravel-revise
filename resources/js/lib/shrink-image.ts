const MAX_DIMENSION = 1200;
const QUALITY = 0.82;

/**
 * Scales an image down to the largest size the store shows and re-encodes it
 * as WebP. Returns the original file when that fails or does not save bytes.
 */
export async function shrinkImage(file: File): Promise<File> {
    try {
        const bitmap = await createImageBitmap(file);
        const scale = Math.min(
            1,
            MAX_DIMENSION / Math.max(bitmap.width, bitmap.height),
        );
        const canvas = document.createElement('canvas');

        canvas.width = Math.max(1, Math.round(bitmap.width * scale));
        canvas.height = Math.max(1, Math.round(bitmap.height * scale));

        const context = canvas.getContext('2d');

        if (context === null) {
            return file;
        }

        context.imageSmoothingQuality = 'high';
        context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        bitmap.close();

        const blob = await new Promise<Blob | null>((resolve) =>
            canvas.toBlob(resolve, 'image/webp', QUALITY),
        );

        if (blob === null || blob.size >= file.size) {
            return file;
        }

        // Browsers that cannot encode WebP return a PNG instead.
        const extension = blob.type === 'image/webp' ? 'webp' : 'png';
        const baseName = file.name.replace(/\.[^.]+$/, '');

        return new File([blob], `${baseName}.${extension}`, {
            type: blob.type,
        });
    } catch {
        return file;
    }
}
