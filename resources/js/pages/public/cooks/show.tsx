import { Link, router } from '@inertiajs/react';
import { BookMarked, UserCheck, UserPlus } from 'lucide-react';

import { RecipeGrid } from '@/components/recipe/recipe-grid';
import { PageIntro } from '@/components/site/page-intro';
import { PaginationNav } from '@/components/site/pagination-nav';
import { Seo } from '@/components/site/seo';
import { Button } from '@/components/ui/button';
import { useTranslations } from '@/hooks/use-translations';
import { login } from '@/routes';
import {
    destroy as unfollow,
    store as follow,
} from '@/routes/account/cooks/follow';
import type {
    Breadcrumb,
    CookCollectionSummary,
    CookProfile,
    Paginated,
    RecipeCard,
    SeoMeta,
} from '@/types';

type Props = {
    cook: CookProfile;
    viewer: { isSelf: boolean; isFollowing: boolean } | null;
    recipes: Paginated<RecipeCard>;
    collections: CookCollectionSummary[];
    breadcrumbs: Breadcrumb[];
    seo: SeoMeta;
};

export default function CookShow({
    cook,
    viewer,
    recipes,
    collections,
    breadcrumbs,
    seo,
}: Props) {
    const { t, locale } = useTranslations();
    const memberSince = cook.memberSince
        ? new Intl.DateTimeFormat(locale, {
              month: 'long',
              year: 'numeric',
          }).format(new Date(cook.memberSince))
        : null;

    const stats = [
        { label: t('cooks.recipes'), value: cook.recipesCount },
        { label: t('cooks.followers'), value: cook.followersCount },
        { label: t('cooks.following'), value: cook.followingCount },
    ];

    return (
        <>
            <Seo seo={seo} />
            <PageIntro
                eyebrow={t('cooks.eyebrow')}
                title={cook.name}
                description={cook.bio}
                breadcrumbs={breadcrumbs}
            >
                <div className="flex flex-wrap items-center gap-6">
                    <dl className="flex gap-6">
                        {stats.map((stat) => (
                            <div key={stat.label}>
                                <dt className="text-xs text-muted-foreground">
                                    {stat.label}
                                </dt>
                                <dd className="font-display text-2xl font-semibold">
                                    {stat.value}
                                </dd>
                            </div>
                        ))}
                    </dl>
                    {viewer && !viewer.isSelf && (
                        <Button
                            type="button"
                            variant={viewer.isFollowing ? 'outline' : 'default'}
                            className="rounded-full"
                            onClick={() =>
                                router.visit(
                                    viewer.isFollowing
                                        ? unfollow(cook.username)
                                        : follow(cook.username),
                                    { preserveScroll: true },
                                )
                            }
                        >
                            {viewer.isFollowing ? (
                                <UserCheck aria-hidden="true" />
                            ) : (
                                <UserPlus aria-hidden="true" />
                            )}
                            {viewer.isFollowing
                                ? t('cooks.unfollow')
                                : t('cooks.follow')}
                        </Button>
                    )}
                    {!viewer && (
                        <Button
                            asChild
                            variant="outline"
                            className="rounded-full"
                        >
                            <Link href={login()}>
                                <UserPlus aria-hidden="true" />
                                {t('cooks.follow')}
                            </Link>
                        </Button>
                    )}
                    {memberSince && (
                        <p className="text-sm text-muted-foreground">
                            {t('cooks.member_since', { date: memberSince })}
                        </p>
                    )}
                </div>
            </PageIntro>

            {collections.length > 0 && (
                <section
                    className="container-site pb-12"
                    aria-labelledby="collections"
                >
                    <h2
                        id="collections"
                        className="mb-6 font-display text-2xl font-semibold"
                    >
                        {t('collections.title')}
                    </h2>
                    <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {collections.map((collection) => (
                            <li key={collection.id}>
                                <Link
                                    href={collection.url ?? '#'}
                                    className="flex h-full flex-col gap-2 rounded-2xl border border-border bg-card p-5 transition-colors hover:border-paprika/50"
                                >
                                    <span className="flex items-center gap-2 font-semibold">
                                        <BookMarked
                                            className="size-4 text-paprika"
                                            aria-hidden="true"
                                        />
                                        {collection.name}
                                    </span>
                                    {collection.description && (
                                        <span className="line-clamp-2 text-sm text-muted-foreground">
                                            {collection.description}
                                        </span>
                                    )}
                                    <span className="mt-auto text-xs text-muted-foreground">
                                        {t('collections.count', {
                                            count: collection.recipesCount,
                                        })}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                </section>
            )}

            <section className="container-site" aria-labelledby="cook-recipes">
                <h2
                    id="cook-recipes"
                    className="mb-6 font-display text-2xl font-semibold"
                >
                    {t('cooks.recipes_by', { name: cook.name })}
                </h2>
                <RecipeGrid recipes={recipes.data} />
                <PaginationNav page={recipes} />
            </section>
        </>
    );
}
