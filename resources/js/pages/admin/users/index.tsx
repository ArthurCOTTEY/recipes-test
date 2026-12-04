import { Form, Head, router, setLayoutProps } from '@inertiajs/react';
import { Ban, Search, ShieldCheck } from 'lucide-react';

import { PaginationNav } from '@/components/site/pagination-nav';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useTranslations } from '@/hooks/use-translations';
import { selectClassName } from '@/lib/form-styles';
import { cn } from '@/lib/utils';
import { index, update } from '@/routes/admin/users';
import type { AdminUserRow, Paginated, UserRole } from '@/types';

type Filters = { q: string; role: UserRole | null; status: 'banned' | null };

export default function AdminUsers({
    users,
    filters,
    roles,
}: {
    users: Paginated<AdminUserRow>;
    filters: Filters;
    roles: UserRole[];
}) {
    const { t, locale } = useTranslations();

    setLayoutProps({
        breadcrumbs: [{ title: t('admin.users.title'), href: index() }],
    });

    const dateFormatter = new Intl.DateTimeFormat(locale, {
        dateStyle: 'medium',
    });

    const visit = (changes: Partial<Filters>) =>
        router.visit(
            index({
                query: Object.fromEntries(
                    Object.entries({ ...filters, ...changes }).filter(
                        ([, value]) => value !== null && value !== '',
                    ),
                ),
            }),
        );

    const change = (
        user: AdminUserRow,
        data: Record<string, string | boolean>,
    ) => router.visit(update(user.id), { data, preserveScroll: true });

    return (
        <>
            <Head title={t('admin.users.title')} />
            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-8">
                <header className="space-y-1">
                    <h1 className="font-display text-3xl font-semibold tracking-tight">
                        {t('admin.users.title')}
                    </h1>
                    <p className="text-muted-foreground">
                        {t('admin.users.subtitle')}
                    </p>
                </header>

                <div className="flex flex-wrap items-center gap-2">
                    <Form
                        action={index()}
                        options={{ preserveState: true }}
                        transform={(data) => ({
                            ...Object.fromEntries(
                                Object.entries({
                                    role: filters.role,
                                    status: filters.status,
                                }).filter(([, value]) => value !== null),
                            ),
                            ...data,
                        })}
                        className="flex flex-1 gap-2"
                        role="search"
                    >
                        <Input
                            type="search"
                            name="q"
                            defaultValue={filters.q}
                            placeholder={t('admin.users.search')}
                            aria-label={t('admin.users.search')}
                            className="min-w-48 flex-1"
                        />
                        <Button type="submit" variant="outline">
                            <Search aria-hidden="true" />
                            <span className="sr-only">
                                {t('search.submit')}
                            </span>
                        </Button>
                    </Form>
                    <select
                        aria-label={t('admin.users.role')}
                        className={cn(selectClassName, 'w-auto')}
                        value={filters.role ?? ''}
                        onChange={(event) =>
                            visit({
                                role: (event.target.value ||
                                    null) as UserRole | null,
                            })
                        }
                    >
                        <option value="">{t('admin.users.all_roles')}</option>
                        {roles.map((role) => (
                            <option key={role} value={role}>
                                {t(`roles.${role}`)}
                            </option>
                        ))}
                    </select>
                    <select
                        aria-label={t('admin.users.status')}
                        className={cn(selectClassName, 'w-auto')}
                        value={filters.status ?? ''}
                        onChange={(event) =>
                            visit({
                                status:
                                    event.target.value === 'banned'
                                        ? 'banned'
                                        : null,
                            })
                        }
                    >
                        <option value="">
                            {t('admin.users.all_statuses')}
                        </option>
                        <option value="banned">
                            {t('admin.users.banned')}
                        </option>
                    </select>
                </div>

                <p className="text-sm text-muted-foreground" aria-live="polite">
                    {t('admin.users.count', { count: users.meta.total })}
                </p>

                {users.data.length === 0 ? (
                    <p className="rounded-2xl border border-dashed border-border px-6 py-16 text-center text-muted-foreground">
                        {t('admin.users.empty')}
                    </p>
                ) : (
                    <div className="overflow-x-auto rounded-2xl border border-border bg-card">
                        <table className="w-full text-sm">
                            <thead className="border-b border-border text-left text-xs text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        {t('admin.users.user')}
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        {t('admin.users.role')}
                                    </th>
                                    <th className="px-4 py-3 text-right font-medium">
                                        {t('admin.users.recipes')}
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        {t('admin.users.joined')}
                                    </th>
                                    <th className="px-4 py-3 text-right font-medium">
                                        <span className="sr-only">
                                            {t('admin.users.actions')}
                                        </span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {users.data.map((user) => (
                                    <tr
                                        key={user.id}
                                        className={cn(
                                            user.bannedAt && 'bg-muted/40',
                                        )}
                                    >
                                        <td className="px-4 py-3">
                                            <p className="font-medium">
                                                {user.name}
                                                {user.bannedAt && (
                                                    <Badge
                                                        variant="destructive"
                                                        className="ml-2"
                                                    >
                                                        {t(
                                                            'admin.users.banned',
                                                        )}
                                                    </Badge>
                                                )}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                @{user.username}
                                                {user.email &&
                                                    ` · ${user.email}`}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3">
                                            {user.can.changeRole ? (
                                                <select
                                                    aria-label={t(
                                                        'admin.users.role_of',
                                                        {
                                                            name: user.name,
                                                        },
                                                    )}
                                                    className={cn(
                                                        selectClassName,
                                                        'h-8 w-auto py-0',
                                                    )}
                                                    value={user.role}
                                                    onChange={(event) =>
                                                        change(user, {
                                                            role: event.target
                                                                .value,
                                                        })
                                                    }
                                                >
                                                    {roles.map((role) => (
                                                        <option
                                                            key={role}
                                                            value={role}
                                                        >
                                                            {t(`roles.${role}`)}
                                                        </option>
                                                    ))}
                                                </select>
                                            ) : (
                                                <Badge variant="outline">
                                                    {t(`roles.${user.role}`)}
                                                </Badge>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 text-right tabular-nums">
                                            {user.recipesCount}
                                        </td>
                                        <td className="px-4 py-3 whitespace-nowrap text-muted-foreground">
                                            {user.createdAt &&
                                                dateFormatter.format(
                                                    new Date(user.createdAt),
                                                )}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            {user.can.ban && (
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant={
                                                        user.bannedAt
                                                            ? 'outline'
                                                            : 'ghost'
                                                    }
                                                    onClick={() => {
                                                        if (
                                                            user.bannedAt ||
                                                            window.confirm(
                                                                t(
                                                                    'admin.users.ban_confirm',
                                                                    {
                                                                        name: user.name,
                                                                    },
                                                                ),
                                                            )
                                                        ) {
                                                            change(user, {
                                                                banned: !user.bannedAt,
                                                            });
                                                        }
                                                    }}
                                                >
                                                    {user.bannedAt ? (
                                                        <ShieldCheck aria-hidden="true" />
                                                    ) : (
                                                        <Ban aria-hidden="true" />
                                                    )}
                                                    {user.bannedAt
                                                        ? t('admin.users.unban')
                                                        : t('admin.users.ban')}
                                                </Button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
                <PaginationNav page={users} />
            </div>
        </>
    );
}
