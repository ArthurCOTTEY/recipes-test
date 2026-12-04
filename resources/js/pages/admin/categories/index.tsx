import { Head, router, setLayoutProps } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';

import { CategoryForm } from '@/components/admin/category-form';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useTranslations } from '@/hooks/use-translations';
import { destroy, index } from '@/routes/admin/categories';
import type { AdminCategoryRow, LocaleOption } from '@/types';

export default function AdminCategories({
    categories,
    locales,
    defaultLocale,
}: {
    categories: AdminCategoryRow[];
    locales: LocaleOption[];
    defaultLocale: string;
}) {
    const { t, locale } = useTranslations();
    const [editing, setEditing] = useState<number | 'new' | null>(null);

    setLayoutProps({
        breadcrumbs: [{ title: t('admin.categories.title'), href: index() }],
    });

    const label = (category: AdminCategoryRow) =>
        category.translations[locale]?.name ??
        category.translations[defaultLocale]?.name ??
        Object.values(category.translations)[0]?.name ??
        `#${category.id}`;

    return (
        <>
            <Head title={t('admin.categories.title')} />
            <div className="mx-auto w-full max-w-5xl space-y-6 p-4 md:p-8">
                <header className="flex flex-wrap items-end justify-between gap-4">
                    <div className="space-y-1">
                        <h1 className="font-display text-3xl font-semibold tracking-tight">
                            {t('admin.categories.title')}
                        </h1>
                        <p className="text-muted-foreground">
                            {t('admin.categories.subtitle')}
                        </p>
                    </div>
                    {editing !== 'new' && (
                        <Button type="button" onClick={() => setEditing('new')}>
                            <Plus aria-hidden="true" />
                            {t('admin.categories.new')}
                        </Button>
                    )}
                </header>

                {editing === 'new' && (
                    <CategoryForm
                        locales={locales}
                        defaultLocale={defaultLocale}
                        onDone={() => setEditing(null)}
                    />
                )}

                {categories.length === 0 ? (
                    <p className="rounded-2xl border border-dashed border-border px-6 py-16 text-center text-muted-foreground">
                        {t('admin.categories.empty')}
                    </p>
                ) : (
                    <ul className="divide-y divide-border rounded-2xl border border-border bg-card">
                        {categories.map((category) => (
                            <li key={category.id} className="space-y-3 p-5">
                                <div className="flex flex-wrap items-center gap-3">
                                    <span className="w-8 text-sm text-muted-foreground tabular-nums">
                                        {category.position}
                                    </span>
                                    <span className="font-semibold">
                                        {label(category)}
                                    </span>
                                    <span className="text-sm text-muted-foreground">
                                        {t('admin.categories.recipes', {
                                            count: category.recipesCount,
                                        })}
                                    </span>
                                    <span className="flex flex-wrap gap-1">
                                        {locales.map((item) =>
                                            category.translations[item.code] ? (
                                                <Badge
                                                    key={item.code}
                                                    variant="outline"
                                                >
                                                    {item.code.toUpperCase()}
                                                </Badge>
                                            ) : (
                                                <Badge
                                                    key={item.code}
                                                    variant="secondary"
                                                    className="line-through opacity-60"
                                                    title={t(
                                                        'admin.missing_translation',
                                                    )}
                                                >
                                                    {item.code.toUpperCase()}
                                                </Badge>
                                            ),
                                        )}
                                    </span>
                                    <span className="ml-auto flex gap-1">
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="ghost"
                                            aria-expanded={
                                                editing === category.id
                                            }
                                            onClick={() =>
                                                setEditing(
                                                    editing === category.id
                                                        ? null
                                                        : category.id,
                                                )
                                            }
                                        >
                                            <Pencil aria-hidden="true" />
                                            {t('admin.edit')}
                                        </Button>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="ghost"
                                            disabled={category.recipesCount > 0}
                                            title={
                                                category.recipesCount > 0
                                                    ? t(
                                                          'admin.categories.in_use',
                                                      )
                                                    : undefined
                                            }
                                            onClick={() => {
                                                if (
                                                    window.confirm(
                                                        t(
                                                            'admin.delete_confirm',
                                                        ),
                                                    )
                                                ) {
                                                    router.visit(
                                                        destroy(category.id),
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    );
                                                }
                                            }}
                                        >
                                            <Trash2 aria-hidden="true" />
                                            <span className="sr-only">
                                                {t('admin.delete')}
                                            </span>
                                        </Button>
                                    </span>
                                </div>
                                {editing === category.id && (
                                    <CategoryForm
                                        category={category}
                                        locales={locales}
                                        defaultLocale={defaultLocale}
                                        onDone={() => setEditing(null)}
                                    />
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}
