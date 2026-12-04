import { Link, usePage } from '@inertiajs/react';
import { Check, Globe } from 'lucide-react';

import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useTranslations } from '@/hooks/use-translations';
import { cn } from '@/lib/utils';

/**
 * Links to the equivalent page in every language. Falls back to the home
 * page of a language when the current page has no translation in it.
 */
export function LanguageSwitcher({ className }: { className?: string }) {
    const { locales, alternates, siteLinksByLocale } = usePage().props;
    const { t, locale } = useTranslations();

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    size="sm"
                    className={cn('gap-1.5 uppercase', className)}
                    aria-label={t('language.choose')}
                >
                    <Globe className="size-4" aria-hidden="true" />
                    {locale}
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="min-w-44">
                <DropdownMenuLabel>{t('language.label')}</DropdownMenuLabel>
                {locales.map((option) => {
                    const href =
                        alternates[option.code] ??
                        siteLinksByLocale[option.code];

                    return (
                        <DropdownMenuItem key={option.code} asChild>
                            <Link
                                href={href}
                                hrefLang={option.code}
                                lang={option.code}
                                className="flex w-full items-center justify-between"
                            >
                                {option.native}
                                {option.code === locale && (
                                    <Check
                                        className="size-4 text-primary"
                                        aria-hidden="true"
                                    />
                                )}
                            </Link>
                        </DropdownMenuItem>
                    );
                })}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
