import { Link, router, useForm } from '@inertiajs/react';
import { BookmarkPlus, Check, Heart, Star } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { useTranslations } from '@/hooks/use-translations';
import { cn } from '@/lib/utils';
import { login } from '@/routes';
import { store as storeCollection } from '@/routes/account/collections';
import {
    destroy as removeFromCollection,
    store as addToCollection,
} from '@/routes/account/collections/recipes';
import {
    destroy as unfavorite,
    store as favorite,
} from '@/routes/account/recipes/favorite';
import { store as rate } from '@/routes/account/recipes/rating';
import type { Rating, RecipeViewer } from '@/types';

type Props = {
    recipeId: number;
    rating: Rating | null;
    favoritesCount: number;
    viewer: RecipeViewer | null;
};

const visit = { preserveScroll: true, preserveState: true } as const;

/**
 * Rating, favorite and collections of the recipe page. Guests are invited
 * to sign in; nothing is decided on the client.
 */
export function RecipeActions({
    recipeId,
    rating,
    favoritesCount,
    viewer,
}: Props) {
    const { t } = useTranslations();
    const [hovered, setHovered] = useState<number | null>(null);
    const shown = hovered ?? viewer?.rating ?? 0;

    return (
        <div className="flex flex-wrap items-center gap-x-6 gap-y-3">
            <div className="flex items-center gap-3">
                {viewer?.canRate ? (
                    <div
                        role="radiogroup"
                        aria-label={t('community.rate')}
                        className="flex"
                        onMouseLeave={() => setHovered(null)}
                    >
                        {[1, 2, 3, 4, 5].map((value) => (
                            <button
                                key={value}
                                type="button"
                                role="radio"
                                aria-checked={viewer.rating === value}
                                aria-label={t('community.stars', {
                                    count: value,
                                })}
                                className="p-0.5 text-saffron transition-transform hover:scale-110"
                                onMouseEnter={() => setHovered(value)}
                                onFocus={() => setHovered(value)}
                                onBlur={() => setHovered(null)}
                                onClick={() =>
                                    router.visit(rate(recipeId), {
                                        ...visit,
                                        data: { value },
                                    })
                                }
                            >
                                <Star
                                    className={cn(
                                        'size-6',
                                        value <= shown
                                            ? 'fill-current'
                                            : 'text-foreground/25',
                                    )}
                                    aria-hidden="true"
                                />
                            </button>
                        ))}
                    </div>
                ) : (
                    <Star
                        className="size-5 fill-current text-saffron"
                        aria-hidden="true"
                    />
                )}
                <p className="text-sm text-muted-foreground">
                    {rating
                        ? t('community.rating_summary', {
                              average: rating.average.toLocaleString(
                                  undefined,
                                  {
                                      maximumFractionDigits: 1,
                                  },
                              ),
                              count: rating.count,
                          })
                        : t('community.no_rating')}
                    {!viewer && (
                        <>
                            {' · '}
                            <Link
                                href={login()}
                                className="font-medium text-paprika underline-offset-4 hover:underline"
                            >
                                {t('community.sign_in_to_rate')}
                            </Link>
                        </>
                    )}
                </p>
            </div>

            {viewer?.canInteract && (
                <div className="flex items-center gap-2">
                    <Button
                        type="button"
                        variant={viewer.isFavorite ? 'default' : 'outline'}
                        className="rounded-full"
                        aria-pressed={viewer.isFavorite}
                        onClick={() =>
                            router.visit(
                                viewer.isFavorite
                                    ? unfavorite(recipeId)
                                    : favorite(recipeId),
                                visit,
                            )
                        }
                    >
                        <Heart
                            className={cn(viewer.isFavorite && 'fill-current')}
                            aria-hidden="true"
                        />
                        {viewer.isFavorite
                            ? t('community.favorited')
                            : t('community.favorite')}
                        <span className="text-xs opacity-70">
                            {favoritesCount}
                        </span>
                    </Button>
                    <CollectionsMenu recipeId={recipeId} viewer={viewer} />
                </div>
            )}
        </div>
    );
}

function CollectionsMenu({
    recipeId,
    viewer,
}: {
    recipeId: number;
    viewer: RecipeViewer;
}) {
    const { t } = useTranslations();
    const form = useForm({ name: '', is_public: false, stay: true });

    const create = (event: FormEvent) => {
        event.preventDefault();
        form.submit(storeCollection(), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    type="button"
                    variant="outline"
                    className="rounded-full"
                >
                    <BookmarkPlus aria-hidden="true" />
                    {t('community.save_to_collection')}
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="w-64">
                <DropdownMenuLabel>{t('collections.title')}</DropdownMenuLabel>
                {viewer.collections.map((collection) => (
                    <DropdownMenuCheckboxItem
                        key={collection.id}
                        checked={collection.containsRecipe}
                        onSelect={(event) => event.preventDefault()}
                        onCheckedChange={(checked) =>
                            router.visit(
                                checked
                                    ? addToCollection({
                                          collection: collection.id,
                                          recipe: recipeId,
                                      })
                                    : removeFromCollection({
                                          collection: collection.id,
                                          recipe: recipeId,
                                      }),
                                visit,
                            )
                        }
                    >
                        {collection.name}
                    </DropdownMenuCheckboxItem>
                ))}
                {viewer.collections.length > 0 && <DropdownMenuSeparator />}
                <form onSubmit={create} className="flex gap-1.5 p-1.5">
                    <Input
                        value={form.data.name}
                        maxLength={80}
                        placeholder={t('collections.new_placeholder')}
                        aria-label={t('collections.new')}
                        onKeyDown={(event) => event.stopPropagation()}
                        onChange={(event) =>
                            form.setData('name', event.target.value)
                        }
                        className="h-8"
                    />
                    <Button
                        type="submit"
                        size="icon"
                        className="size-8 shrink-0"
                        disabled={form.processing || form.data.name.length < 2}
                        aria-label={t('collections.create')}
                    >
                        <Check aria-hidden="true" />
                    </Button>
                </form>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
