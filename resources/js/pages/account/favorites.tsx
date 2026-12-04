import { Head, setLayoutProps } from '@inertiajs/react';

import { RecipeGrid } from '@/components/recipe/recipe-grid';
import { PaginationNav } from '@/components/site/pagination-nav';
import { useTranslations } from '@/hooks/use-translations';
import { index } from '@/routes/account/favorites';
import type { Paginated, RecipeCard } from '@/types';

export default function Favorites({
    recipes,
}: {
    recipes: Paginated<RecipeCard>;
}) {
    const { t } = useTranslations();

    setLayoutProps({
        breadcrumbs: [{ title: t('favorites.title'), href: index() }],
    });

    return (
        <>
            <Head title={t('favorites.title')} />
            <div className="mx-auto w-full max-w-6xl space-y-8 p-4 md:p-8">
                <header className="space-y-1">
                    <h1 className="font-display text-3xl font-semibold tracking-tight">
                        {t('favorites.title')}
                    </h1>
                    <p className="text-muted-foreground">
                        {t('favorites.subtitle')}
                    </p>
                </header>
                <RecipeGrid recipes={recipes.data} />
                <PaginationNav page={recipes} />
            </div>
        </>
    );
}
