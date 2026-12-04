import { RecipeGrid } from '@/components/recipe/recipe-grid';
import { PageIntro } from '@/components/site/page-intro';
import { Seo } from '@/components/site/seo';
import { useTranslations } from '@/hooks/use-translations';
import type { Breadcrumb, RecipeCard, SeoMeta } from '@/types';

type Props = {
    collection: { name: string; description: string | null };
    cook: { name: string; url: string };
    recipes: RecipeCard[];
    breadcrumbs: Breadcrumb[];
    seo: SeoMeta;
};

export default function CookCollection({
    collection,
    cook,
    recipes,
    breadcrumbs,
    seo,
}: Props) {
    const { t } = useTranslations();

    return (
        <>
            <Seo seo={seo} />
            <PageIntro
                eyebrow={t('collections.by', { name: cook.name })}
                title={collection.name}
                description={collection.description}
                breadcrumbs={breadcrumbs}
            />
            <section className="container-site">
                <RecipeGrid recipes={recipes} />
            </section>
        </>
    );
}
