import { RecipeGrid } from '@/components/recipe/recipe-grid';
import { PageIntro } from '@/components/site/page-intro';
import { PaginationNav } from '@/components/site/pagination-nav';
import { Seo } from '@/components/site/seo';
import { useTranslations } from '@/hooks/use-translations';
import type { Breadcrumb, Paginated, RecipeCard, SeoMeta } from '@/types';

type Props = {
    category: { name: string; description: string | null };
    recipes: Paginated<RecipeCard>;
    breadcrumbs: Breadcrumb[];
    seo: SeoMeta;
};

export default function CategoryShow({
    category,
    recipes,
    breadcrumbs,
    seo,
}: Props) {
    const { t } = useTranslations();

    return (
        <>
            <Seo seo={seo} />
            <PageIntro
                eyebrow={t('nav.categories')}
                title={category.name}
                description={category.description}
                breadcrumbs={breadcrumbs}
            />
            <section className="container-site">
                <RecipeGrid recipes={recipes.data} />
                <PaginationNav page={recipes} />
            </section>
        </>
    );
}
