import { Link } from '@inertiajs/react';
import { ArrowUpRight } from 'lucide-react';

import { PageIntro } from '@/components/site/page-intro';
import { Seo } from '@/components/site/seo';
import { useTranslations } from '@/hooks/use-translations';
import type { Breadcrumb, SeoMeta } from '@/types';

type CategoryItem = {
    id: number;
    name: string;
    description: string | null;
    url: string;
    recipesCount: number;
};

type Props = {
    categories: CategoryItem[];
    breadcrumbs: Breadcrumb[];
    seo: SeoMeta;
};

const TONES = [
    'bg-paprika text-cream',
    'bg-olive text-cream',
    'bg-saffron text-ink',
    'bg-plum text-cream',
    'bg-parchment text-ink',
];

export default function CategoriesIndex({
    categories,
    breadcrumbs,
    seo,
}: Props) {
    const { t } = useTranslations();

    return (
        <>
            <Seo seo={seo} />
            <PageIntro
                title={t('categories.index.title')}
                description={t('categories.index.description')}
                breadcrumbs={breadcrumbs}
            />
            <section className="container-site grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                {categories.map((category, index) => (
                    <Link
                        key={category.id}
                        href={category.url}
                        className={`group relative flex min-h-56 flex-col justify-between overflow-hidden rounded-3xl p-7 transition-transform hover:-translate-y-1 ${TONES[index % TONES.length]}`}
                    >
                        <div
                            className="absolute inset-0 grain opacity-30"
                            aria-hidden="true"
                        />
                        <ArrowUpRight
                            className="relative ml-auto size-6 opacity-70 transition-opacity group-hover:opacity-100"
                            aria-hidden="true"
                        />
                        <div className="relative space-y-2">
                            <h2 className="font-display text-3xl font-semibold">
                                {category.name}
                            </h2>
                            {category.description && (
                                <p className="line-clamp-2 text-sm opacity-85">
                                    {category.description}
                                </p>
                            )}
                            <p className="text-xs font-semibold tracking-[0.18em] uppercase opacity-80">
                                {t('categories.recipes_count', {
                                    count: category.recipesCount,
                                })}
                            </p>
                        </div>
                    </Link>
                ))}
            </section>
        </>
    );
}
