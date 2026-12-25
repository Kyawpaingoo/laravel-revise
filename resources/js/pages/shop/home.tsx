import { Head, Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { buttonVariants } from '@/components/ui/button';
import {
    Card,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import ShopLayout from '@/layouts/shop-layout';
import { register } from '@/routes';

const highlights = [
    {
        title: 'Curated catalog',
        description:
            'Browse products by category and pick the variant you want.',
    },
    {
        title: 'Simple checkout',
        description:
            'Pay securely online and track every order from your account.',
    },
    {
        title: 'Sign in your way',
        description: 'Use your Google account or an email and password.',
    },
];

export default function Home() {
    const { name, auth } = usePage().props;

    return (
        <>
            <Head title="Shop" />

            <section className="flex flex-col items-start gap-6 rounded-xl border bg-muted px-6 py-16 sm:px-12">
                <h1 className="max-w-2xl text-4xl font-semibold tracking-tight sm:text-5xl">
                    Welcome to {name}
                </h1>
                <p className="max-w-xl text-lg text-muted-foreground">
                    Our catalog is on its way. Create an account now so you are
                    ready to shop when it opens.
                </p>
                {!auth.user && (
                    <Link
                        href={register()}
                        className={buttonVariants({ size: 'lg' })}
                    >
                        Create an account
                    </Link>
                )}
            </section>

            <section className="mt-10 grid gap-6 md:grid-cols-3">
                {highlights.map((highlight) => (
                    <Card key={highlight.title}>
                        <CardHeader>
                            <CardTitle>{highlight.title}</CardTitle>
                            <CardDescription>
                                {highlight.description}
                            </CardDescription>
                        </CardHeader>
                    </Card>
                ))}
            </section>
        </>
    );
}

Home.layout = (page: ReactNode) => <ShopLayout>{page}</ShopLayout>;
