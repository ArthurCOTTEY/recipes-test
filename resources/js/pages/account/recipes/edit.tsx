import { Head, Link, router, setLayoutProps } from '@inertiajs/react';
import { Eye, Send } from 'lucide-react';

import { RecipeStatusBadge } from '@/components/account/recipe-status-badge';
import { RecipeAiPanel } from '@/components/recipe/recipe-ai-panel';
import { RecipeEditorForm } from '@/components/recipe/recipe-editor-form';
import { RecipePhotos } from '@/components/recipe/recipe-photos';
import { Button } from '@/components/ui/button';
import { useTranslations } from '@/hooks/use-translations';
import { cn } from '@/lib/utils';
import { create, edit, index, preview, submit } from '@/routes/account/recipes';
import type {
    EditableRecipe,
    EditorImage,
    RecipeAiState,
    RecipeEditorOptions,
    RecipeFormData,
} from '@/types';

type Props = {
    recipe: EditableRecipe | null;
    form: RecipeFormData;
    images?: EditorImage[];
    options: RecipeEditorOptions;
    ai?: RecipeAiState | null;
    errors?: Record<string, string>;
};

export default function EditRecipe({
    recipe,
    form,
    images = [],
    options,
    ai = null,
    errors = {},
}: Props) {
    const { t } = useTranslations();
    // Remount the form once an AI job has changed the stored texts.
    const latestAiChange =
        ai?.generations.find((generation) => generation.status === 'succeeded')
            ?.id ?? 0;
    const title = recipe
        ? t('account.recipes.edit_title')
        : t('account.recipes.new');

    setLayoutProps({
        breadcrumbs: [
            { title: t('account.recipes.title'), href: index() },
            {
                title,
                href: recipe ? edit(recipe.id) : create(),
            },
        ],
    });

    return (
        <>
            <Head title={title} />

            <div className="mx-auto w-full max-w-5xl space-y-8 p-4 md:p-8">
                <header className="space-y-4">
                    <div className="flex flex-wrap items-center justify-between gap-4">
                        <div className="flex flex-wrap items-center gap-3">
                            <h1 className="font-display text-3xl font-semibold tracking-tight">
                                {title}
                            </h1>
                            {recipe && (
                                <RecipeStatusBadge status={recipe.status} />
                            )}
                        </div>
                        {recipe && (
                            <div className="flex flex-wrap gap-2">
                                <Button asChild variant="outline">
                                    <a
                                        href={preview.url(recipe.id, {
                                            query: { locale: form.locale },
                                        })}
                                    >
                                        <Eye aria-hidden="true" />
                                        {t('account.recipes.preview')}
                                    </a>
                                </Button>
                                {recipe.canSubmit && (
                                    <Button
                                        onClick={() =>
                                            router.visit(submit(recipe.id))
                                        }
                                    >
                                        <Send aria-hidden="true" />
                                        {t('account.recipes.submit')}
                                    </Button>
                                )}
                            </div>
                        )}
                    </div>

                    {recipe?.status === 'rejected' &&
                        recipe.rejectionReason && (
                            <p className="rounded-xl border border-paprika/30 bg-paprika/10 px-4 py-3 text-sm">
                                {t('account.recipes.rejection', {
                                    reason: recipe.rejectionReason,
                                })}
                            </p>
                        )}

                    {recipe && (
                        <nav
                            aria-label={t('editor.languages')}
                            className="flex flex-wrap gap-2"
                        >
                            {options.locales.map((locale) => {
                                const isCurrent = locale.code === form.locale;
                                const exists =
                                    recipe.translatedLocales.includes(
                                        locale.code,
                                    );

                                return (
                                    <Link
                                        key={locale.code}
                                        href={edit(recipe.id, {
                                            query: { locale: locale.code },
                                        })}
                                        aria-current={
                                            isCurrent ? 'page' : undefined
                                        }
                                        className={cn(
                                            'rounded-full border px-3 py-1 text-sm transition-colors',
                                            isCurrent
                                                ? 'border-foreground bg-foreground text-background'
                                                : 'border-border hover:border-foreground/40',
                                            !exists &&
                                                !isCurrent &&
                                                'border-dashed text-muted-foreground',
                                        )}
                                    >
                                        {locale.native}
                                        {!exists &&
                                            ` · ${t('editor.to_translate')}`}
                                    </Link>
                                );
                            })}
                        </nav>
                    )}
                </header>

                {recipe && ai && (
                    <RecipeAiPanel
                        recipeId={recipe.id}
                        locale={form.locale}
                        originalLocale={recipe.originalLocale}
                        translatedLocales={recipe.translatedLocales}
                        ai={ai}
                        error={errors.locale ?? errors.action}
                    />
                )}

                {recipe && (
                    <RecipePhotos
                        recipeId={recipe.id}
                        locale={form.locale}
                        images={images}
                    />
                )}

                <RecipeEditorForm
                    key={`${recipe?.id ?? 'new'}-${form.locale}-${latestAiChange}`}
                    recipeId={recipe?.id ?? null}
                    initial={form}
                    options={options}
                />
            </div>
        </>
    );
}
