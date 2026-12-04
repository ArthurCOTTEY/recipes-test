import { Head, Link, setLayoutProps } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useTranslations } from '@/hooks/use-translations';
import { dashboard } from '@/routes/admin';
import { index as aiIndex } from '@/routes/admin/ai';
import { index as commentsIndex } from '@/routes/admin/comments';
import { review } from '@/routes/admin/recipes';
import { index as usersIndex } from '@/routes/admin/users';
import type { AdminDashboardProps } from '@/types';

function StatCard({
    label,
    value,
    detail,
    href,
}: {
    label: string;
    value: ReactNode;
    detail?: ReactNode;
    href?: string;
}) {
    const body = (
        <>
            <p className="text-sm font-medium text-muted-foreground">{label}</p>
            <p className="font-display text-3xl font-semibold tabular-nums">
                {value}
            </p>
            {detail && (
                <p className="text-sm text-muted-foreground">{detail}</p>
            )}
        </>
    );

    const className =
        'block space-y-1 rounded-2xl border border-border bg-card p-5';

    return href ? (
        <Link
            href={href}
            className={`${className} transition-colors hover:border-foreground/30`}
        >
            {body}
        </Link>
    ) : (
        <div className={className}>{body}</div>
    );
}

export default function AdminDashboard({
    recipes,
    coverage,
    users,
    community,
    ai,
}: AdminDashboardProps) {
    const { t, locale } = useTranslations();

    setLayoutProps({
        breadcrumbs: [{ title: t('admin.dashboard.title'), href: dashboard() }],
    });

    const number = new Intl.NumberFormat(locale);
    const money = new Intl.NumberFormat(locale, {
        style: 'currency',
        currency: 'USD',
        maximumFractionDigits: 2,
    });

    return (
        <>
            <Head title={t('admin.dashboard.title')} />
            <div className="mx-auto w-full max-w-6xl space-y-10 p-4 md:p-8">
                <header className="space-y-1">
                    <h1 className="font-display text-3xl font-semibold tracking-tight">
                        {t('admin.dashboard.title')}
                    </h1>
                    <p className="text-muted-foreground">
                        {t('admin.dashboard.subtitle')}
                    </p>
                </header>

                <section className="space-y-4">
                    <h2 className="font-display text-xl font-semibold">
                        {t('admin.dashboard.recipes')}
                    </h2>
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                        {Object.entries(recipes).map(([status, count]) => (
                            <StatCard
                                key={status}
                                label={t(`recipe.status.${status}`)}
                                value={number.format(count)}
                                href={
                                    status === 'pending_review'
                                        ? review().url
                                        : undefined
                                }
                            />
                        ))}
                    </div>
                </section>

                <section className="space-y-4">
                    <h2 className="font-display text-xl font-semibold">
                        {t('admin.dashboard.coverage')}
                    </h2>
                    <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                        {coverage.map((item) => {
                            const ratio =
                                item.total > 0 ? item.count / item.total : 0;

                            return (
                                <li
                                    key={item.code}
                                    className="space-y-3 rounded-2xl border border-border bg-card p-5"
                                >
                                    <p className="text-sm font-medium text-muted-foreground">
                                        {item.native}
                                    </p>
                                    <p className="font-display text-2xl font-semibold tabular-nums">
                                        {number.format(item.count)}
                                        <span className="text-base font-normal text-muted-foreground">
                                            {' / '}
                                            {number.format(item.total)}
                                        </span>
                                    </p>
                                    <div
                                        className="h-2 overflow-hidden rounded-full bg-muted"
                                        role="meter"
                                        aria-label={item.native}
                                        aria-valuemin={0}
                                        aria-valuemax={item.total}
                                        aria-valuenow={item.count}
                                    >
                                        <div
                                            className="h-full rounded-full bg-paprika"
                                            style={{ width: `${ratio * 100}%` }}
                                        />
                                    </div>
                                </li>
                            );
                        })}
                    </ul>
                </section>

                <section className="space-y-4">
                    <h2 className="font-display text-xl font-semibold">
                        {t('admin.dashboard.community')}
                    </h2>
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <StatCard
                            label={t('admin.dashboard.users')}
                            value={number.format(users.total)}
                            detail={t('admin.dashboard.users_detail', {
                                new: number.format(users.lastWeek),
                                banned: number.format(users.banned),
                            })}
                            href={usersIndex().url}
                        />
                        <StatCard
                            label={t('admin.dashboard.ratings')}
                            value={number.format(community.ratings)}
                        />
                        <StatCard
                            label={t('admin.dashboard.comments')}
                            value={number.format(community.comments)}
                            detail={t('admin.dashboard.comments_detail', {
                                hidden: number.format(community.hiddenComments),
                            })}
                            href={commentsIndex().url}
                        />
                        {ai && (
                            <StatCard
                                label={t('admin.dashboard.ai')}
                                value={money.format(ai.budget.month)}
                                detail={t('admin.dashboard.ai_detail', {
                                    today: money.format(ai.budget.today),
                                    failed: number.format(ai.failedLastWeek),
                                })}
                                href={aiIndex().url}
                            />
                        )}
                    </div>
                </section>
            </div>
        </>
    );
}
