export type LocaleOption = {
    code: string;
    native: string;
};

export type Translations = Record<string, string>;

/** Equivalent URL of the current page per locale. */
export type Alternates = Record<string, string>;

/** Relative URLs of the main public sections in the current locale. */
export type SiteLinks = {
    home: string;
    recipes?: string;
    categories?: string;
    search?: string;
};
