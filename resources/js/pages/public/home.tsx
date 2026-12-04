import { Link, usePage } from '@inertiajs/react';
import { ArrowRight, BookOpenCheck, Languages, UsersRound } from 'lucide-react';

import { RecipeGrid } from '@/components/recipe/recipe-grid';
import { BrandMark } from '@/components/site/brand-mark';
import { Seo } from '@/components/site/seo';
import { Button } from '@/components/ui/button';
import { useTranslations } from '@/hooks/use-translations';
import { register } from '@/routes';
import type { RecipeCard, SeoMeta } from '@/types';

type HomeProps = {
    seo: SeoMeta;
    latestRecipes: RecipeCard[];
};

export default function Home({ seo, latestRecipes }: HomeProps) {
    const { siteLinks } = usePage().props;
    const { t } = useTranslations();

    const values = [
        { icon: BookOpenCheck, key: 'tested' },
        { icon: Languages, key: 'languages' },
        { icon: UsersRound, key: 'community' },
    ] as const;

    return (
        <>
            <Seo seo={seo} />

            <section className="relative overflow-hidden">
                <div
                    className="absolute inset-0 grain opacity-60"
                    aria-hidden="true"
                />
                <div className="relative container-site grid items-center gap-12 py-16 md:py-24 lg:grid-cols-[1.15fr_1fr]">
                    <div className="space-y-7">
                        <p className="text-xs font-semibold tracking-[0.25em] text-paprika uppercase">
                            {t('home.hero.eyebrow')}
                        </p>
                        <h1 className="font-display text-5xl leading-[0.95] font-semibold tracking-tight text-balance-pretty sm:text-6xl lg:text-7xl">
                            {t('home.hero.title')}
                        </h1>
                        <p className="max-w-xl text-lg leading-relaxed text-muted-foreground">
                            {t('home.hero.subtitle')}
                        </p>
                        <div className="flex flex-wrap gap-3">
                            {siteLinks.recipes && (
                                <Button
                                    asChild
                                    size="lg"
                                    className="rounded-full px-6"
                                >
                                    <Link href={siteLinks.recipes}>
                                        {t('home.hero.cta_primary')}
                                        <ArrowRight aria-hidden="true" />
                                    </Link>
                                </Button>
                            )}
                            <Button
                                asChild
                                size="lg"
                                variant="outline"
                                className="rounded-full border-foreground/20 bg-transparent px-6"
                            >
                                <Link href={register()}>
                                    {t('home.hero.cta_secondary')}
                                </Link>
                            </Button>
                        </div>
                    </div>

                    <div
                        className="relative mx-auto aspect-square w-full max-w-md"
                        aria-hidden="true"
                    >
                        <div className="absolute inset-[8%] rounded-full bg-saffron/70" />
                        <div className="absolute inset-[18%] rounded-full bg-paprika" />
                        <div className="absolute inset-[30%] rounded-full border-[10px] border-cream/80" />
                        <div className="absolute -top-2 right-6 size-24 rounded-full bg-olive/90" />
                        <div className="absolute bottom-6 left-0 size-16 rounded-full bg-plum/80" />
                        <BrandMark className="absolute inset-[38%] text-cream" />
                    </div>
                </div>
            </section>

            {latestRecipes.length > 0 && (
                <section
                    className="container-site py-16"
                    aria-labelledby="latest-recipes"
                >
                    <div className="mb-10 flex flex-wrap items-end justify-between gap-4">
                        <div className="space-y-2">
                            <h2
                                id="latest-recipes"
                                className="font-display text-4xl font-semibold tracking-tight"
                            >
                                {t('home.latest.title')}
                            </h2>
                            <p className="text-muted-foreground">
                                {t('home.latest.subtitle')}
                            </p>
                        </div>
                        {siteLinks.recipes && (
                            <Link
                                href={siteLinks.recipes}
                                className="inline-flex items-center gap-1.5 font-semibold text-paprika hover:underline"
                            >
                                {t('home.latest.all')}
                                <ArrowRight
                                    className="size-4"
                                    aria-hidden="true"
                                />
                            </Link>
                        )}
                    </div>
                    <RecipeGrid recipes={latestRecipes} />
                </section>
            )}

            <section className="container-site py-16">
                <h2 className="mb-10 font-display text-4xl font-semibold tracking-tight">
                    {t('home.values.title')}
                </h2>
                <div className="grid gap-6 md:grid-cols-3">
                    {values.map(({ icon: Icon, key }) => (
                        <article
                            key={key}
                            className="rounded-2xl border border-border bg-card p-7 shadow-[0_1px_0_0_var(--color-border)]"
                        >
                            <Icon
                                className="mb-5 size-7 text-paprika"
                                aria-hidden="true"
                            />
                            <h3 className="mb-2 font-display text-2xl font-semibold">
                                {t(`home.values.${key}.title`)}
                            </h3>
                            <p className="leading-relaxed text-muted-foreground">
                                {t(`home.values.${key}.text`)}
                            </p>
                        </article>
                    ))}
                </div>
            </section>
        </>
    );
}
