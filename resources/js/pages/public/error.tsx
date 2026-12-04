import { Link, usePage } from '@inertiajs/react';
import { Home, Search } from 'lucide-react';

import { Seo } from '@/components/site/seo';
import { Button } from '@/components/ui/button';
import { useTranslations } from '@/hooks/use-translations';
import type { SeoMeta } from '@/types';

type Props = {
    status: 403 | 404 | 410 | 429 | 500 | 503;
    seo: SeoMeta;
};

/**
 * Localized HTTP error page (rendered on the server, never indexed).
 */
export default function ErrorPage({ status, seo }: Props) {
    const { t } = useTranslations();
    const { siteLinks } = usePage().props;

    return (
        <>
            <Seo seo={seo} />
            <section className="container-site flex min-h-[60vh] flex-col items-start justify-center gap-6 py-16">
                <p className="font-display text-7xl font-semibold text-paprika md:text-8xl">
                    {status}
                </p>
                <h1 className="max-w-2xl font-display text-4xl font-semibold tracking-tight text-balance md:text-5xl">
                    {t(`errors.${status}.title`)}
                </h1>
                <p className="max-w-xl text-lg text-muted-foreground">
                    {t(`errors.${status}.message`)}
                </p>
                <div className="flex flex-wrap gap-3">
                    {siteLinks.home && (
                        <Button asChild className="rounded-full">
                            <Link href={siteLinks.home}>
                                <Home aria-hidden="true" />
                                {t('errors.home')}
                            </Link>
                        </Button>
                    )}
                    {siteLinks.search && status === 404 && (
                        <Button
                            asChild
                            variant="outline"
                            className="rounded-full"
                        >
                            <Link href={siteLinks.search}>
                                <Search aria-hidden="true" />
                                {t('errors.search')}
                            </Link>
                        </Button>
                    )}
                </div>
            </section>
        </>
    );
}
