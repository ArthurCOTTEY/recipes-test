import { Link } from '@inertiajs/react';
import { Clock, Star } from 'lucide-react';

import { RecipeImage } from '@/components/recipe/recipe-image';
import { useTranslations } from '@/hooks/use-translations';
import { formatDuration } from '@/lib/format';
import type { RecipeCard as RecipeCardType } from '@/types';

export function RecipeCard({
    recipe,
    priority = false,
}: {
    recipe: RecipeCardType;
    priority?: boolean;
}) {
    const { t } = useTranslations();

    return (
        <article className="group relative flex flex-col">
            <div className="aspect-[4/5] overflow-hidden rounded-2xl bg-muted">
                <RecipeImage
                    image={recipe.image}
                    title={recipe.title}
                    seed={recipe.id}
                    priority={priority}
                    sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw"
                    className="transition-transform duration-500 ease-out group-hover:scale-[1.03]"
                />
            </div>
            <div className="mt-4 flex flex-1 flex-col gap-2">
                {recipe.category && (
                    <p className="text-xs font-semibold tracking-[0.18em] text-paprika uppercase">
                        {recipe.category}
                    </p>
                )}
                <h3 className="font-display text-2xl leading-tight font-semibold">
                    <Link
                        href={recipe.url}
                        className="after:absolute after:inset-0 after:rounded-2xl focus-visible:outline-none after:focus-visible:ring-2 after:focus-visible:ring-ring"
                    >
                        {recipe.title}
                    </Link>
                </h3>
                <p className="line-clamp-2 text-sm leading-relaxed text-muted-foreground">
                    {recipe.summary}
                </p>
                <div className="mt-auto flex items-center gap-4 pt-1 text-xs font-medium text-foreground/70">
                    <span className="inline-flex items-center gap-1.5">
                        <Clock className="size-3.5" aria-hidden="true" />
                        {formatDuration(recipe.totalMinutes, t)}
                    </span>
                    <span>{t(`recipe.difficulty.${recipe.difficulty}`)}</span>
                    {recipe.rating && (
                        <span className="inline-flex items-center gap-1">
                            <Star
                                className="size-3.5 fill-saffron text-saffron"
                                aria-hidden="true"
                            />
                            {recipe.rating.average.toFixed(1)}
                        </span>
                    )}
                </div>
            </div>
        </article>
    );
}
