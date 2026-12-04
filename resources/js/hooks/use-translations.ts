import { usePage } from '@inertiajs/react';
import { useCallback } from 'react';

export type TranslationReplacements = Record<string, string | number>;

/**
 * Interface strings of the current locale (lang/{locale}.json on the server).
 * Placeholders use Laravel's ":name" syntax.
 */
export function useTranslations() {
    const { translations, locale } = usePage().props;

    const t = useCallback(
        (key: string, replacements: TranslationReplacements = {}): string => {
            let line = translations[key] ?? key;

            for (const [name, value] of Object.entries(replacements)) {
                line = line.replaceAll(`:${name}`, String(value));
            }

            return line;
        },
        [translations],
    );

    return { t, locale };
}
