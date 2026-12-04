import { Link, router, useForm } from '@inertiajs/react';
import { EyeOff, MessageCircle, Reply, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';

import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useTranslations } from '@/hooks/use-translations';
import { login } from '@/routes';
import { destroy } from '@/routes/account/comments';
import { store } from '@/routes/account/recipes/comments';
import { update as moderate } from '@/routes/admin/comments';
import type { RecipeComment, RecipeViewer } from '@/types';

type Props = {
    recipeId: number;
    comments: RecipeComment[];
    count: number;
    viewer: RecipeViewer | null;
};

/**
 * Comments of a recipe, rendered on the server. Bodies are plain text:
 * React escapes them, line breaks are kept with CSS.
 */
export function RecipeComments({ recipeId, comments, count, viewer }: Props) {
    const { t } = useTranslations();

    return (
        <section aria-labelledby="comments" className="space-y-8">
            <h2
                id="comments"
                className="flex items-center gap-2 font-display text-3xl font-semibold"
            >
                <MessageCircle
                    className="size-6 text-paprika"
                    aria-hidden="true"
                />
                {t('comments.title')}
                <span className="text-lg font-normal text-muted-foreground">
                    ({count})
                </span>
            </h2>

            {viewer?.canInteract ? (
                <CommentForm recipeId={recipeId} />
            ) : (
                !viewer && (
                    <p className="rounded-2xl border border-dashed border-border p-5 text-sm text-muted-foreground">
                        <Link
                            href={login()}
                            className="font-medium text-paprika underline-offset-4 hover:underline"
                        >
                            {t('comments.sign_in')}
                        </Link>
                    </p>
                )
            )}

            {comments.length === 0 ? (
                <p className="text-muted-foreground">{t('comments.empty')}</p>
            ) : (
                <ol className="space-y-6">
                    {comments.map((comment) => (
                        <li key={comment.id} className="space-y-4">
                            <CommentItem
                                comment={comment}
                                recipeId={recipeId}
                                canReply={Boolean(viewer?.canInteract)}
                            />
                            {comment.replies && comment.replies.length > 0 && (
                                <ol className="ml-6 space-y-4 border-l-2 border-border pl-5">
                                    {comment.replies.map((reply) => (
                                        <li key={reply.id}>
                                            <CommentItem
                                                comment={reply}
                                                recipeId={recipeId}
                                                canReply={false}
                                            />
                                        </li>
                                    ))}
                                </ol>
                            )}
                        </li>
                    ))}
                </ol>
            )}
        </section>
    );
}

function CommentItem({
    comment,
    recipeId,
    canReply,
}: {
    comment: RecipeComment;
    recipeId: number;
    canReply: boolean;
}) {
    const { t, locale } = useTranslations();
    const [replying, setReplying] = useState(false);
    const date = comment.createdAt
        ? new Intl.DateTimeFormat(locale, { dateStyle: 'medium' }).format(
              new Date(comment.createdAt),
          )
        : null;

    return (
        <article className="space-y-2">
            <header className="flex flex-wrap items-baseline gap-x-2 text-sm">
                {comment.author.url ? (
                    <Link
                        href={comment.author.url}
                        className="font-semibold hover:underline"
                    >
                        {comment.author.name}
                    </Link>
                ) : (
                    <span className="font-semibold">{comment.author.name}</span>
                )}
                {date && (
                    <time
                        dateTime={comment.createdAt ?? undefined}
                        className="text-muted-foreground"
                    >
                        {date}
                    </time>
                )}
                {comment.locale !== locale && (
                    <span className="rounded bg-muted px-1.5 text-xs text-muted-foreground uppercase">
                        {comment.locale}
                    </span>
                )}
            </header>
            <p
                lang={comment.locale}
                className="leading-relaxed whitespace-pre-line text-foreground/90"
            >
                {comment.body}
            </p>
            <div className="flex flex-wrap gap-1">
                {canReply && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={() => setReplying((value) => !value)}
                    >
                        <Reply aria-hidden="true" />
                        {t('comments.reply')}
                    </Button>
                )}
                {comment.can.moderate && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={() =>
                            router.visit(moderate(comment.id), {
                                data: { status: 'hidden' },
                                preserveScroll: true,
                            })
                        }
                    >
                        <EyeOff aria-hidden="true" />
                        {t('comments.hide')}
                    </Button>
                )}
                {comment.can.delete && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={() => {
                            if (window.confirm(t('comments.delete_confirm'))) {
                                router.visit(destroy(comment.id), {
                                    preserveScroll: true,
                                });
                            }
                        }}
                    >
                        <Trash2 aria-hidden="true" />
                        {t('comments.delete')}
                    </Button>
                )}
            </div>
            {replying && (
                <CommentForm
                    recipeId={recipeId}
                    parentId={comment.id}
                    onDone={() => setReplying(false)}
                />
            )}
        </article>
    );
}

function CommentForm({
    recipeId,
    parentId,
    onDone,
}: {
    recipeId: number;
    parentId?: number;
    onDone?: () => void;
}) {
    const { t, locale } = useTranslations();
    const form = useForm({
        body: '',
        locale,
        parent_id: parentId ?? null,
    });
    const id = parentId ? `reply-${parentId}` : 'comment-body';

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.submit(store(recipeId), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset('body');
                onDone?.();
            },
        });
    };

    return (
        <form onSubmit={submit} className="space-y-3">
            <Label htmlFor={id} className={parentId ? 'sr-only' : undefined}>
                {parentId ? t('comments.reply') : t('comments.write')}
            </Label>
            <Textarea
                id={id}
                value={form.data.body}
                rows={parentId ? 2 : 3}
                maxLength={2000}
                required
                placeholder={t('comments.placeholder')}
                onChange={(event) => form.setData('body', event.target.value)}
            />
            <InputError message={form.errors.body} />
            <Button
                type="submit"
                size="sm"
                disabled={form.processing || form.data.body.trim().length < 2}
            >
                {t('comments.publish')}
            </Button>
        </form>
    );
}
