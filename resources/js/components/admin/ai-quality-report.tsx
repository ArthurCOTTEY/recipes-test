import { CircleCheck, CircleX } from 'lucide-react';

import { useTranslations } from '@/hooks/use-translations';
import { cn } from '@/lib/utils';
import type { AiQualityReport as Report } from '@/types';

/**
 * Result of the automatic checks run on an AI recipe.
 */
export function AiQualityReport({ report }: { report: Report }) {
    const { t } = useTranslations();

    return (
        <section
            className="space-y-2 rounded-xl border border-border bg-muted/40 p-4"
            aria-label={t('ai.quality.title')}
        >
            <p
                className={cn(
                    'text-sm font-semibold',
                    report.passed ? 'text-olive' : 'text-destructive',
                )}
            >
                {report.passed
                    ? t('ai.quality.passed')
                    : t('ai.quality.failed')}
            </p>
            <ul className="grid gap-1 text-sm sm:grid-cols-2">
                {report.checks.map((check) => (
                    <li key={check.key} className="flex items-start gap-2">
                        {check.passed ? (
                            <CircleCheck
                                className="mt-0.5 size-4 shrink-0 text-olive"
                                aria-hidden="true"
                            />
                        ) : (
                            <CircleX
                                className="mt-0.5 size-4 shrink-0 text-destructive"
                                aria-hidden="true"
                            />
                        )}
                        <span>
                            <span className="sr-only">
                                {check.passed
                                    ? t('ai.quality.ok')
                                    : t('ai.quality.ko')}{' '}
                            </span>
                            {t(`ai.quality.checks.${check.key}`)}
                            {check.detail && (
                                <span className="text-muted-foreground">
                                    {' '}
                                    ({check.detail})
                                </span>
                            )}
                        </span>
                    </li>
                ))}
            </ul>
        </section>
    );
}
