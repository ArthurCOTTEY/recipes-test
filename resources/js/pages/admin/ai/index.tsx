import {
    Head,
    Link,
    router,
    setLayoutProps,
    useForm,
    usePoll,
} from '@inertiajs/react';
import {
    Pencil,
    Plus,
    RotateCcw,
    Sparkles,
    Trash2,
    TriangleAlert,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import type { FormEvent } from 'react';

import { AiPlanForm } from '@/components/admin/ai-plan-form';
import { AiQualityReport } from '@/components/admin/ai-quality-report';
import { LocaleChips } from '@/components/admin/locale-chips';
import InputError from '@/components/input-error';
import { PaginationNav } from '@/components/site/pagination-nav';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslations } from '@/hooks/use-translations';
import { selectClassName } from '@/lib/form-styles';
import { cn } from '@/lib/utils';
import { index } from '@/routes/admin/ai';
import { retry } from '@/routes/admin/ai/generations';
import { destroy as destroyPlan } from '@/routes/admin/ai/plans';
import { store as generate } from '@/routes/admin/ai/recipes';
import type {
    AiBudget,
    AiCosts,
    AiGenerationRow,
    AiGenerationStatus,
    AiProductionPlanRow,
    AiProviderState,
    LocaleOption,
    Paginated,
} from '@/types';

type Props = {
    provider: AiProviderState;
    budget: AiBudget;
    costs: AiCosts;
    filters: { status: string | null; type: string | null };
    generations: Paginated<AiGenerationRow>;
    plans: AiProductionPlanRow[];
    locales: LocaleOption[];
    statuses: AiGenerationStatus[];
    types: string[];
};

const statusTone: Record<AiGenerationStatus, string> = {
    pending: 'bg-muted text-muted-foreground',
    running: 'bg-saffron/30 text-ink',
    succeeded: 'bg-sage text-ink',
    failed: 'bg-destructive/15 text-destructive',
    skipped_budget: 'bg-plum/15 text-plum',
    disabled: 'bg-muted text-muted-foreground',
};

export default function AiIndex({
    provider,
    budget,
    costs,
    filters,
    generations,
    plans,
    locales,
    statuses,
    types,
}: Props) {
    const { t, locale } = useTranslations();
    const [editing, setEditing] = useState<number | 'new' | null>(null);
    const [expanded, setExpanded] = useState<number | null>(null);

    setLayoutProps({
        breadcrumbs: [{ title: t('ai.title'), href: index() }],
    });

    const money = new Intl.NumberFormat(locale, {
        style: 'currency',
        currency: 'USD',
        maximumFractionDigits: 4,
    });
    const dateFormatter = new Intl.DateTimeFormat(locale, {
        dateStyle: 'short',
        timeStyle: 'short',
    });

    const busy = generations.data.some(
        (row) => row.status === 'pending' || row.status === 'running',
    );
    const { start, stop } = usePoll(
        4000,
        { only: ['generations', 'budget', 'costs'] },
        { autoStart: false },
    );

    useEffect(() => {
        if (busy) {
            start();
        } else {
            stop();
        }

        return stop;
    }, [busy, start, stop]);

    const form = useForm({
        theme: '',
        locale: locales[0]?.code ?? 'fr',
        locales: [] as string[],
        with_image: false,
        auto_publish: false,
    });

    const onGenerate = (event: FormEvent) => {
        event.preventDefault();
        form.submit(generate(), {
            preserveScroll: true,
            onSuccess: () => form.reset('theme'),
        });
    };

    const filterLink = (key: 'status' | 'type', value: string | null) =>
        index({
            query: Object.fromEntries(
                Object.entries({ ...filters, [key]: value }).filter(
                    ([, item]) => item !== null,
                ),
            ),
        });

    const meters = [
        {
            label: t('ai.budget.today'),
            spent: budget.today,
            limit: budget.daily_limit,
        },
        {
            label: t('ai.budget.month'),
            spent: budget.month,
            limit: budget.monthly_limit,
        },
    ];

    return (
        <>
            <Head title={t('ai.title')} />
            <div className="mx-auto w-full max-w-6xl space-y-10 p-4 md:p-8">
                <header className="space-y-1">
                    <h1 className="font-display text-3xl font-semibold tracking-tight">
                        {t('ai.title')}
                    </h1>
                    <p className="text-muted-foreground">{t('ai.subtitle')}</p>
                </header>

                <section className="grid gap-4 md:grid-cols-3">
                    <div className="space-y-2 rounded-2xl border border-border bg-card p-5">
                        <h2 className="text-sm font-medium text-muted-foreground">
                            {t('ai.provider.title')}
                        </h2>
                        <p className="font-display text-2xl font-semibold">
                            {provider.name}
                        </p>
                        <p className="text-sm text-muted-foreground">
                            {provider.textModel} · {provider.imageModel}
                        </p>
                        {provider.unavailableReason ? (
                            <p className="flex items-start gap-2 text-sm text-destructive">
                                <TriangleAlert
                                    className="mt-0.5 size-4 shrink-0"
                                    aria-hidden="true"
                                />
                                {t(
                                    `ai.provider.reasons.${provider.unavailableReason}`,
                                )}
                            </p>
                        ) : (
                            <p className="text-sm">
                                {provider.autoPublish
                                    ? t('ai.provider.auto_publish_on')
                                    : t('ai.provider.auto_publish_off')}
                            </p>
                        )}
                    </div>

                    {meters.map((meter) => {
                        const ratio =
                            meter.limit > 0
                                ? Math.min(1, meter.spent / meter.limit)
                                : 0;

                        return (
                            <div
                                key={meter.label}
                                className="space-y-3 rounded-2xl border border-border bg-card p-5"
                            >
                                <h2 className="text-sm font-medium text-muted-foreground">
                                    {meter.label}
                                </h2>
                                <p className="font-display text-2xl font-semibold tabular-nums">
                                    {money.format(meter.spent)}
                                    <span className="text-base font-normal text-muted-foreground">
                                        {' / '}
                                        {meter.limit > 0
                                            ? money.format(meter.limit)
                                            : t('ai.budget.none')}
                                    </span>
                                </p>
                                <div
                                    className="h-2 overflow-hidden rounded-full bg-muted"
                                    role="meter"
                                    aria-label={meter.label}
                                    aria-valuemin={0}
                                    aria-valuemax={meter.limit}
                                    aria-valuenow={meter.spent}
                                >
                                    <div
                                        className={cn(
                                            'h-full rounded-full',
                                            ratio >= 0.9
                                                ? 'bg-destructive'
                                                : 'bg-paprika',
                                        )}
                                        style={{ width: `${ratio * 100}%` }}
                                    />
                                </div>
                            </div>
                        );
                    })}
                </section>

                <section className="space-y-4">
                    <h2 className="font-display text-xl font-semibold">
                        {t('ai.form.title')}
                    </h2>
                    <form
                        onSubmit={onGenerate}
                        className="space-y-4 rounded-2xl border border-border bg-card p-5"
                    >
                        <div className="grid gap-4 sm:grid-cols-[1fr_12rem]">
                            <div className="grid gap-1.5">
                                <Label htmlFor="ai-theme">
                                    {t('ai.form.theme')}
                                </Label>
                                <Input
                                    id="ai-theme"
                                    value={form.data.theme}
                                    placeholder={t('ai.form.theme_placeholder')}
                                    onChange={(event) =>
                                        form.setData(
                                            'theme',
                                            event.target.value,
                                        )
                                    }
                                    required
                                />
                                <InputError message={form.errors.theme} />
                            </div>
                            <div className="grid gap-1.5">
                                <Label htmlFor="ai-locale">
                                    {t('ai.form.source_locale')}
                                </Label>
                                <select
                                    id="ai-locale"
                                    className={selectClassName}
                                    value={form.data.locale}
                                    onChange={(event) =>
                                        form.setData(
                                            'locale',
                                            event.target.value,
                                        )
                                    }
                                >
                                    {locales.map((option) => (
                                        <option
                                            key={option.code}
                                            value={option.code}
                                        >
                                            {option.native}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        </div>
                        <div className="grid gap-1.5">
                            <span className="text-sm font-medium">
                                {t('ai.form.translations')}
                            </span>
                            <LocaleChips
                                options={locales}
                                exclude={form.data.locale}
                                value={form.data.locales}
                                onChange={(value) =>
                                    form.setData('locales', value)
                                }
                            />
                        </div>
                        <div className="flex flex-wrap items-center justify-between gap-4">
                            <div className="flex flex-wrap gap-4">
                                <label className="inline-flex items-center gap-2 text-sm">
                                    <Checkbox
                                        checked={form.data.with_image}
                                        onCheckedChange={(state) =>
                                            form.setData(
                                                'with_image',
                                                state === true,
                                            )
                                        }
                                    />
                                    {t('ai.form.with_image')}
                                </label>
                                <label className="inline-flex items-center gap-2 text-sm">
                                    <Checkbox
                                        checked={form.data.auto_publish}
                                        onCheckedChange={(state) =>
                                            form.setData(
                                                'auto_publish',
                                                state === true,
                                            )
                                        }
                                    />
                                    {t('ai.form.auto_publish')}
                                </label>
                            </div>
                            <Button
                                type="submit"
                                disabled={
                                    form.processing ||
                                    provider.unavailableReason !== null
                                }
                            >
                                <Sparkles aria-hidden="true" />
                                {t('ai.form.submit')}
                            </Button>
                        </div>
                        <p className="text-xs text-muted-foreground">
                            {t('ai.form.help')}
                        </p>
                    </form>
                </section>

                <section className="space-y-4">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h2 className="font-display text-xl font-semibold">
                            {t('ai.history.title')}
                        </h2>
                        <div className="flex flex-wrap gap-2">
                            <select
                                aria-label={t('ai.history.status')}
                                className={cn(selectClassName, 'w-auto')}
                                value={filters.status ?? ''}
                                onChange={(event) =>
                                    router.visit(
                                        filterLink(
                                            'status',
                                            event.target.value || null,
                                        ),
                                    )
                                }
                            >
                                <option value="">
                                    {t('ai.history.all_statuses')}
                                </option>
                                {statuses.map((status) => (
                                    <option key={status} value={status}>
                                        {t(`ai.status.${status}`)}
                                    </option>
                                ))}
                            </select>
                            <select
                                aria-label={t('ai.history.type')}
                                className={cn(selectClassName, 'w-auto')}
                                value={filters.type ?? ''}
                                onChange={(event) =>
                                    router.visit(
                                        filterLink(
                                            'type',
                                            event.target.value || null,
                                        ),
                                    )
                                }
                            >
                                <option value="">
                                    {t('ai.history.all_types')}
                                </option>
                                {types.map((type) => (
                                    <option key={type} value={type}>
                                        {t(`ai.type.${type}`)}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </div>

                    {generations.data.length === 0 ? (
                        <p className="rounded-2xl border border-dashed border-border px-6 py-12 text-center text-muted-foreground">
                            {t('ai.history.empty')}
                        </p>
                    ) : (
                        <div className="overflow-x-auto rounded-2xl border border-border bg-card">
                            <table className="w-full text-sm">
                                <thead className="border-b border-border text-left text-xs text-muted-foreground">
                                    <tr>
                                        <th className="px-4 py-3 font-medium">
                                            {t('ai.history.date')}
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            {t('ai.history.type')}
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            {t('ai.history.subject')}
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            {t('ai.history.status')}
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            {t('ai.history.tokens')}
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            {t('ai.history.cost')}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {generations.data.map((row) => (
                                        <tr key={row.id} className="align-top">
                                            <td className="px-4 py-3 whitespace-nowrap text-muted-foreground tabular-nums">
                                                {row.createdAt
                                                    ? dateFormatter.format(
                                                          new Date(
                                                              row.createdAt,
                                                          ),
                                                      )
                                                    : ''}
                                            </td>
                                            <td className="px-4 py-3 whitespace-nowrap">
                                                {t(`ai.type.${row.type}`)}
                                                {row.locale && (
                                                    <Badge
                                                        variant="outline"
                                                        className="ml-2"
                                                    >
                                                        {row.locale.toUpperCase()}
                                                    </Badge>
                                                )}
                                            </td>
                                            <td className="max-w-sm px-4 py-3">
                                                {row.recipe ? (
                                                    <Link
                                                        href={
                                                            row.recipe.editUrl
                                                        }
                                                        className="font-medium underline-offset-4 hover:underline"
                                                    >
                                                        {row.recipe.title}
                                                    </Link>
                                                ) : (
                                                    <span className="text-muted-foreground">
                                                        {row.theme}
                                                    </span>
                                                )}
                                                {row.error && (
                                                    <p className="mt-1 text-xs break-words text-destructive">
                                                        {row.error}
                                                    </p>
                                                )}
                                                {row.quality && (
                                                    <button
                                                        type="button"
                                                        className="mt-1 block text-xs text-muted-foreground underline underline-offset-4"
                                                        aria-expanded={
                                                            expanded === row.id
                                                        }
                                                        onClick={() =>
                                                            setExpanded(
                                                                expanded ===
                                                                    row.id
                                                                    ? null
                                                                    : row.id,
                                                            )
                                                        }
                                                    >
                                                        {row.quality.passed
                                                            ? t(
                                                                  'ai.quality.passed',
                                                              )
                                                            : t(
                                                                  'ai.quality.failed',
                                                              )}
                                                    </button>
                                                )}
                                                {row.quality &&
                                                    expanded === row.id && (
                                                        <div className="mt-2">
                                                            <AiQualityReport
                                                                report={
                                                                    row.quality
                                                                }
                                                            />
                                                        </div>
                                                    )}
                                            </td>
                                            <td className="px-4 py-3">
                                                <span
                                                    className={cn(
                                                        'inline-flex rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap',
                                                        statusTone[row.status],
                                                    )}
                                                >
                                                    {t(
                                                        `ai.status.${row.status}`,
                                                    )}
                                                </span>
                                                {row.retryable && (
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="ghost"
                                                        className="mt-1 h-7 px-2 text-xs"
                                                        onClick={() =>
                                                            router.visit(
                                                                retry(row.id),
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                    >
                                                        <RotateCcw aria-hidden="true" />
                                                        {t('ai.retry')}
                                                    </Button>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-right whitespace-nowrap text-muted-foreground tabular-nums">
                                                {row.inputTokens} /{' '}
                                                {row.outputTokens}
                                            </td>
                                            <td className="px-4 py-3 text-right whitespace-nowrap tabular-nums">
                                                {money.format(row.costUsd)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                    <PaginationNav page={generations} />
                </section>

                <section className="space-y-4">
                    <h2 className="font-display text-xl font-semibold">
                        {t('ai.costs.title')}
                    </h2>
                    <div className="grid gap-6 lg:grid-cols-2">
                        {(
                            [
                                ['daily', t('ai.costs.daily')],
                                ['monthly', t('ai.costs.monthly')],
                            ] as const
                        ).map(([key, label]) => (
                            <div
                                key={key}
                                className="overflow-x-auto rounded-2xl border border-border bg-card"
                            >
                                <table className="w-full text-sm">
                                    <caption className="border-b border-border px-4 py-3 text-left text-sm font-medium">
                                        {label}
                                    </caption>
                                    <thead className="text-left text-xs text-muted-foreground">
                                        <tr>
                                            <th className="px-4 py-2 font-medium">
                                                {t('ai.costs.period')}
                                            </th>
                                            <th className="px-4 py-2 text-right font-medium">
                                                {t('ai.costs.count')}
                                            </th>
                                            <th className="px-4 py-2 text-right font-medium">
                                                {t('ai.costs.failed')}
                                            </th>
                                            <th className="px-4 py-2 text-right font-medium">
                                                {t('ai.history.cost')}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-border">
                                        {costs[key].length === 0 ? (
                                            <tr>
                                                <td
                                                    colSpan={4}
                                                    className="px-4 py-6 text-center text-muted-foreground"
                                                >
                                                    {t('ai.costs.empty')}
                                                </td>
                                            </tr>
                                        ) : (
                                            costs[key].map((row) => (
                                                <tr key={row.period}>
                                                    <td className="px-4 py-2 tabular-nums">
                                                        {row.period}
                                                    </td>
                                                    <td className="px-4 py-2 text-right tabular-nums">
                                                        {row.count}
                                                    </td>
                                                    <td className="px-4 py-2 text-right tabular-nums">
                                                        {row.failed}
                                                    </td>
                                                    <td className="px-4 py-2 text-right tabular-nums">
                                                        {money.format(row.cost)}
                                                    </td>
                                                </tr>
                                            ))
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        ))}
                    </div>
                </section>

                <section className="space-y-4">
                    <div className="flex items-center justify-between gap-3">
                        <div>
                            <h2 className="font-display text-xl font-semibold">
                                {t('ai.plans.title')}
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                {t('ai.plans.help')}
                            </p>
                        </div>
                        {editing === null && (
                            <Button
                                variant="outline"
                                onClick={() => setEditing('new')}
                            >
                                <Plus aria-hidden="true" />
                                {t('ai.plans.new')}
                            </Button>
                        )}
                    </div>

                    {editing === 'new' && (
                        <AiPlanForm
                            locales={locales}
                            onDone={() => setEditing(null)}
                        />
                    )}

                    {plans.length === 0 && editing !== 'new' ? (
                        <p className="rounded-2xl border border-dashed border-border px-6 py-10 text-center text-muted-foreground">
                            {t('ai.plans.empty')}
                        </p>
                    ) : (
                        <ul className="space-y-3">
                            {plans.map((plan) =>
                                editing === plan.id ? (
                                    <li key={plan.id}>
                                        <AiPlanForm
                                            plan={plan}
                                            locales={locales}
                                            onDone={() => setEditing(null)}
                                        />
                                    </li>
                                ) : (
                                    <li
                                        key={plan.id}
                                        className="flex flex-wrap items-start justify-between gap-4 rounded-2xl border border-border bg-card p-5"
                                    >
                                        <div className="min-w-0 space-y-1">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <h3 className="font-semibold">
                                                    {plan.name}
                                                </h3>
                                                <Badge
                                                    variant={
                                                        plan.isActive
                                                            ? 'default'
                                                            : 'outline'
                                                    }
                                                >
                                                    {plan.isActive
                                                        ? t('ai.plans.active')
                                                        : t(
                                                              'ai.plans.inactive',
                                                          )}
                                                </Badge>
                                            </div>
                                            <p className="text-sm text-muted-foreground">
                                                {t('ai.plans.summary', {
                                                    count: String(
                                                        plan.recipesPerRun,
                                                    ),
                                                    source: plan.sourceLocale.toUpperCase(),
                                                    locales:
                                                        plan.locales
                                                            .map((code) =>
                                                                code.toUpperCase(),
                                                            )
                                                            .join(', ') || '—',
                                                })}
                                            </p>
                                            <p className="text-sm text-muted-foreground">
                                                {plan.themes.join(' · ')}
                                            </p>
                                        </div>
                                        <div className="flex gap-1">
                                            <Button
                                                size="icon"
                                                variant="ghost"
                                                aria-label={t('ai.plans.edit')}
                                                onClick={() =>
                                                    setEditing(plan.id)
                                                }
                                            >
                                                <Pencil aria-hidden="true" />
                                            </Button>
                                            <Button
                                                size="icon"
                                                variant="ghost"
                                                aria-label={t(
                                                    'ai.plans.delete',
                                                )}
                                                onClick={() => {
                                                    if (
                                                        window.confirm(
                                                            t(
                                                                'ai.plans.delete_confirm',
                                                            ),
                                                        )
                                                    ) {
                                                        router.visit(
                                                            destroyPlan(
                                                                plan.id,
                                                            ),
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        );
                                                    }
                                                }}
                                            >
                                                <Trash2 aria-hidden="true" />
                                            </Button>
                                        </div>
                                    </li>
                                ),
                            )}
                        </ul>
                    )}
                </section>
            </div>
        </>
    );
}
