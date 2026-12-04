import { Form, Head, router, setLayoutProps } from '@inertiajs/react';
import { Pencil, Plus, Search, Trash2 } from 'lucide-react';
import { useState } from 'react';

import { IngredientForm } from '@/components/admin/ingredient-form';
import { PaginationNav } from '@/components/site/pagination-nav';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useTranslations } from '@/hooks/use-translations';
import { selectClassName } from '@/lib/form-styles';
import { cn } from '@/lib/utils';
import { destroy, index } from '@/routes/admin/ingredients';
import type { AdminIngredientRow, LocaleOption, Paginated } from '@/types';

type Filters = { q: string; missing: string | null };

export default function AdminIngredients({
    ingredients,
    filters,
    locales,
    units,
}: {
    ingredients: Paginated<AdminIngredientRow>;
    filters: Filters;
    locales: LocaleOption[];
    units: { value: string; label: string }[];
}) {
    const { t, locale } = useTranslations();
    const [editing, setEditing] = useState<number | 'new' | null>(null);

    setLayoutProps({
        breadcrumbs: [{ title: t('admin.ingredients.title'), href: index() }],
    });

    const label = (ingredient: AdminIngredientRow) =>
        ingredient.translations[locale]?.name ??
        Object.values(ingredient.translations)[0]?.name ??
        `#${ingredient.id}`;

    return (
        <>
            <Head title={t('admin.ingredients.title')} />
            <div className="mx-auto w-full max-w-5xl space-y-6 p-4 md:p-8">
                <header className="flex flex-wrap items-end justify-between gap-4">
                    <div className="space-y-1">
                        <h1 className="font-display text-3xl font-semibold tracking-tight">
                            {t('admin.ingredients.title')}
                        </h1>
                        <p className="text-muted-foreground">
                            {t('admin.ingredients.subtitle')}
                        </p>
                    </div>
                    {editing !== 'new' && (
                        <Button type="button" onClick={() => setEditing('new')}>
                            <Plus aria-hidden="true" />
                            {t('admin.ingredients.new')}
                        </Button>
                    )}
                </header>

                {editing === 'new' && (
                    <IngredientForm
                        locales={locales}
                        units={units}
                        onDone={() => setEditing(null)}
                    />
                )}

                <div className="flex flex-wrap items-center gap-2">
                    <Form
                        action={index()}
                        transform={(data) => ({
                            ...(filters.missing
                                ? { missing: filters.missing }
                                : {}),
                            ...data,
                        })}
                        className="flex flex-1 gap-2"
                        role="search"
                    >
                        <Input
                            type="search"
                            name="q"
                            defaultValue={filters.q}
                            placeholder={t('admin.ingredients.search')}
                            aria-label={t('admin.ingredients.search')}
                            className="min-w-48 flex-1"
                        />
                        <Button type="submit" variant="outline">
                            <Search aria-hidden="true" />
                            <span className="sr-only">
                                {t('search.submit')}
                            </span>
                        </Button>
                    </Form>
                    <select
                        aria-label={t('admin.ingredients.missing')}
                        className={cn(selectClassName, 'w-auto')}
                        value={filters.missing ?? ''}
                        onChange={(event) =>
                            router.visit(
                                index({
                                    query: {
                                        ...(filters.q ? { q: filters.q } : {}),
                                        ...(event.target.value
                                            ? { missing: event.target.value }
                                            : {}),
                                    },
                                }),
                            )
                        }
                    >
                        <option value="">{t('admin.ingredients.all')}</option>
                        {locales.map((item) => (
                            <option key={item.code} value={item.code}>
                                {t('admin.ingredients.missing_in', {
                                    language: item.native,
                                })}
                            </option>
                        ))}
                    </select>
                </div>

                {ingredients.data.length === 0 ? (
                    <p className="rounded-2xl border border-dashed border-border px-6 py-16 text-center text-muted-foreground">
                        {t('admin.ingredients.empty')}
                    </p>
                ) : (
                    <ul className="divide-y divide-border rounded-2xl border border-border bg-card">
                        {ingredients.data.map((ingredient) => (
                            <li key={ingredient.id} className="space-y-3 p-4">
                                <div className="flex flex-wrap items-center gap-3">
                                    <span className="font-semibold">
                                        {label(ingredient)}
                                    </span>
                                    <span className="text-sm text-muted-foreground">
                                        {t('admin.ingredients.usage', {
                                            count: ingredient.usageCount,
                                        })}
                                    </span>
                                    <span className="flex flex-wrap gap-1">
                                        {locales.map((item) => (
                                            <Badge
                                                key={item.code}
                                                variant={
                                                    ingredient.translations[
                                                        item.code
                                                    ]
                                                        ? 'outline'
                                                        : 'secondary'
                                                }
                                                className={cn(
                                                    !ingredient.translations[
                                                        item.code
                                                    ] &&
                                                        'line-through opacity-60',
                                                )}
                                                title={
                                                    ingredient.translations[
                                                        item.code
                                                    ]?.name ??
                                                    t(
                                                        'admin.missing_translation',
                                                    )
                                                }
                                            >
                                                {item.code.toUpperCase()}
                                            </Badge>
                                        ))}
                                    </span>
                                    <span className="ml-auto flex gap-1">
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="ghost"
                                            aria-expanded={
                                                editing === ingredient.id
                                            }
                                            onClick={() =>
                                                setEditing(
                                                    editing === ingredient.id
                                                        ? null
                                                        : ingredient.id,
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
                                            disabled={ingredient.usageCount > 0}
                                            title={
                                                ingredient.usageCount > 0
                                                    ? t(
                                                          'admin.ingredients.in_use',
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
                                                        destroy(ingredient.id),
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
                                {editing === ingredient.id && (
                                    <IngredientForm
                                        ingredient={ingredient}
                                        locales={locales}
                                        units={units}
                                        onDone={() => setEditing(null)}
                                    />
                                )}
                            </li>
                        ))}
                    </ul>
                )}
                <PaginationNav page={ingredients} />
            </div>
        </>
    );
}
