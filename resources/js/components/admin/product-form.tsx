import { Link, useForm } from '@inertiajs/react';
import type { SubmitEvent } from 'react';
import InputError from '@/components/input-error';
import { Button, buttonVariants } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select } from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { index, store, update } from '@/routes/admin/products';
import type { CategoryOption, ProductDetail, ProductStatus } from '@/types';

/**
 * The product's own fields, for a new product or an existing one.
 *
 * `product` only fills in the initial values. Later prop changes, such as after
 * uploading an image on the same page, leave the typed values alone.
 */
export default function ProductForm({
    product,
    categories,
}: {
    product?: ProductDetail;
    categories: CategoryOption[];
}) {
    const form = useForm({
        name: product?.name ?? '',
        slug: product?.slug ?? '',
        description: product?.description ?? '',
        category_id: product?.category_id?.toString() ?? '',
        status: product?.status ?? ('draft' as ProductStatus),
    });
    const { data, setData, errors, processing, isDirty } = form;

    function submit(event: SubmitEvent) {
        event.preventDefault();

        form.submit(product ? update(product.id) : store(), {
            preserveScroll: true,
        });
    }

    return (
        <form onSubmit={submit} className="flex flex-col gap-5">
            <div className="grid gap-2">
                <Label htmlFor="name">Name</Label>
                <Input
                    id="name"
                    value={data.name}
                    onChange={(event) => setData('name', event.target.value)}
                    required
                    maxLength={255}
                    aria-invalid={Boolean(errors.name)}
                    aria-describedby={errors.name ? 'name-error' : undefined}
                />
                <InputError id="name-error" message={errors.name} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="slug">Slug</Label>
                <Input
                    id="slug"
                    value={data.slug}
                    onChange={(event) => setData('slug', event.target.value)}
                    required={product !== undefined}
                    maxLength={255}
                    autoCapitalize="none"
                    spellCheck={false}
                    aria-invalid={Boolean(errors.slug)}
                    aria-describedby={
                        errors.slug ? 'slug-hint slug-error' : 'slug-hint'
                    }
                />
                <p id="slug-hint" className="text-sm text-muted-foreground">
                    {product
                        ? 'Used in the product’s web address. Changing it breaks existing links.'
                        : 'Used in the product’s web address. Leave blank to create it from the name.'}
                </p>
                <InputError id="slug-error" message={errors.slug} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="description">Description</Label>
                <Textarea
                    id="description"
                    value={data.description}
                    onChange={(event) =>
                        setData('description', event.target.value)
                    }
                    maxLength={10000}
                    rows={6}
                    aria-invalid={Boolean(errors.description)}
                    aria-describedby={
                        errors.description ? 'description-error' : undefined
                    }
                />
                <InputError
                    id="description-error"
                    message={errors.description}
                />
            </div>

            <div className="grid gap-5 sm:grid-cols-2">
                <div className="grid content-start gap-2">
                    <Label htmlFor="category_id">Category</Label>
                    <Select
                        id="category_id"
                        value={data.category_id}
                        onChange={(event) =>
                            setData('category_id', event.target.value)
                        }
                        required
                        aria-invalid={Boolean(errors.category_id)}
                        aria-describedby={
                            errors.category_id ? 'category-error' : undefined
                        }
                    >
                        <option value="" disabled>
                            Choose a category
                        </option>
                        {categories.map((category) => (
                            <option key={category.id} value={category.id}>
                                {'\u00A0'.repeat(category.depth * 4)}
                                {category.name}
                            </option>
                        ))}
                    </Select>
                    <InputError
                        id="category-error"
                        message={errors.category_id}
                    />
                </div>

                {product && (
                    <div className="grid content-start gap-2">
                        <Label htmlFor="status">Status</Label>
                        <Select
                            id="status"
                            value={data.status}
                            onChange={(event) =>
                                setData(
                                    'status',
                                    event.target.value as ProductStatus,
                                )
                            }
                            aria-invalid={Boolean(errors.status)}
                            aria-describedby={
                                errors.status ? 'status-error' : undefined
                            }
                        >
                            <option value="draft">Draft</option>
                            <option value="active">Active</option>
                        </Select>
                        <InputError id="status-error" message={errors.status} />
                    </div>
                )}
            </div>

            <div className="flex flex-wrap items-center gap-3">
                <Button type="submit" disabled={processing}>
                    {processing && <Spinner />}
                    {product ? 'Save details' : 'Create product'}
                </Button>
                {!product && (
                    <Link
                        href={index()}
                        className={buttonVariants({ variant: 'outline' })}
                    >
                        Cancel
                    </Link>
                )}
                {product && isDirty && !processing && (
                    <p className="text-sm text-muted-foreground">
                        You have unsaved changes.
                    </p>
                )}
            </div>
        </form>
    );
}
