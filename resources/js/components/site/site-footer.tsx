import { Link, usePage } from '@inertiajs/react';

import { BrandLogo } from '@/components/site/brand-logo';
import { useTranslations } from '@/hooks/use-translations';

export function SiteFooter() {
    const { name, locales, siteLinks, siteLinksByLocale } = usePage().props;
    const { t } = useTranslations();

    const explore = [
        { label: t('nav.home'), href: siteLinks.home },
        { label: t('nav.recipes'), href: siteLinks.recipes },
        { label: t('nav.categories'), href: siteLinks.categories },
        { label: t('nav.search'), href: siteLinks.search },
    ].filter((item): item is { label: string; href: string } =>
        Boolean(item.href),
    );

    return (
        <footer className="mt-24 bg-ink text-cream">
            <div className="container-site grid gap-12 py-16 md:grid-cols-[2fr_1fr_1fr]">
                <div className="max-w-sm space-y-4">
                    <BrandLogo className="[&_svg]:text-saffron" />
                    <p className="text-sm leading-relaxed text-cream/75">
                        {t('footer.description')}
                    </p>
                </div>

                <nav aria-label={t('footer.explore')}>
                    <h2 className="mb-4 text-xs font-semibold tracking-[0.2em] text-saffron uppercase">
                        {t('footer.explore')}
                    </h2>
                    <ul className="space-y-2 text-sm">
                        {explore.map((item) => (
                            <li key={item.href}>
                                <Link
                                    href={item.href}
                                    className="text-cream/80 transition-colors hover:text-cream"
                                >
                                    {item.label}
                                </Link>
                            </li>
                        ))}
                    </ul>
                </nav>

                <nav aria-label={t('language.label')}>
                    <h2 className="mb-4 text-xs font-semibold tracking-[0.2em] text-saffron uppercase">
                        {t('language.label')}
                    </h2>
                    <ul className="space-y-2 text-sm">
                        {locales.map((option) => (
                            <li key={option.code}>
                                <a
                                    href={siteLinksByLocale[option.code]}
                                    hrefLang={option.code}
                                    lang={option.code}
                                    className="text-cream/80 transition-colors hover:text-cream"
                                >
                                    {option.native}
                                </a>
                            </li>
                        ))}
                    </ul>
                </nav>
            </div>
            <div className="border-t border-cream/10">
                <p className="container-site py-6 text-xs text-cream/60">
                    © {new Date().getFullYear()} {name}. {t('footer.rights')}
                </p>
            </div>
        </footer>
    );
}
