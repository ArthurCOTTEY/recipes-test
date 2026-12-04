import { RecipeCard } from '@/components/recipe/recipe-card';
import { useTranslations } from '@/hooks/use-translations';
import type { RecipeCard as RecipeCardType } from '@/types';

export function RecipeGrid({ recipes }: { recipes: RecipeCardType[] }) {
    const { t } = useTranslations();

    if (recipes.length === 0) {
        return (
            <p className="rounded-2xl border border-dashed border-border px-6 py-16 text-center text-muted-foreground">
                {t('recipes.empty')}
            </p>
        );
    }

    return (
        <div className="grid gap-x-6 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
            {recipes.map((recipe, index) => (
                <RecipeCard
                    key={recipe.id}
                    recipe={recipe}
                    priority={index < 3}
                />
            ))}
        </div>
    );
}
