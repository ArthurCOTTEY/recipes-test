import { Head, Link, router, setLayoutProps, useForm } from '@inertiajs/react';
import { ExternalLink, Trash2, X } from 'lucide-react';
import type { FormEvent } from 'react';

import InputError from '@/components/input-error';
import { RecipeCard } from '@/components/recipe/recipe-card';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslations } from '@/hooks/use-translations';
import { destroy, index, show, update } from '@/routes/account/collections';
import { destroy as removeRecipe } from '@/routes/account/collections/recipes';
import type { RecipeCard as RecipeCardType } from '@/types';

type Props = {
    collection: {
        id: number;
        name: string;
        description: string | null;
        isPublic: boolean;
        publicUrl: string | null;
    };
    recipes: RecipeCardType[];
};

export default function CollectionShow({ collection, recipes }: Props) {
    const { t } = useTranslations();
    const form = useForm({
        name: collection.name,
        description: collection.description ?? '',
        is_public: collection.isPublic,
    });

    setLayoutProps({
        breadcrumbs: [
            { title: t('collections.title'), href: index() },
            { title: collection.name, href: show(collection.id) },
        ],
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.submit(update(collection.id), { preserveScroll: true });
    };

    return (
        <>
            <Head title={collection.name} />
            <div className="mx-auto w-full max-w-6xl space-y-10 p-4 md:p-8">
                <header className="flex flex-wrap items-start justify-between gap-4">
                    <div className="space-y-1">
                        <h1 className="font-display text-3xl font-semibold tracking-tight">
                            {collection.name}
                        </h1>
                        {collection.publicUrl && (
                            <Link
                                href={collection.publicUrl}
                                className="inline-flex items-center gap-1.5 text-sm text-paprika hover:underline"
                            >
                                <ExternalLink
                                    className="size-3.5"
                                    aria-hidden="true"
                                />
                                {t('collections.view_public')}
                            </Link>
                        )}
                    </div>
                    <Button
                        type="button"
                        variant="ghost"
                        onClick={() => {
                            if (
                                window.confirm(t('collections.delete_confirm'))
                            ) {
                                router.visit(destroy(collection.id));
                            }
                        }}
                    >
                        <Trash2 aria-hidden="true" />
                        {t('collections.delete')}
                    </Button>
                </header>

                <form
                    onSubmit={submit}
                    className="grid gap-4 rounded-2xl border border-border bg-card p-5 md:grid-cols-[1fr_2fr_auto] md:items-end"
                >
                    <div className="grid gap-2">
                        <Label htmlFor="name">{t('collections.name')}</Label>
                        <Input
                            id="name"
                            value={form.data.name}
                            maxLength={80}
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                        />
                        <InputError message={form.errors.name} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="description">
                            {t('collections.description')}
                        </Label>
                        <Input
                            id="description"
                            value={form.data.description}
                            maxLength={500}
                            onChange={(event) =>
                                form.setData('description', event.target.value)
                            }
                        />
                    </div>
                    <div className="flex items-center gap-4">
                        <label className="flex items-center gap-2 text-sm">
                            <Checkbox
                                checked={form.data.is_public}
                                onCheckedChange={(value) =>
                                    form.setData('is_public', value === true)
                                }
                            />
                            {t('collections.public')}
                        </label>
                        <Button type="submit" disabled={form.processing}>
                            {t('editor.save')}
                        </Button>
                    </div>
                </form>

                {recipes.length === 0 ? (
                    <p className="rounded-2xl border border-dashed border-border px-6 py-16 text-center text-muted-foreground">
                        {t('collections.empty')}
                    </p>
                ) : (
                    <ul className="grid gap-x-6 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
                        {recipes.map((recipe) => (
                            <li key={recipe.id} className="relative">
                                <RecipeCard recipe={recipe} />
                                <Button
                                    type="button"
                                    size="icon"
                                    variant="secondary"
                                    className="absolute top-3 right-3 rounded-full"
                                    aria-label={t('collections.remove_recipe')}
                                    onClick={() =>
                                        router.visit(
                                            removeRecipe({
                                                collection: collection.id,
                                                recipe: recipe.id,
                                            }),
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    <X aria-hidden="true" />
                                </Button>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}
