import { Head, Link, setLayoutProps, useForm } from '@inertiajs/react';
import { BookMarked, Globe, Lock, Plus } from 'lucide-react';
import type { FormEvent } from 'react';

import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslations } from '@/hooks/use-translations';
import { index, show, store } from '@/routes/account/collections';
import type { CookCollectionSummary } from '@/types';

export default function Collections({
    collections,
}: {
    collections: CookCollectionSummary[];
}) {
    const { t } = useTranslations();
    const form = useForm({ name: '', description: '', is_public: false });

    setLayoutProps({
        breadcrumbs: [{ title: t('collections.title'), href: index() }],
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.submit(store());
    };

    return (
        <>
            <Head title={t('collections.title')} />
            <div className="mx-auto w-full max-w-5xl space-y-8 p-4 md:p-8">
                <header className="space-y-1">
                    <h1 className="font-display text-3xl font-semibold tracking-tight">
                        {t('collections.title')}
                    </h1>
                    <p className="text-muted-foreground">
                        {t('collections.subtitle')}
                    </p>
                </header>

                {collections.length > 0 && (
                    <ul className="grid gap-4 sm:grid-cols-2">
                        {collections.map((collection) => (
                            <li key={collection.id}>
                                <Link
                                    href={show(collection.id)}
                                    className="flex h-full flex-col gap-2 rounded-2xl border border-border bg-card p-5 transition-colors hover:border-paprika/50"
                                >
                                    <span className="flex items-center gap-2 font-semibold">
                                        <BookMarked
                                            className="size-4 text-paprika"
                                            aria-hidden="true"
                                        />
                                        {collection.name}
                                    </span>
                                    <span className="flex items-center gap-1.5 text-xs text-muted-foreground">
                                        {collection.isPublic ? (
                                            <Globe
                                                className="size-3.5"
                                                aria-hidden="true"
                                            />
                                        ) : (
                                            <Lock
                                                className="size-3.5"
                                                aria-hidden="true"
                                            />
                                        )}
                                        {collection.isPublic
                                            ? t('collections.public')
                                            : t('collections.private')}
                                        {' · '}
                                        {t('collections.count', {
                                            count: collection.recipesCount,
                                        })}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}

                <form
                    onSubmit={submit}
                    className="space-y-4 rounded-2xl border border-dashed border-border p-5"
                >
                    <h2 className="font-display text-xl font-semibold">
                        {t('collections.new')}
                    </h2>
                    <div className="grid gap-2">
                        <Label htmlFor="name">{t('collections.name')}</Label>
                        <Input
                            id="name"
                            value={form.data.name}
                            maxLength={80}
                            required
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
                    <label className="flex items-center gap-2 text-sm">
                        <Checkbox
                            checked={form.data.is_public}
                            onCheckedChange={(value) =>
                                form.setData('is_public', value === true)
                            }
                        />
                        {t('collections.make_public')}
                    </label>
                    <Button type="submit" disabled={form.processing}>
                        <Plus aria-hidden="true" />
                        {t('collections.create')}
                    </Button>
                </form>
            </div>
        </>
    );
}
