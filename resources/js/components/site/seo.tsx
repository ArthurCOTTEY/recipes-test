import { Head } from '@inertiajs/react';

import type { SeoMeta } from '@/types';

/**
 * Renders page metadata in <head> (server-side through Inertia SSR and on
 * client-side navigations). Data is computed by App\Services\Seo\SeoMeta.
 */
export function Seo({ seo }: { seo: SeoMeta }) {
    return (
        <Head>
            <title>{seo.title}</title>
            <meta name="description" content={seo.description} />
            <meta name="robots" content={seo.robots} />
            <link rel="canonical" href={seo.canonical} />
            {seo.alternates.map((alternate) => (
                <link
                    key={alternate.hreflang}
                    rel="alternate"
                    hrefLang={alternate.hreflang}
                    href={alternate.href}
                />
            ))}
            <meta property="og:type" content={seo.type} />
            <meta property="og:site_name" content={seo.siteName} />
            <meta property="og:title" content={seo.title} />
            <meta property="og:description" content={seo.description} />
            <meta property="og:url" content={seo.canonical} />
            <meta property="og:locale" content={seo.locale} />
            {seo.alternateLocales.map((locale) => (
                <meta
                    key={locale}
                    property="og:locale:alternate"
                    content={locale}
                />
            ))}
            {seo.image && <meta property="og:image" content={seo.image} />}
            <meta
                name="twitter:card"
                content={seo.image ? 'summary_large_image' : 'summary'}
            />
            {seo.jsonLd.map((json, index) => (
                <script
                    key={index}
                    type="application/ld+json"
                    dangerouslySetInnerHTML={{ __html: json }}
                />
            ))}
        </Head>
    );
}
