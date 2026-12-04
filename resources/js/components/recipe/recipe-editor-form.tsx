import { useForm } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Plus, Trash2 } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';

import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useTranslations } from '@/hooks/use-translations';
import { cn } from '@/lib/utils';
import { store, update } from '@/routes/account/recipes';
import type {
    Difficulty,
    RecipeEditorOptions,
    RecipeFormData,
    RecipeFormIngredient,
    RecipeFormStep,
} from '@/types';

const selectClassName =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive md:text-sm';

type Props = {
    recipeId: number | null;
    initial: RecipeFormData;
    options: RecipeEditorOptions;
};

/**
 * Recipe editor. Texts are written in one locale; quantities, units,
 * durations and servings are shared by every translation.
 */
export function RecipeEditorForm({ recipeId, initial, options }: Props) {
    const { t } = useTranslations();
    const form = useForm<RecipeFormData>(initial);
    const { data, setData, errors, processing } = form;
    const fieldErrors = errors as Record<string, string | undefined>;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.submit(recipeId === null ? store() : update(recipeId), {
            preserveScroll: true,
        });
    };

    const setIngredient = (
        index: number,
        changes: Partial<RecipeFormIngredient>,
    ) =>
        setData(
            'ingredients',
            data.ingredients.map((line, position) =>
                position === index ? { ...line, ...changes } : line,
            ),
        );

    const setStep = (index: number, changes: Partial<RecipeFormStep>) =>
        setData(
            'steps',
            data.steps.map((step, position) =>
                position === index ? { ...step, ...changes } : step,
            ),
        );

    const move = <T,>(items: T[], from: number, to: number): T[] => {
        const copy = [...items];
        const [item] = copy.splice(from, 1);
        copy.splice(to, 0, item);

        return copy;
    };

    const toNumber = (value: string): number | null =>
        value === '' ? null : Number(value);

    const languageName =
        options.locales.find((locale) => locale.code === data.locale)?.native ??
        data.locale;

    return (
        <form onSubmit={submit} className="space-y-10" noValidate>
            <Section
                title={t('editor.section.texts')}
                description={t('editor.section.texts_help', {
                    language: languageName,
                })}
            >
                <Field
                    id="title"
                    label={t('editor.title')}
                    error={errors.title}
                >
                    <Input
                        id="title"
                        value={data.title}
                        maxLength={160}
                        required
                        aria-invalid={Boolean(errors.title)}
                        onChange={(event) =>
                            setData('title', event.target.value)
                        }
                    />
                </Field>
                <Field
                    id="summary"
                    label={t('editor.summary')}
                    hint={t('editor.summary_help')}
                    error={errors.summary}
                >
                    <Textarea
                        id="summary"
                        value={data.summary}
                        maxLength={300}
                        rows={2}
                        required
                        aria-invalid={Boolean(errors.summary)}
                        onChange={(event) =>
                            setData('summary', event.target.value)
                        }
                    />
                </Field>
                <Field
                    id="intro"
                    label={t('editor.intro')}
                    error={errors.intro}
                >
                    <Textarea
                        id="intro"
                        value={data.intro}
                        rows={4}
                        onChange={(event) =>
                            setData('intro', event.target.value)
                        }
                    />
                </Field>
                <Field id="tips" label={t('editor.tips')} error={errors.tips}>
                    <Textarea
                        id="tips"
                        value={data.tips}
                        rows={3}
                        onChange={(event) =>
                            setData('tips', event.target.value)
                        }
                    />
                </Field>
            </Section>

            <Section
                title={t('editor.section.details')}
                description={t('editor.section.details_help')}
            >
                <div className="grid gap-5 sm:grid-cols-2">
                    <Field
                        id="category_id"
                        label={t('editor.category')}
                        error={errors.category_id}
                    >
                        <select
                            id="category_id"
                            className={selectClassName}
                            value={data.category_id ?? ''}
                            onChange={(event) =>
                                setData(
                                    'category_id',
                                    toNumber(event.target.value),
                                )
                            }
                        >
                            <option value="">{t('editor.none')}</option>
                            {options.categories.map((category) => (
                                <option
                                    key={category.value}
                                    value={category.value}
                                >
                                    {category.label}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field
                        id="difficulty"
                        label={t('recipe.difficulty')}
                        error={errors.difficulty}
                    >
                        <select
                            id="difficulty"
                            className={selectClassName}
                            value={data.difficulty}
                            onChange={(event) =>
                                setData(
                                    'difficulty',
                                    event.target.value as Difficulty,
                                )
                            }
                        >
                            {options.difficulties.map((difficulty) => (
                                <option key={difficulty} value={difficulty}>
                                    {t(`recipe.difficulty.${difficulty}`)}
                                </option>
                            ))}
                        </select>
                    </Field>
                </div>
                <div className="grid grid-cols-2 gap-5 sm:grid-cols-4">
                    {(
                        [
                            ['prep_minutes', 'recipe.prep', 1440],
                            ['cook_minutes', 'recipe.cook', 1440],
                            ['rest_minutes', 'recipe.rest', 10080],
                            ['servings', 'recipe.servings', 50],
                        ] as const
                    ).map(([name, label, max]) => (
                        <Field
                            key={name}
                            id={name}
                            label={
                                name === 'servings'
                                    ? t(label)
                                    : `${t(label)} (${t('editor.minutes')})`
                            }
                            error={errors[name]}
                        >
                            <Input
                                id={name}
                                type="number"
                                inputMode="numeric"
                                min={name === 'servings' ? 1 : 0}
                                max={max}
                                value={data[name]}
                                aria-invalid={Boolean(errors[name])}
                                onChange={(event) =>
                                    setData(
                                        name,
                                        Number(event.target.value || 0),
                                    )
                                }
                            />
                        </Field>
                    ))}
                </div>
                {options.tags.length > 0 && (
                    <fieldset className="space-y-3">
                        <legend className="text-sm font-medium">
                            {t('editor.tags')}
                        </legend>
                        <div className="flex flex-wrap gap-2">
                            {options.tags.map((tag) => {
                                const checked = data.tags.includes(tag.value);

                                return (
                                    <label
                                        key={tag.value}
                                        className={cn(
                                            'inline-flex cursor-pointer items-center gap-2 rounded-full border px-3 py-1.5 text-sm transition-colors',
                                            checked
                                                ? 'border-paprika bg-paprika/10 text-foreground'
                                                : 'border-border text-muted-foreground hover:border-foreground/30',
                                        )}
                                    >
                                        <Checkbox
                                            checked={checked}
                                            onCheckedChange={(value) =>
                                                setData(
                                                    'tags',
                                                    value
                                                        ? [
                                                              ...data.tags,
                                                              tag.value,
                                                          ]
                                                        : data.tags.filter(
                                                              (id) =>
                                                                  id !==
                                                                  tag.value,
                                                          ),
                                                )
                                            }
                                        />
                                        {tag.label}
                                    </label>
                                );
                            })}
                        </div>
                        <InputError message={errors.tags} />
                    </fieldset>
                )}
            </Section>

            <Section
                title={t('recipe.ingredients')}
                description={t('editor.section.ingredients_help')}
            >
                <InputError message={errors.ingredients} />
                <ol className="space-y-4">
                    {data.ingredients.map((line, index) => {
                        const prefix = `ingredients.${index}`;

                        return (
                            <li
                                key={line.id ?? `new-${index}`}
                                className="grid gap-3 rounded-xl border border-border bg-card p-4 sm:grid-cols-[6rem_9rem_1fr]"
                            >
                                <Field
                                    id={`${prefix}.quantity`}
                                    label={t('editor.quantity')}
                                    error={fieldErrors[`${prefix}.quantity`]}
                                >
                                    <Input
                                        id={`${prefix}.quantity`}
                                        type="number"
                                        inputMode="decimal"
                                        step="any"
                                        min={0}
                                        value={line.quantity ?? ''}
                                        onChange={(event) =>
                                            setIngredient(index, {
                                                quantity: toNumber(
                                                    event.target.value,
                                                ),
                                            })
                                        }
                                    />
                                </Field>
                                <Field
                                    id={`${prefix}.unit`}
                                    label={t('editor.unit')}
                                    error={fieldErrors[`${prefix}.unit`]}
                                >
                                    <select
                                        id={`${prefix}.unit`}
                                        className={selectClassName}
                                        value={line.unit ?? ''}
                                        onChange={(event) =>
                                            setIngredient(index, {
                                                unit:
                                                    event.target.value || null,
                                            })
                                        }
                                    >
                                        <option value="">
                                            {t('editor.no_unit')}
                                        </option>
                                        {options.units.map((unit) => (
                                            <option
                                                key={unit.value}
                                                value={unit.value}
                                            >
                                                {unit.label}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                <Field
                                    id={`${prefix}.ingredient_id`}
                                    label={t('editor.ingredient')}
                                    error={
                                        fieldErrors[`${prefix}.ingredient_id`]
                                    }
                                >
                                    <select
                                        id={`${prefix}.ingredient_id`}
                                        className={selectClassName}
                                        value={line.ingredient_id ?? ''}
                                        required
                                        aria-invalid={Boolean(
                                            fieldErrors[
                                                `${prefix}.ingredient_id`
                                            ],
                                        )}
                                        onChange={(event) =>
                                            setIngredient(index, {
                                                ingredient_id: toNumber(
                                                    event.target.value,
                                                ),
                                            })
                                        }
                                    >
                                        <option value="" disabled>
                                            {t('editor.choose_ingredient')}
                                        </option>
                                        {options.ingredients.map(
                                            (ingredient) => (
                                                <option
                                                    key={ingredient.value}
                                                    value={ingredient.value}
                                                >
                                                    {ingredient.label}
                                                </option>
                                            ),
                                        )}
                                    </select>
                                </Field>
                                <div className="sm:col-span-3">
                                    <Field
                                        id={`${prefix}.note`}
                                        label={t('editor.note')}
                                        error={fieldErrors[`${prefix}.note`]}
                                    >
                                        <Input
                                            id={`${prefix}.note`}
                                            value={line.note}
                                            maxLength={160}
                                            placeholder={t(
                                                'editor.note_placeholder',
                                            )}
                                            onChange={(event) =>
                                                setIngredient(index, {
                                                    note: event.target.value,
                                                })
                                            }
                                        />
                                    </Field>
                                </div>
                                <div className="flex flex-wrap items-center justify-between gap-3 sm:col-span-3">
                                    <label className="inline-flex items-center gap-2 text-sm">
                                        <Checkbox
                                            checked={line.is_optional}
                                            onCheckedChange={(value) =>
                                                setIngredient(index, {
                                                    is_optional: value === true,
                                                })
                                            }
                                        />
                                        {t('editor.optional')}
                                    </label>
                                    <RowActions
                                        index={index}
                                        count={data.ingredients.length}
                                        onMove={(to) =>
                                            setData(
                                                'ingredients',
                                                move(
                                                    data.ingredients,
                                                    index,
                                                    to,
                                                ),
                                            )
                                        }
                                        onRemove={() =>
                                            setData(
                                                'ingredients',
                                                data.ingredients.filter(
                                                    (_, position) =>
                                                        position !== index,
                                                ),
                                            )
                                        }
                                    />
                                </div>
                            </li>
                        );
                    })}
                </ol>
                <Button
                    type="button"
                    variant="outline"
                    onClick={() =>
                        setData('ingredients', [
                            ...data.ingredients,
                            {
                                id: null,
                                ingredient_id: null,
                                quantity: null,
                                unit: null,
                                note: '',
                                is_optional: false,
                            },
                        ])
                    }
                >
                    <Plus aria-hidden="true" />
                    {t('editor.add_ingredient')}
                </Button>
            </Section>

            <Section
                title={t('recipe.steps')}
                description={t('editor.section.steps_help')}
            >
                <InputError message={errors.steps} />
                <ol className="space-y-4">
                    {data.steps.map((step, index) => {
                        const prefix = `steps.${index}`;

                        return (
                            <li
                                key={step.id ?? `new-${index}`}
                                className="grid gap-3 rounded-xl border border-border bg-card p-4 sm:grid-cols-[1fr_9rem]"
                            >
                                <Field
                                    id={`${prefix}.instruction`}
                                    label={t('editor.step', {
                                        number: index + 1,
                                    })}
                                    error={fieldErrors[`${prefix}.instruction`]}
                                >
                                    <Textarea
                                        id={`${prefix}.instruction`}
                                        value={step.instruction}
                                        rows={3}
                                        maxLength={2000}
                                        required
                                        aria-invalid={Boolean(
                                            fieldErrors[
                                                `${prefix}.instruction`
                                            ],
                                        )}
                                        onChange={(event) =>
                                            setStep(index, {
                                                instruction: event.target.value,
                                            })
                                        }
                                    />
                                </Field>
                                <Field
                                    id={`${prefix}.duration_minutes`}
                                    label={`${t('editor.duration')} (${t('editor.minutes')})`}
                                    error={
                                        fieldErrors[
                                            `${prefix}.duration_minutes`
                                        ]
                                    }
                                >
                                    <Input
                                        id={`${prefix}.duration_minutes`}
                                        type="number"
                                        inputMode="numeric"
                                        min={0}
                                        max={1440}
                                        value={step.duration_minutes ?? ''}
                                        onChange={(event) =>
                                            setStep(index, {
                                                duration_minutes: toNumber(
                                                    event.target.value,
                                                ),
                                            })
                                        }
                                    />
                                </Field>
                                <div className="flex justify-end sm:col-span-2">
                                    <RowActions
                                        index={index}
                                        count={data.steps.length}
                                        onMove={(to) =>
                                            setData(
                                                'steps',
                                                move(data.steps, index, to),
                                            )
                                        }
                                        onRemove={() =>
                                            setData(
                                                'steps',
                                                data.steps.filter(
                                                    (_, position) =>
                                                        position !== index,
                                                ),
                                            )
                                        }
                                    />
                                </div>
                            </li>
                        );
                    })}
                </ol>
                <Button
                    type="button"
                    variant="outline"
                    onClick={() =>
                        setData('steps', [
                            ...data.steps,
                            {
                                id: null,
                                instruction: '',
                                duration_minutes: null,
                            },
                        ])
                    }
                >
                    <Plus aria-hidden="true" />
                    {t('editor.add_step')}
                </Button>
            </Section>

            <div className="sticky bottom-0 -mx-4 flex items-center justify-end gap-3 border-t border-border bg-background/95 px-4 py-4 backdrop-blur">
                {form.recentlySuccessful && (
                    <p className="text-sm text-muted-foreground" role="status">
                        {t('account.recipes.saved')}
                    </p>
                )}
                <Button type="submit" disabled={processing}>
                    {t('editor.save')}
                </Button>
            </div>
        </form>
    );
}

function Section({
    title,
    description,
    children,
}: {
    title: string;
    description?: string;
    children: ReactNode;
}) {
    return (
        <section className="grid gap-6 lg:grid-cols-[16rem_1fr]">
            <div className="space-y-1">
                <h2 className="font-display text-xl font-semibold">{title}</h2>
                {description && (
                    <p className="text-sm text-muted-foreground">
                        {description}
                    </p>
                )}
            </div>
            <div className="space-y-5">{children}</div>
        </section>
    );
}

function Field({
    id,
    label,
    hint,
    error,
    children,
}: {
    id: string;
    label: string;
    hint?: string;
    error?: string;
    children: ReactNode;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>{label}</Label>
            {children}
            {hint && <p className="text-xs text-muted-foreground">{hint}</p>}
            <InputError message={error} />
        </div>
    );
}

function RowActions({
    index,
    count,
    onMove,
    onRemove,
}: {
    index: number;
    count: number;
    onMove: (to: number) => void;
    onRemove: () => void;
}) {
    const { t } = useTranslations();

    return (
        <div className="flex gap-1">
            <Button
                type="button"
                size="icon"
                variant="ghost"
                disabled={index === 0}
                onClick={() => onMove(index - 1)}
                aria-label={t('editor.move_up')}
            >
                <ArrowUp aria-hidden="true" />
            </Button>
            <Button
                type="button"
                size="icon"
                variant="ghost"
                disabled={index === count - 1}
                onClick={() => onMove(index + 1)}
                aria-label={t('editor.move_down')}
            >
                <ArrowDown aria-hidden="true" />
            </Button>
            <Button
                type="button"
                size="icon"
                variant="ghost"
                onClick={onRemove}
                aria-label={t('editor.remove')}
            >
                <Trash2 aria-hidden="true" />
            </Button>
        </div>
    );
}
