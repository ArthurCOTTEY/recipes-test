import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useTranslations } from '@/hooks/use-translations';
import { store, update } from '@/routes/admin/categories';
import type { AdminCategoryRow, LocaleOption } from '@/types';

type Props = {
    category?: AdminCategoryRow;
    locales: LocaleOption[];
    defaultLocale: string;
    onDone: () => void;
};

type Fields = { name: string; description: string };

/**
 * Creation or edition of a category with its name and description per language.
 */
export function CategoryForm({
    category,
    locales,
    defaultLocale,
    onDone,
}: Props) {
    const { t } = useTranslations();
    const { data, setData, submit, processing, errors } = useForm({
        position: category?.position ?? 0,
        translations: Object.fromEntries(
            locales.map((locale) => [
                locale.code,
                {
                    name: category?.translations[locale.code]?.name ?? '',
                    description:
                        category?.translations[locale.code]?.description ?? '',
                },
            ]),
        ) as Record<string, Fields>,
    });
    const errorFor = (key: string) =>
        (errors as Record<string, string | undefined>)[key];
    const prefix = category ? `category-${category.id}` : 'category-new';

    const setField = (locale: string, field: keyof Fields, value: string) =>
        setData('translations', {
            ...data.translations,
            [locale]: { ...data.translations[locale], [field]: value },
        });

    const onSubmit = (event: FormEvent) => {
        event.preventDefault();
        submit(category ? update(category.id) : store(), {
            preserveScroll: true,
            onSuccess: onDone,
        });
    };

    return (
        <form
            onSubmit={onSubmit}
            className="space-y-4 rounded-xl border border-border bg-card p-4"
        >
            <div className="grid max-w-40 gap-1.5">
                <Label htmlFor={`${prefix}-position`}>
                    {t('admin.categories.position')}
                </Label>
                <Input
                    id={`${prefix}-position`}
                    type="number"
                    min={0}
                    max={9999}
                    value={data.position}
                    onChange={(event) =>
                        setData('position', Number(event.target.value))
                    }
                />
                <InputError message={errorFor('position')} />
            </div>

            <div className="grid gap-4 md:grid-cols-2">
                {locales.map((locale) => (
                    <fieldset
                        key={locale.code}
                        className="space-y-2 rounded-lg border border-border p-3"
                    >
                        <legend className="px-1 text-sm font-medium">
                            {locale.native}
                            {locale.code === defaultLocale && ' *'}
                        </legend>
                        <div className="grid gap-1.5">
                            <Label htmlFor={`${prefix}-${locale.code}-name`}>
                                {t('admin.categories.name')}
                            </Label>
                            <Input
                                id={`${prefix}-${locale.code}-name`}
                                lang={locale.code}
                                value={
                                    data.translations[locale.code]?.name ?? ''
                                }
                                required={locale.code === defaultLocale}
                                onChange={(event) =>
                                    setField(
                                        locale.code,
                                        'name',
                                        event.target.value,
                                    )
                                }
                            />
                            <InputError
                                message={errorFor(
                                    `translations.${locale.code}.name`,
                                )}
                            />
                        </div>
                        <div className="grid gap-1.5">
                            <Label
                                htmlFor={`${prefix}-${locale.code}-description`}
                            >
                                {t('admin.categories.description')}
                            </Label>
                            <Textarea
                                id={`${prefix}-${locale.code}-description`}
                                lang={locale.code}
                                rows={2}
                                value={
                                    data.translations[locale.code]
                                        ?.description ?? ''
                                }
                                onChange={(event) =>
                                    setField(
                                        locale.code,
                                        'description',
                                        event.target.value,
                                    )
                                }
                            />
                            <InputError
                                message={errorFor(
                                    `translations.${locale.code}.description`,
                                )}
                            />
                        </div>
                    </fieldset>
                ))}
            </div>
            <p className="text-xs text-muted-foreground">
                {t('admin.categories.hint')}
            </p>

            <div className="flex gap-2">
                <Button type="submit" disabled={processing}>
                    {t('admin.save')}
                </Button>
                <Button type="button" variant="ghost" onClick={onDone}>
                    {t('admin.cancel')}
                </Button>
            </div>
        </form>
    );
}
