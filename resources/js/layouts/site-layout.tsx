import type { ReactNode } from 'react';

import { SiteFooter } from '@/components/site/site-footer';
import { SiteHeader } from '@/components/site/site-header';
import { useTranslations } from '@/hooks/use-translations';

/** Editorial layout of every public, localized page. */
export default function SiteLayout({ children }: { children: ReactNode }) {
    const { t, locale } = useTranslations();

    return (
        <div lang={locale} className="flex min-h-screen flex-col bg-background">
            <a
                href="#content"
                className="sr-only z-50 rounded-md bg-primary px-4 py-2 text-primary-foreground focus:not-sr-only focus:fixed focus:top-3 focus:left-3"
            >
                {t('nav.skip_to_content')}
            </a>
            <SiteHeader />
            <main id="content" className="flex-1">
                {children}
            </main>
            <SiteFooter />
        </div>
    );
}
