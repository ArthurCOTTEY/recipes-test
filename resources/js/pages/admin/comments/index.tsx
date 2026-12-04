import { Head, Link, router, setLayoutProps } from '@inertiajs/react';
import { Eye, EyeOff } from 'lucide-react';

import { PaginationNav } from '@/components/site/pagination-nav';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useTranslations } from '@/hooks/use-translations';
import { cn } from '@/lib/utils';
import { index, update } from '@/routes/admin/comments';
import type { ModerationComment, Paginated } from '@/types';

export default function CommentModeration({
    comments,
    filter,
}: {
    comments: Paginated<ModerationComment>;
    filter: 'visible' | 'hidden' | null;
}) {
    const { t, locale } = useTranslations();

    setLayoutProps({
        breadcrumbs: [{ title: t('admin.comments.title'), href: index() }],
    });

    const dateFormatter = new Intl.DateTimeFormat(locale, {
        dateStyle: 'medium',
        timeStyle: 'short',
    });

    const filters = [
        { value: null, label: t('admin.comments.all') },
        { value: 'visible', label: t('admin.comments.visible') },
        { value: 'hidden', label: t('admin.comments.hidden') },
    ] as const;

    return (
        <>
            <Head title={t('admin.comments.title')} />
            <div className="mx-auto w-full max-w-5xl space-y-6 p-4 md:p-8">
                <header className="space-y-1">
                    <h1 className="font-display text-3xl font-semibold tracking-tight">
                        {t('admin.comments.title')}
                    </h1>
                </header>

                <nav
                    className="flex gap-2"
                    aria-label={t('admin.comments.filter')}
                >
                    {filters.map((item) => (
                        <Link
                            key={item.label}
                            href={index({
                                query: item.value ? { status: item.value } : {},
                            })}
                            aria-current={
                                filter === item.value ? 'page' : undefined
                            }
                            className={cn(
                                'rounded-full border px-3 py-1 text-sm',
                                filter === item.value
                                    ? 'border-foreground bg-foreground text-background'
                                    : 'border-border',
                            )}
                        >
                            {item.label}
                        </Link>
                    ))}
                </nav>

                {comments.data.length === 0 ? (
                    <p className="rounded-2xl border border-dashed border-border px-6 py-16 text-center text-muted-foreground">
                        {t('admin.comments.empty')}
                    </p>
                ) : (
                    <ul className="divide-y divide-border rounded-2xl border border-border bg-card">
                        {comments.data.map((comment) => (
                            <li
                                key={comment.id}
                                className={cn(
                                    'space-y-2 p-5',
                                    comment.status === 'hidden' && 'opacity-60',
                                )}
                            >
                                <div className="flex flex-wrap items-center gap-2 text-sm">
                                    <span className="font-semibold">
                                        {comment.author}
                                    </span>
                                    <span className="text-muted-foreground">
                                        {comment.createdAt &&
                                            dateFormatter.format(
                                                new Date(comment.createdAt),
                                            )}
                                    </span>
                                    <Badge variant="outline">
                                        {comment.locale.toUpperCase()}
                                    </Badge>
                                    {comment.status === 'hidden' && (
                                        <Badge variant="secondary">
                                            {t('admin.comments.hidden')}
                                        </Badge>
                                    )}
                                    {comment.recipe.title &&
                                        (comment.recipe.url ? (
                                            <a
                                                href={comment.recipe.url}
                                                className="text-paprika hover:underline"
                                            >
                                                {comment.recipe.title}
                                            </a>
                                        ) : (
                                            <span>{comment.recipe.title}</span>
                                        ))}
                                </div>
                                <p
                                    lang={comment.locale}
                                    className="whitespace-pre-line"
                                >
                                    {comment.body}
                                </p>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    onClick={() =>
                                        router.visit(update(comment.id), {
                                            data: {
                                                status:
                                                    comment.status === 'hidden'
                                                        ? 'visible'
                                                        : 'hidden',
                                            },
                                            preserveScroll: true,
                                        })
                                    }
                                >
                                    {comment.status === 'hidden' ? (
                                        <Eye aria-hidden="true" />
                                    ) : (
                                        <EyeOff aria-hidden="true" />
                                    )}
                                    {comment.status === 'hidden'
                                        ? t('admin.comments.restore')
                                        : t('comments.hide')}
                                </Button>
                            </li>
                        ))}
                    </ul>
                )}

                <PaginationNav page={comments} />
            </div>
        </>
    );
}
