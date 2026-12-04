import { Link } from '@inertiajs/react';
import {
    ChefHat,
    Clock,
    Flame,
    Hourglass,
    Lightbulb,
    Sparkles,
    Timer,
    Users,
} from 'lucide-react';

import { RecipeActions } from '@/components/recipe/recipe-actions';
import { RecipeComments } from '@/components/recipe/recipe-comments';
import { IngredientList } from '@/components/recipe/ingredient-list';
import { RecipeImage } from '@/components/recipe/recipe-image';
import { Seo } from '@/components/site/seo';
import { SiteBreadcrumbs } from '@/components/site/site-breadcrumbs';
import { useTranslations } from '@/hooks/use-translations';
import { formatDuration } from '@/lib/format';
import type {
    Breadcrumb,
    RecipeComment,
    RecipeDetail,
    RecipeStatus,
    RecipeViewer,
    SeoMeta,
} from '@/types';

type Props = {
    recipe: RecipeDetail;
    breadcrumbs: Breadcrumb[];
    /** Present when an author or moderator previews an unpublished recipe. */
    preview?: { status: RecipeStatus };
    comments?: RecipeComment[];
    viewer?: RecipeViewer | null;
    seo: SeoMeta;
};

export default function RecipeShow({
    recipe,
    breadcrumbs,
    seo,
    preview,
    comments,
    viewer = null,
}: Props) {
    const { t, locale } = useTranslations();
    const cover =
        recipe.images.find((image) => image.isCover) ??
        recipe.images[0] ??
        null;
    const category = breadcrumbs.length > 3 ? breadcrumbs[2] : null;

    const facts = [
        { icon: Timer, label: t('recipe.prep'), value: recipe.prepMinutes },
        { icon: Flame, label: t('recipe.cook'), value: recipe.cookMinutes },
        { icon: Hourglass, label: t('recipe.rest'), value: recipe.restMinutes },
        { icon: Clock, label: t('recipe.total'), value: recipe.totalMinutes },
    ].filter((fact) => fact.value > 0);

    const publishedAt = recipe.publishedAt
        ? new Intl.DateTimeFormat(locale, { dateStyle: 'long' }).format(
              new Date(recipe.publishedAt),
          )
        : null;

    return (
        <>
            <Seo seo={seo} />

            {preview && (
                <p
                    role="status"
                    className="bg-saffron/30 px-4 py-2 text-center text-sm font-medium"
                >
                    {t('recipe.preview_banner', {
                        status: t(`recipe.status.${preview.status}`),
                    })}
                </p>
            )}

            <article>
                <div className="container-site pt-8">
                    <SiteBreadcrumbs items={breadcrumbs} />
                </div>

                <header className="container-site grid items-center gap-10 py-10 lg:grid-cols-[1fr_1.05fr] lg:gap-16">
                    <div className="order-2 space-y-6 lg:order-1">
                        {category && (
                            <p className="text-xs font-semibold tracking-[0.25em] text-paprika uppercase">
                                {category.name}
                            </p>
                        )}
                        <h1 className="font-display text-4xl leading-[1.08] font-semibold tracking-tight text-balance-pretty md:text-5xl xl:text-6xl">
                            {recipe.title}
                        </h1>
                        <p className="max-w-xl text-lg leading-relaxed text-muted-foreground">
                            {recipe.summary}
                        </p>
                        <p className="text-sm text-foreground/70">
                            {t('recipe.author')}{' '}
                            {recipe.author.url ? (
                                <Link
                                    href={recipe.author.url}
                                    className="font-medium text-foreground underline-offset-4 hover:underline"
                                >
                                    {recipe.author.name}
                                </Link>
                            ) : (
                                recipe.author.name
                            )}
                            {publishedAt && (
                                <>
                                    {' · '}
                                    <time
                                        dateTime={
                                            recipe.publishedAt ?? undefined
                                        }
                                    >
                                        {publishedAt}
                                    </time>
                                </>
                            )}
                            {recipe.rating && (
                                <>
                                    {' · '}
                                    {t('recipe.rating', {
                                        average:
                                            recipe.rating.average.toFixed(1),
                                        count: recipe.rating.count,
                                    })}
                                </>
                            )}
                        </p>

                        <div className="overflow-hidden rounded-2xl border border-border bg-card">
                            <dl className="-mr-px -mb-px grid grid-cols-2 sm:grid-cols-3">
                                {facts.map(({ icon: Icon, label, value }) => (
                                    <div
                                        key={label}
                                        className="border-r border-b border-border px-4 py-3"
                                    >
                                        <dt className="flex items-center gap-1.5 text-xs text-muted-foreground">
                                            <Icon
                                                className="size-3.5"
                                                aria-hidden="true"
                                            />
                                            {label}
                                        </dt>
                                        <dd className="mt-1 font-semibold">
                                            {formatDuration(value, t)}
                                        </dd>
                                    </div>
                                ))}
                                <div className="border-r border-b border-border px-4 py-3">
                                    <dt className="flex items-center gap-1.5 text-xs text-muted-foreground">
                                        <ChefHat
                                            className="size-3.5"
                                            aria-hidden="true"
                                        />
                                        {t('recipe.difficulty')}
                                    </dt>
                                    <dd className="mt-1 font-semibold">
                                        {t(
                                            `recipe.difficulty.${recipe.difficulty}`,
                                        )}
                                    </dd>
                                </div>
                                <div className="border-r border-b border-border px-4 py-3">
                                    <dt className="flex items-center gap-1.5 text-xs text-muted-foreground">
                                        <Users
                                            className="size-3.5"
                                            aria-hidden="true"
                                        />
                                        {t('recipe.servings')}
                                    </dt>
                                    <dd className="mt-1 font-semibold">
                                        {recipe.servings}
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        {!preview && (
                            <RecipeActions
                                recipeId={recipe.id}
                                rating={recipe.rating}
                                favoritesCount={recipe.favoritesCount}
                                viewer={viewer}
                            />
                        )}
                    </div>

                    <div className="order-1 aspect-[4/5] overflow-hidden rounded-[2rem] shadow-[0_30px_60px_-30px_rgb(60_30_10/0.45)] sm:aspect-[5/4] lg:order-2 lg:aspect-[4/5]">
                        <RecipeImage
                            image={cover}
                            title={recipe.title}
                            seed={recipe.id}
                            priority
                            sizes="(min-width: 1024px) 50vw, 100vw"
                        />
                    </div>
                </header>

                <div className="container-site grid gap-12 py-6 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:gap-16">
                    <aside className="lg:sticky lg:top-24 lg:self-start">
                        <IngredientList
                            ingredients={recipe.ingredients}
                            servings={recipe.servings}
                        />
                    </aside>

                    <div className="space-y-12">
                        {recipe.intro && (
                            <p className="text-lg leading-relaxed first-letter:float-left first-letter:mr-3 first-letter:font-display first-letter:text-7xl first-letter:leading-[0.8] first-letter:text-paprika">
                                {recipe.intro}
                            </p>
                        )}

                        <section aria-labelledby="steps-title">
                            <h2
                                id="steps-title"
                                className="mb-8 font-display text-3xl font-semibold"
                            >
                                {t('recipe.steps')}
                            </h2>
                            <ol className="space-y-8">
                                {recipe.steps.map((step, index) => (
                                    <li
                                        key={step.id}
                                        className="grid grid-cols-[3.5rem_1fr] gap-4"
                                    >
                                        <span
                                            className="font-display text-5xl leading-none font-semibold text-paprika/80"
                                            aria-hidden="true"
                                        >
                                            {index + 1}
                                        </span>
                                        <div className="space-y-2 border-b border-border pb-8">
                                            <h3 className="sr-only">
                                                {t('recipe.step', {
                                                    number: index + 1,
                                                })}
                                            </h3>
                                            <p className="text-[1.05rem] leading-relaxed">
                                                {step.instruction}
                                            </p>
                                            {step.durationMinutes && (
                                                <p className="inline-flex items-center gap-1.5 rounded-full bg-sage px-3 py-1 text-xs font-medium text-olive">
                                                    <Clock
                                                        className="size-3.5"
                                                        aria-hidden="true"
                                                    />
                                                    {formatDuration(
                                                        step.durationMinutes,
                                                        t,
                                                    )}
                                                </p>
                                            )}
                                        </div>
                                    </li>
                                ))}
                            </ol>
                        </section>

                        {recipe.tips && (
                            <aside className="rounded-3xl bg-saffron/25 p-7">
                                <h2 className="mb-3 flex items-center gap-2 font-display text-2xl font-semibold">
                                    <Lightbulb
                                        className="size-5 text-paprika"
                                        aria-hidden="true"
                                    />
                                    {t('recipe.tips')}
                                </h2>
                                <p className="leading-relaxed">{recipe.tips}</p>
                            </aside>
                        )}

                        {recipe.tags.length > 0 && (
                            <ul className="flex flex-wrap gap-2">
                                {recipe.tags.map((tag) => (
                                    <li
                                        key={tag.name}
                                        className="rounded-full border border-border px-3 py-1 text-sm text-foreground/80"
                                    >
                                        {tag.name}
                                    </li>
                                ))}
                            </ul>
                        )}

                        {recipe.source === 'ai' && (
                            <p className="flex items-center gap-2 text-sm text-muted-foreground">
                                <Sparkles
                                    className="size-4"
                                    aria-hidden="true"
                                />
                                {t('recipe.ai_assisted')}
                            </p>
                        )}
                    </div>
                </div>
                {comments && (
                    <div className="container-site max-w-3xl py-16">
                        <RecipeComments
                            recipeId={recipe.id}
                            comments={comments}
                            count={recipe.commentsCount}
                            viewer={viewer}
                        />
                    </div>
                )}
            </article>
        </>
    );
}
