import { Head, router, setLayoutProps } from '@inertiajs/react';
import { Check, Eye, X } from 'lucide-react';
import { useState } from 'react';

import { AiQualityReport } from '@/components/admin/ai-quality-report';
import InputError from '@/components/input-error';
import { PaginationNav } from '@/components/site/pagination-nav';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useTranslations } from '@/hooks/use-translations';
import { publish, reject, review } from '@/routes/admin/recipes';
import type { Paginated, ReviewRecipeRow } from '@/types';

export default function RecipeReview({
    recipes,
    errors,
}: {
    recipes: Paginated<ReviewRecipeRow>;
    errors: Record<string, string>;
}) {
    const { t, locale } = useTranslations();
    const [rejecting, setRejecting] = useState<number | null>(null);
    const [reason, setReason] = useState('');

    setLayoutProps({
        breadcrumbs: [{ title: t('admin.review.title'), href: review() }],
    });

    const dateFormatter = new Intl.DateTimeFormat(locale, {
        dateStyle: 'medium',
        timeStyle: 'short',
    });

    return (
        <>
            <Head title={t('admin.review.title')} />

            <div className="mx-auto w-full max-w-5xl space-y-8 p-4 md:p-8">
                <header className="space-y-1">
                    <h1 className="font-display text-3xl font-semibold tracking-tight">
                        {t('admin.review.title')}
                    </h1>
                    <p className="text-muted-foreground">
                        {t('admin.review.subtitle')}
                    </p>
                </header>

                {recipes.data.length === 0 ? (
                    <p className="rounded-2xl border border-dashed border-border px-6 py-16 text-center text-muted-foreground">
                        {t('admin.review.empty')}
                    </p>
                ) : (
                    <ul className="space-y-4">
                        {recipes.data.map((recipe) => (
                            <li
                                key={recipe.id}
                                className="space-y-4 rounded-2xl border border-border bg-card p-5"
                            >
                                <div className="flex flex-wrap items-start justify-between gap-4">
                                    <div className="min-w-0 space-y-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <h2 className="font-semibold">
                                                {recipe.title}
                                            </h2>
                                            <Badge variant="outline">
                                                {recipe.originalLocale.toUpperCase()}
                                            </Badge>
                                            {recipe.source === 'ai' && (
                                                <Badge variant="secondary">
                                                    {t('recipe.ai_assisted')}
                                                </Badge>
                                            )}
                                        </div>
                                        <p className="text-sm text-muted-foreground">
                                            {recipe.summary}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {t('admin.review.submitted_by', {
                                                author: recipe.author,
                                                date: recipe.submittedAt
                                                    ? dateFormatter.format(
                                                          new Date(
                                                              recipe.submittedAt,
                                                          ),
                                                      )
                                                    : '',
                                            })}
                                        </p>
                                    </div>
                                    <div className="flex flex-wrap gap-2">
                                        <Button
                                            asChild
                                            variant="ghost"
                                            size="sm"
                                        >
                                            <a href={recipe.previewUrl}>
                                                <Eye aria-hidden="true" />
                                                {t('account.recipes.preview')}
                                            </a>
                                        </Button>
                                        <Button
                                            size="sm"
                                            onClick={() =>
                                                router.visit(publish(recipe.id))
                                            }
                                        >
                                            <Check aria-hidden="true" />
                                            {t('admin.review.publish')}
                                        </Button>
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            onClick={() => {
                                                setRejecting(recipe.id);
                                                setReason('');
                                            }}
                                        >
                                            <X aria-hidden="true" />
                                            {t('admin.review.reject')}
                                        </Button>
                                    </div>
                                </div>

                                {recipe.quality && (
                                    <AiQualityReport report={recipe.quality} />
                                )}

                                {rejecting === recipe.id && (
                                    <form
                                        className="space-y-3 border-t border-border pt-4"
                                        onSubmit={(event) => {
                                            event.preventDefault();
                                            router.visit(reject(recipe.id), {
                                                data: { reason },
                                                preserveScroll: true,
                                                onSuccess: () =>
                                                    setRejecting(null),
                                            });
                                        }}
                                    >
                                        <Label htmlFor={`reason-${recipe.id}`}>
                                            {t('admin.review.reason')}
                                        </Label>
                                        <Textarea
                                            id={`reason-${recipe.id}`}
                                            value={reason}
                                            rows={3}
                                            maxLength={500}
                                            required
                                            onChange={(event) =>
                                                setReason(event.target.value)
                                            }
                                        />
                                        <InputError message={errors.reason} />
                                        <div className="flex gap-2">
                                            <Button type="submit" size="sm">
                                                {t(
                                                    'admin.review.confirm_reject',
                                                )}
                                            </Button>
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="ghost"
                                                onClick={() =>
                                                    setRejecting(null)
                                                }
                                            >
                                                {t('editor.cancel')}
                                            </Button>
                                        </div>
                                    </form>
                                )}
                            </li>
                        ))}
                    </ul>
                )}

                <PaginationNav page={recipes} />
            </div>
        </>
    );
}
