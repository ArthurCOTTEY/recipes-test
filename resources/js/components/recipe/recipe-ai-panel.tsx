import { router, usePoll } from '@inertiajs/react';
import { ImageIcon, Languages, Search, Sparkles } from 'lucide-react';
import { useEffect } from 'react';

import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { useTranslations } from '@/hooks/use-translations';
import { store } from '@/routes/account/recipes/ai';
import type { RecipeAiState } from '@/types';

type Props = {
    recipeId: number;
    locale: string;
    originalLocale: string;
    translatedLocales: string[];
    ai: RecipeAiState;
    error?: string;
};

/**
 * AI assistance for editors: translation, SEO, editorial texts and photo.
 * Every action is queued; the list refreshes until the jobs are over.
 */
export function RecipeAiPanel({
    recipeId,
    locale,
    originalLocale,
    translatedLocales,
    ai,
    error,
}: Props) {
    const { t, locale: uiLocale } = useTranslations();
    const isTranslated = translatedLocales.includes(locale);
    const busy = ai.generations.some(
        (generation) =>
            generation.status === 'pending' || generation.status === 'running',
    );
    const disabled = ai.unavailableReason !== null;

    const { start, stop } = usePoll(
        4000,
        { only: ['ai', 'form', 'images', 'recipe'] },
        { autoStart: false },
    );

    useEffect(() => {
        if (busy) {
            start();
        } else {
            stop();
        }

        return stop;
    }, [busy, start, stop]);

    const run = (action: 'translate' | 'seo' | 'enrich' | 'image') =>
        router.visit(store(recipeId), {
            data: { action, locale },
            preserveScroll: true,
        });

    const dateFormatter = new Intl.DateTimeFormat(uiLocale, {
        dateStyle: 'short',
        timeStyle: 'short',
    });

    return (
        <section
            className="space-y-4 rounded-2xl border border-saffron/50 bg-saffron/10 p-5"
            aria-labelledby="ai-panel-title"
        >
            <div className="space-y-1">
                <h2
                    id="ai-panel-title"
                    className="flex items-center gap-2 font-display text-xl font-semibold"
                >
                    <Sparkles
                        className="size-5 text-paprika"
                        aria-hidden="true"
                    />
                    {t('ai.editor.title')}
                </h2>
                <p className="text-sm text-muted-foreground">
                    {disabled
                        ? t(`ai.provider.reasons.${ai.unavailableReason}`)
                        : t('ai.editor.help')}
                </p>
            </div>

            <div className="flex flex-wrap gap-2">
                {locale !== originalLocale && (
                    <Button
                        variant="outline"
                        size="sm"
                        disabled={disabled || busy}
                        onClick={() => run('translate')}
                    >
                        <Languages aria-hidden="true" />
                        {t('ai.editor.translate', {
                            from: originalLocale.toUpperCase(),
                            to: locale.toUpperCase(),
                        })}
                    </Button>
                )}
                {isTranslated && (
                    <>
                        <Button
                            variant="outline"
                            size="sm"
                            disabled={disabled || busy}
                            onClick={() => run('seo')}
                        >
                            <Search aria-hidden="true" />
                            {t('ai.editor.seo')}
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            disabled={disabled || busy}
                            onClick={() => run('enrich')}
                        >
                            <Sparkles aria-hidden="true" />
                            {t('ai.editor.enrich')}
                        </Button>
                    </>
                )}
                <Button
                    variant="outline"
                    size="sm"
                    disabled={disabled || busy}
                    onClick={() => run('image')}
                >
                    <ImageIcon aria-hidden="true" />
                    {t('ai.editor.image')}
                </Button>
            </div>
            <InputError message={error} />

            {ai.generations.length > 0 && (
                <ul className="space-y-1 text-sm" aria-live="polite">
                    {ai.generations.map((generation) => (
                        <li
                            key={generation.id}
                            className="flex flex-wrap items-baseline gap-x-2"
                        >
                            <span className="text-muted-foreground tabular-nums">
                                {generation.createdAt
                                    ? dateFormatter.format(
                                          new Date(generation.createdAt),
                                      )
                                    : ''}
                            </span>
                            <span>
                                {t(`ai.type.${generation.type}`)}
                                {generation.locale &&
                                    ` (${generation.locale.toUpperCase()})`}
                            </span>
                            <span className="font-medium">
                                {t(`ai.status.${generation.status}`)}
                            </span>
                            {generation.error && (
                                <span className="text-xs text-destructive">
                                    {generation.error}
                                </span>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
