import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { LocaleChips } from '@/components/admin/locale-chips';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useTranslations } from '@/hooks/use-translations';
import { selectClassName } from '@/lib/form-styles';
import { store, update } from '@/routes/admin/ai/plans';
import type { AiProductionPlanRow, LocaleOption } from '@/types';

type Props = {
    plan?: AiProductionPlanRow;
    locales: LocaleOption[];
    onDone: () => void;
};

/**
 * Creation or edition of an AI production plan.
 */
export function AiPlanForm({ plan, locales, onDone }: Props) {
    const { t } = useTranslations();
    const { data, setData, submit, processing, errors } = useForm({
        name: plan?.name ?? '',
        is_active: plan?.isActive ?? false,
        recipes_per_run: plan?.recipesPerRun ?? 1,
        source_locale: plan?.sourceLocale ?? locales[0]?.code ?? 'fr',
        locales: plan?.locales ?? [],
        themes: (plan?.themes ?? []).join('\n'),
        auto_publish: plan?.autoPublish ?? false,
        with_image: plan?.withImage ?? false,
    });
    const prefix = plan ? `plan-${plan.id}` : 'plan-new';

    const onSubmit = (event: FormEvent) => {
        event.preventDefault();
        submit(plan ? update(plan.id) : store(), {
            preserveScroll: true,
            onSuccess: onDone,
        });
    };

    const toggles = [
        ['is_active', t('ai.plans.active')],
        ['auto_publish', t('ai.form.auto_publish')],
        ['with_image', t('ai.form.with_image')],
    ] as const;

    return (
        <form
            onSubmit={onSubmit}
            className="space-y-4 rounded-xl border border-border bg-card p-4"
        >
            <div className="grid gap-4 sm:grid-cols-[1fr_8rem_10rem]">
                <div className="grid gap-1.5">
                    <Label htmlFor={`${prefix}-name`}>
                        {t('ai.plans.name')}
                    </Label>
                    <Input
                        id={`${prefix}-name`}
                        value={data.name}
                        onChange={(event) =>
                            setData('name', event.target.value)
                        }
                        required
                    />
                    <InputError message={errors.name} />
                </div>
                <div className="grid gap-1.5">
                    <Label htmlFor={`${prefix}-count`}>
                        {t('ai.plans.per_run')}
                    </Label>
                    <Input
                        id={`${prefix}-count`}
                        type="number"
                        min={1}
                        max={20}
                        value={data.recipes_per_run}
                        onChange={(event) =>
                            setData(
                                'recipes_per_run',
                                Number(event.target.value),
                            )
                        }
                    />
                    <InputError message={errors.recipes_per_run} />
                </div>
                <div className="grid gap-1.5">
                    <Label htmlFor={`${prefix}-locale`}>
                        {t('ai.form.source_locale')}
                    </Label>
                    <select
                        id={`${prefix}-locale`}
                        className={selectClassName}
                        value={data.source_locale}
                        onChange={(event) =>
                            setData('source_locale', event.target.value)
                        }
                    >
                        {locales.map((option) => (
                            <option key={option.code} value={option.code}>
                                {option.native}
                            </option>
                        ))}
                    </select>
                </div>
            </div>

            <div className="grid gap-1.5">
                <Label htmlFor={`${prefix}-themes`}>
                    {t('ai.plans.themes')}
                </Label>
                <Textarea
                    id={`${prefix}-themes`}
                    rows={4}
                    value={data.themes}
                    placeholder={t('ai.plans.themes_placeholder')}
                    onChange={(event) => setData('themes', event.target.value)}
                />
                <InputError message={errors.themes} />
            </div>

            <div className="grid gap-1.5">
                <span className="text-sm font-medium">
                    {t('ai.form.translations')}
                </span>
                <LocaleChips
                    options={locales}
                    exclude={data.source_locale}
                    value={data.locales}
                    onChange={(value) => setData('locales', value)}
                />
            </div>

            <div className="flex flex-wrap gap-4">
                {toggles.map(([field, label]) => (
                    <label
                        key={field}
                        className="inline-flex items-center gap-2 text-sm"
                    >
                        <Checkbox
                            checked={data[field]}
                            onCheckedChange={(state) =>
                                setData(field, state === true)
                            }
                        />
                        {label}
                    </label>
                ))}
            </div>

            <div className="flex gap-2">
                <Button type="submit" disabled={processing}>
                    {t('ai.plans.save')}
                </Button>
                <Button type="button" variant="ghost" onClick={onDone}>
                    {t('ai.plans.cancel')}
                </Button>
            </div>
        </form>
    );
}
