import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { ArrowRight, BookMarked, ChefHat, Heart, Users } from 'lucide-react';

import { RecipeGrid } from '@/components/recipe/recipe-grid';
import { Button } from '@/components/ui/button';
import { useTranslations } from '@/hooks/use-translations';
import { dashboard } from '@/routes';
import { index as collections } from '@/routes/account/collections';
import { index as favorites } from '@/routes/account/favorites';
import { index as myRecipes } from '@/routes/account/recipes';
import type { RecipeCard } from '@/types';

type Props = {
    feed: RecipeCard[];
    stats: {
        recipes: number;
        favorites: number;
        collections: number;
        following: number;
        followers: number;
    };
    profileUrl: string | null;
};

export default function Dashboard({ feed, stats, profileUrl }: Props) {
    const { t } = useTranslations();

    setLayoutProps({
        breadcrumbs: [{ title: t('nav.dashboard'), href: dashboard() }],
    });

    const tiles = [
        {
            icon: ChefHat,
            label: t('account.recipes.title'),
            value: stats.recipes,
            href: myRecipes(),
        },
        {
            icon: Heart,
            label: t('favorites.title'),
            value: stats.favorites,
            href: favorites(),
        },
        {
            icon: BookMarked,
            label: t('collections.title'),
            value: stats.collections,
            href: collections(),
        },
        {
            icon: Users,
            label: t('cooks.followers'),
            value: stats.followers,
            href: null,
        },
    ];

    return (
        <>
            <Head title={t('nav.dashboard')} />
            <div className="mx-auto w-full max-w-6xl space-y-10 p-4 md:p-8">
                <header className="flex flex-wrap items-end justify-between gap-4">
                    <h1 className="font-display text-3xl font-semibold tracking-tight">
                        {t('dashboard.title')}
                    </h1>
                    {profileUrl && (
                        <Button asChild variant="outline">
                            <Link href={profileUrl}>
                                {t('dashboard.view_profile')}
                                <ArrowRight aria-hidden="true" />
                            </Link>
                        </Button>
                    )}
                </header>

                <dl className="grid grid-cols-2 gap-4 md:grid-cols-4">
                    {tiles.map(({ icon: Icon, label, value, href }) => {
                        const content = (
                            <>
                                <dt className="flex items-center gap-2 text-sm text-muted-foreground">
                                    <Icon
                                        className="size-4 text-paprika"
                                        aria-hidden="true"
                                    />
                                    {label}
                                </dt>
                                <dd className="mt-2 font-display text-3xl font-semibold">
                                    {value}
                                </dd>
                            </>
                        );

                        return href ? (
                            <Link
                                key={label}
                                href={href}
                                className="rounded-2xl border border-border bg-card p-5 transition-colors hover:border-paprika/50"
                            >
                                {content}
                            </Link>
                        ) : (
                            <div
                                key={label}
                                className="rounded-2xl border border-border bg-card p-5"
                            >
                                {content}
                            </div>
                        );
                    })}
                </dl>

                <section aria-labelledby="feed" className="space-y-6">
                    <div className="space-y-1">
                        <h2
                            id="feed"
                            className="font-display text-2xl font-semibold"
                        >
                            {t('dashboard.feed')}
                        </h2>
                        <p className="text-muted-foreground">
                            {stats.following > 0
                                ? t('dashboard.feed_help')
                                : t('dashboard.feed_empty')}
                        </p>
                    </div>
                    {feed.length > 0 && <RecipeGrid recipes={feed} />}
                </section>
            </div>
        </>
    );
}
