import { RecipeGrid } from '@/components/recipe/recipe-grid';
import { PageIntro } from '@/components/site/page-intro';
import { PaginationNav } from '@/components/site/pagination-nav';
import { Seo } from '@/components/site/seo';
import { useTranslations } from '@/hooks/use-translations';
import type { Breadcrumb, Paginated, RecipeCard, SeoMeta } from '@/types';

type Props = {
    recipes: Paginated<RecipeCard>;
    breadcrumbs: Breadcrumb[];
    seo: SeoMeta;
};

export default function RecipesIndex({ recipes, breadcrumbs, seo }: Props) {
    const { t } = useTranslations();

    return (
        <>
            <Seo seo={seo} />
            <PageIntro
                eyebrow={t('recipes.index.eyebrow')}
                title={t('recipes.index.title')}
                description={t('recipes.index.description')}
                breadcrumbs={breadcrumbs}
            />
            <section className="container-site">
                <RecipeGrid recipes={recipes.data} />
                <PaginationNav page={recipes} />
            </section>
        </>
    );
}
