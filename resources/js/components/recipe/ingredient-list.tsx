import { Minus, Plus } from 'lucide-react';
import { useState } from 'react';

import { Button } from '@/components/ui/button';
import { useTranslations } from '@/hooks/use-translations';
import { formatQuantity, unitLabel } from '@/lib/format';
import type { RecipeIngredientLine } from '@/types';

type Props = {
    ingredients: RecipeIngredientLine[];
    servings: number;
};

/**
 * Ingredients with a servings stepper. Quantities scale proportionally;
 * units and names come from the server and are never altered.
 */
export function IngredientList({ ingredients, servings }: Props) {
    const { t, locale } = useTranslations();
    const [count, setCount] = useState(servings);
    const ratio = count / servings;

    const groups = ingredients.reduce<Map<string, RecipeIngredientLine[]>>(
        (map, line) => {
            const key = line.group ?? '';
            map.set(key, [...(map.get(key) ?? []), line]);

            return map;
        },
        new Map(),
    );

    return (
        <section
            aria-labelledby="ingredients-title"
            className="rounded-3xl bg-parchment p-6 md:p-8"
        >
            <div className="mb-6 flex items-center justify-between gap-4">
                <h2
                    id="ingredients-title"
                    className="font-display text-3xl font-semibold"
                >
                    {t('recipe.ingredients')}
                </h2>
                <div className="flex items-center gap-1 rounded-full bg-background p-1">
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        className="size-8 rounded-full"
                        onClick={() =>
                            setCount((value) => Math.max(1, value - 1))
                        }
                        disabled={count <= 1}
                        aria-label={t('recipe.decrease_servings')}
                    >
                        <Minus aria-hidden="true" />
                    </Button>
                    <output
                        aria-live="polite"
                        className="min-w-24 text-center text-sm font-semibold"
                    >
                        {t('recipe.for_servings', { count })}
                    </output>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        className="size-8 rounded-full"
                        onClick={() =>
                            setCount((value) => Math.min(99, value + 1))
                        }
                        aria-label={t('recipe.increase_servings')}
                    >
                        <Plus aria-hidden="true" />
                    </Button>
                </div>
            </div>

            {[...groups.entries()].map(([group, lines]) => (
                <div key={group || 'default'} className="mb-4 last:mb-0">
                    {group && (
                        <h3 className="mb-2 text-xs font-semibold tracking-[0.18em] text-paprika uppercase">
                            {group}
                        </h3>
                    )}
                    <ul className="divide-y divide-border/70">
                        {lines.map((line) => {
                            const quantity =
                                line.quantity !== null
                                    ? line.quantity * ratio
                                    : null;

                            return (
                                <li
                                    key={line.id}
                                    className="grid grid-cols-[6.5rem_1fr] gap-3 py-3"
                                >
                                    <span className="font-semibold tabular-nums">
                                        {quantity !== null &&
                                            formatQuantity(quantity, locale)}
                                        {quantity !== null &&
                                            line.unitForms && (
                                                <>
                                                    {' '}
                                                    {unitLabel(
                                                        line.unitForms,
                                                        quantity,
                                                        locale,
                                                    )}
                                                </>
                                            )}
                                    </span>
                                    <span>
                                        {line.name}
                                        {line.note && (
                                            <span className="text-muted-foreground">
                                                , {line.note}
                                            </span>
                                        )}
                                        {line.isOptional && (
                                            <span className="text-muted-foreground">
                                                {' '}
                                                ({t('recipe.optional')})
                                            </span>
                                        )}
                                    </span>
                                </li>
                            );
                        })}
                    </ul>
                </div>
            ))}
        </section>
    );
}
