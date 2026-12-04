import type { Auth } from '@/types/auth';
import type {
    Alternates,
    LocaleOption,
    SiteLinks,
    Translations,
} from '@/types/i18n';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            locale: string;
            locales: LocaleOption[];
            translations: Translations;
            alternates: Alternates;
            siteLinks: SiteLinks;
            siteLinksByLocale: Record<string, string>;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
