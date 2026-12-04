export type SeoAlternate = {
    hreflang: string;
    href: string;
};

export type SeoMeta = {
    title: string;
    description: string;
    canonical: string;
    image: string | null;
    type: string;
    siteName: string;
    locale: string;
    alternateLocales: string[];
    alternates: SeoAlternate[];
    robots: string;
    /** Pre-serialized, HTML-safe JSON-LD documents. */
    jsonLd: string[];
};
