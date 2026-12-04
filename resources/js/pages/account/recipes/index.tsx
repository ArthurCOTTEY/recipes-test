import { Head, Link, router, setLayoutProps } from '@inertiajs/react';
import { Eye, PenLine, Plus, Send, Trash2 } from 'lucide-react';

import { RecipeStatusBadge } from '@/components/account/recipe-status-badge';
import { PaginationNav } from '@/components/site/pagination-nav';
import { Button } from '@/components/ui/button';
import { useTranslations } from '@/hooks/use-translations';
import {
    create,
    destroy,
    edit,
    index,
    preview,
    submit,
} from '@/routes/account/recipes';
import type { AccountRecipeRow, Paginated } from '@/types';

export default function AccountRecipes({
    recipes,
}: {
    recipes: Paginated<AccountRecipeRow>;
}) {
    const { t, locale } = useTranslations();

    setLayoutProps({
        breadcrumbs: [{ title: t('account.recipes.title'), href: index() }],
    });

    const dateFormatter = new Intl.DateTimeFormat(locale, {
        dateStyle: 'medium',
    });

    return (
        <>
            <Head title={t('account.recipes.title')} />

            <div className="mx-auto w-full max-w-5xl space-y-8 p-4 md:p-8">
                <header className="flex flex-wrap items-end justify-between gap-4">
                    <div className="space-y-1">
                        <h1 className="font-display text-3xl font-semibold tracking-tight">
                            {t('account.recipes.title')}
                        </h1>
                        <p className="text-muted-foreground">
                            {t('account.recipes.subtitle')}
                        </p>
                    </div>
                    <Button asChild>
                        <Link href={create()}>
                            <Plus aria-hidden="true" />
                            {t('account.recipes.new')}
                        </Link>
                    </Button>
                </header>

                {recipes.data.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-border px-6 py-16 text-center">
                        <p className="font-display text-xl font-semibold">
                            {t('account.recipes.empty_title')}
                        </p>
                        <p className="mt-2 text-muted-foreground">
                            {t('account.recipes.empty_text')}
                        </p>
                    </div>
                ) : (
                    <ul className="divide-y divide-border rounded-2xl border border-border bg-card">
                        {recipes.data.map((recipe) => (
                            <li
                                key={recipe.id}
                                className="flex flex-wrap items-center justify-between gap-4 p-5"
                            >
                                <div className="min-w-0 space-y-1.5">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <h2 className="font-semibold">
                                            {recipe.title ??
                                                t('account.recipes.untitled')}
                                        </h2>
                                        <RecipeStatusBadge
                                            status={recipe.status}
                                        />
                                    </div>
                                    <p className="text-sm text-muted-foreground">
                                        {recipe.locales
                                            .map((code) => code.toUpperCase())
                                            .join(' · ')}
                                        {recipe.updatedAt &&
                                            ` — ${t('account.recipes.updated', { date: dateFormatter.format(new Date(recipe.updatedAt)) })}`}
                                    </p>
                                    {recipe.status === 'rejected' &&
                                        recipe.rejectionReason && (
                                            <p className="text-sm text-paprika">
                                                {t(
                                                    'account.recipes.rejection',
                                                    {
                                                        reason: recipe.rejectionReason,
                                                    },
                                                )}
                                            </p>
                                        )}
                                </div>
                                <div className="flex flex-wrap gap-2">
                                    {recipe.publicUrl ? (
                                        <Button
                                            asChild
                                            variant="ghost"
                                            size="sm"
                                        >
                                            <a href={recipe.publicUrl}>
                                                <Eye aria-hidden="true" />
                                                {t('account.recipes.view')}
                                            </a>
                                        </Button>
                                    ) : (
                                        <Button
                                            asChild
                                            variant="ghost"
                                            size="sm"
                                        >
                                            <a href={preview.url(recipe.id)}>
                                                <Eye aria-hidden="true" />
                                                {t('account.recipes.preview')}
                                            </a>
                                        </Button>
                                    )}
                                    {recipe.can.update && (
                                        <Button
                                            asChild
                                            variant="outline"
                                            size="sm"
                                        >
                                            <Link href={edit(recipe.id)}>
                                                <PenLine aria-hidden="true" />
                                                {t('account.recipes.edit')}
                                            </Link>
                                        </Button>
                                    )}
                                    {recipe.can.submit && (
                                        <Button
                                            size="sm"
                                            onClick={() =>
                                                router.visit(
                                                    submit(recipe.id),
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            <Send aria-hidden="true" />
                                            {t('account.recipes.submit')}
                                        </Button>
                                    )}
                                    {recipe.can.delete && (
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            aria-label={t(
                                                'account.recipes.delete',
                                            )}
                                            onClick={() => {
                                                if (
                                                    window.confirm(
                                                        t(
                                                            'account.recipes.delete_confirm',
                                                        ),
                                                    )
                                                ) {
                                                    router.visit(
                                                        destroy(recipe.id),
                                                    );
                                                }
                                            }}
                                        >
                                            <Trash2 aria-hidden="true" />
                                        </Button>
                                    )}
                                </div>
                            </li>
                        ))}
                    </ul>
                )}

                <PaginationNav page={recipes} />
            </div>
        </>
    );
}
