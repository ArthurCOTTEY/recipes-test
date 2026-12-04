import { router } from '@inertiajs/react';
import { Search as SearchIcon, X } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';

import { RecipeGrid } from '@/components/recipe/recipe-grid';
import { PageIntro } from '@/components/site/page-intro';
import { PaginationNav } from '@/components/site/pagination-nav';
import { Seo } from '@/components/site/seo';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslations } from '@/hooks/use-translations';
import { selectClassName } from '@/lib/form-styles';
import type { Breadcrumb, Paginated, RecipeCard, SeoMeta } from '@/types';

type Filters = {
    q: string;
    category: string | null;
    tag: string | null;
    difficulty: string | null;
    time: number | null;
    sort: string;
};

type Option = { value: string; label: string };

type Props = {
    filters: Filters;
    options: {
        categories: Option[];
        tags: Option[];
        difficulties: string[];
        times: number[];
        sorts: string[];
    };
    action: string;
    recipes: Paginated<RecipeCard>;
    breadcrumbs: Breadcrumb[];
    seo: SeoMeta;
};

export default function Search({
    filters,
    options,
    action,
    recipes,
    breadcrumbs,
    seo,
}: Props) {
    const { t } = useTranslations();
    const [query, setQuery] = useState(filters.q);

    const visit = (changes: Partial<Filters>) => {
        const next = { ...filters, q: query, ...changes };
        const params = Object.fromEntries(
            Object.entries(next).filter(
                ([key, value]) =>
                    value !== null &&
                    value !== '' &&
                    !(
                        key === 'sort' &&
                        value === (next.q ? 'relevance' : 'recent')
                    ),
            ),
        );

        router.get(action, params, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const onSubmit = (event: FormEvent) => {
        event.preventDefault();
        visit({});
    };

    const hasFilters = Boolean(
        filters.q ||
        filters.category ||
        filters.tag ||
        filters.difficulty ||
        filters.time,
    );

    const selects = [
        {
            key: 'category' as const,
            label: t('search.filters.category'),
            empty: t('search.filters.any_category'),
            items: options.categories,
        },
        {
            key: 'tag' as const,
            label: t('search.filters.tag'),
            empty: t('search.filters.any_tag'),
            items: options.tags,
        },
        {
            key: 'difficulty' as const,
            label: t('search.filters.difficulty'),
            empty: t('search.filters.any_difficulty'),
            items: options.difficulties.map((value) => ({
                value,
                label: t(`recipe.difficulty.${value}`),
            })),
        },
        {
            key: 'time' as const,
            label: t('search.filters.time'),
            empty: t('search.filters.any_time'),
            items: options.times.map((value) => ({
                value: String(value),
                label: t('search.filters.max_minutes', {
                    minutes: String(value),
                }),
            })),
        },
    ];

    return (
        <>
            <Seo seo={seo} />
            <PageIntro
                eyebrow={t('search.eyebrow')}
                title={
                    filters.q
                        ? t('search.results_for', { query: filters.q })
                        : t('search.title')
                }
                description={t('search.description')}
                breadcrumbs={breadcrumbs}
            />

            <section className="container-site space-y-8">
                <form
                    role="search"
                    action={action}
                    method="get"
                    onSubmit={onSubmit}
                    className="space-y-4 rounded-2xl border border-border bg-card p-4 md:p-6"
                >
                    <div className="flex gap-2">
                        <Label htmlFor="search-query" className="sr-only">
                            {t('search.label')}
                        </Label>
                        <Input
                            id="search-query"
                            name="q"
                            type="search"
                            value={query}
                            maxLength={100}
                            placeholder={t('search.placeholder')}
                            onChange={(event) => setQuery(event.target.value)}
                            className="h-11 text-base"
                        />
                        <Button
                            type="submit"
                            className="h-11 rounded-full px-5"
                        >
                            <SearchIcon aria-hidden="true" />
                            <span className="hidden sm:inline">
                                {t('search.submit')}
                            </span>
                        </Button>
                    </div>

                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                        {selects.map((select) => (
                            <div key={select.key} className="grid gap-1.5">
                                <Label htmlFor={`filter-${select.key}`}>
                                    {select.label}
                                </Label>
                                <select
                                    id={`filter-${select.key}`}
                                    name={select.key}
                                    className={selectClassName}
                                    value={
                                        filters[select.key] === null
                                            ? ''
                                            : String(filters[select.key])
                                    }
                                    onChange={(event) =>
                                        visit({
                                            [select.key]:
                                                event.target.value || null,
                                        })
                                    }
                                >
                                    <option value="">{select.empty}</option>
                                    {select.items.map((item) => (
                                        <option
                                            key={item.value}
                                            value={item.value}
                                        >
                                            {item.label}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        ))}
                        <div className="grid gap-1.5">
                            <Label htmlFor="filter-sort">
                                {t('search.sort.label')}
                            </Label>
                            <select
                                id="filter-sort"
                                name="sort"
                                className={selectClassName}
                                value={filters.sort}
                                onChange={(event) =>
                                    visit({ sort: event.target.value })
                                }
                            >
                                {options.sorts
                                    .filter(
                                        (sort) =>
                                            sort !== 'relevance' || filters.q,
                                    )
                                    .map((sort) => (
                                        <option key={sort} value={sort}>
                                            {t(`search.sort.${sort}`)}
                                        </option>
                                    ))}
                            </select>
                        </div>
                    </div>

                    {hasFilters && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            onClick={() => {
                                setQuery('');
                                router.get(action);
                            }}
                        >
                            <X aria-hidden="true" />
                            {t('search.reset')}
                        </Button>
                    )}
                </form>

                <p className="text-sm text-muted-foreground" aria-live="polite">
                    {t('search.count', { count: String(recipes.meta.total) })}
                </p>

                {recipes.data.length > 0 ? (
                    <>
                        <RecipeGrid recipes={recipes.data} />
                        <PaginationNav page={recipes} />
                    </>
                ) : (
                    <p className="rounded-2xl border border-dashed border-border px-6 py-16 text-center text-muted-foreground">
                        {t('search.empty')}
                    </p>
                )}
            </section>
        </>
    );
}
