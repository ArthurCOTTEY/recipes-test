import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslations } from '@/hooks/use-translations';
import { selectClassName } from '@/lib/form-styles';
import { store, update } from '@/routes/admin/ingredients';
import type { AdminIngredientRow, LocaleOption } from '@/types';

type Props = {
    ingredient?: AdminIngredientRow;
    locales: LocaleOption[];
    units: { value: string; label: string }[];
    onDone: () => void;
};

type Fields = { name: string; plural_name: string };

/**
 * Creation or edition of a catalog ingredient: names per language and default unit.
 */
export function IngredientForm({ ingredient, locales, units, onDone }: Props) {
    const { t } = useTranslations();
    const { data, setData, submit, processing, errors } = useForm({
        default_unit: ingredient?.defaultUnit ?? '',
        translations: Object.fromEntries(
            locales.map((locale) => [
                locale.code,
                {
                    name: ingredient?.translations[locale.code]?.name ?? '',
                    plural_name:
                        ingredient?.translations[locale.code]?.plural_name ??
                        '',
                },
            ]),
        ) as Record<string, Fields>,
    });
    const errorFor = (key: string) =>
        (errors as Record<string, string | undefined>)[key];
    const prefix = ingredient
        ? `ingredient-${ingredient.id}`
        : 'ingredient-new';

    const setField = (locale: string, field: keyof Fields, value: string) =>
        setData('translations', {
            ...data.translations,
            [locale]: { ...data.translations[locale], [field]: value },
        });

    const onSubmit = (event: FormEvent) => {
        event.preventDefault();
        submit(ingredient ? update(ingredient.id) : store(), {
            preserveScroll: true,
            onSuccess: onDone,
        });
    };

    return (
        <form
            onSubmit={onSubmit}
            className="space-y-4 rounded-xl border border-border bg-card p-4"
        >
            <div className="grid max-w-60 gap-1.5">
                <Label htmlFor={`${prefix}-unit`}>
                    {t('admin.ingredients.default_unit')}
                </Label>
                <select
                    id={`${prefix}-unit`}
                    className={selectClassName}
                    value={data.default_unit}
                    onChange={(event) =>
                        setData('default_unit', event.target.value)
                    }
                >
                    <option value="">{t('editor.no_unit')}</option>
                    {units.map((unit) => (
                        <option key={unit.value} value={unit.value}>
                            {unit.label}
                        </option>
                    ))}
                </select>
                <InputError message={errorFor('default_unit')} />
            </div>

            <div className="overflow-x-auto">
                <table className="w-full text-sm">
                    <thead className="text-left text-xs text-muted-foreground">
                        <tr>
                            <th className="py-1 pr-3 font-medium">
                                <span className="sr-only">
                                    {t('admin.language')}
                                </span>
                            </th>
                            <th className="py-1 pr-3 font-medium">
                                {t('admin.ingredients.name')}
                            </th>
                            <th className="py-1 font-medium">
                                {t('admin.ingredients.plural')}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {locales.map((locale) => (
                            <tr key={locale.code} className="align-top">
                                <th
                                    scope="row"
                                    className="py-1 pr-3 text-left font-medium whitespace-nowrap"
                                >
                                    {locale.native}
                                </th>
                                <td className="py-1 pr-3">
                                    <Input
                                        lang={locale.code}
                                        aria-label={`${t('admin.ingredients.name')} (${locale.native})`}
                                        value={
                                            data.translations[locale.code]
                                                ?.name ?? ''
                                        }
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
                                </td>
                                <td className="py-1">
                                    <Input
                                        lang={locale.code}
                                        aria-label={`${t('admin.ingredients.plural')} (${locale.native})`}
                                        value={
                                            data.translations[locale.code]
                                                ?.plural_name ?? ''
                                        }
                                        onChange={(event) =>
                                            setField(
                                                locale.code,
                                                'plural_name',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
                <InputError message={errorFor('translations')} />
            </div>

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
