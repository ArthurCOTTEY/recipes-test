import { router, useForm, usePoll } from '@inertiajs/react';
import { ImagePlus, Loader2, Star, Trash2 } from 'lucide-react';
import { useEffect, useRef } from 'react';
import type { FormEvent } from 'react';

import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslations } from '@/hooks/use-translations';
import { cn } from '@/lib/utils';
import { destroy, store, update } from '@/routes/account/recipes/images';
import type { EditorImage } from '@/types';

type Props = {
    recipeId: number;
    locale: string;
    images: EditorImage[];
};

/**
 * Photo manager of the recipe editor. Uploads are re-encoded on the server
 * (WebP variants); the list refreshes until processing is over.
 */
export function RecipePhotos({ recipeId, locale, images }: Props) {
    const { t } = useTranslations();
    const fileInput = useRef<HTMLInputElement>(null);
    const upload = useForm<{ image: File | null; alt: string; locale: string }>(
        { image: null, alt: '', locale },
    );
    const isProcessing = images.some((image) => image.processing);

    const { start, stop } = usePoll(
        3000,
        { only: ['images'] },
        { autoStart: false },
    );

    useEffect(() => {
        if (isProcessing) {
            start();
        } else {
            stop();
        }

        return stop;
    }, [isProcessing, start, stop]);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        upload.submit(store(recipeId), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                upload.reset();

                if (fileInput.current) {
                    fileInput.current.value = '';
                }
            },
        });
    };

    const save = (image: EditorImage, changes: Partial<EditorImage>) =>
        router.visit(update({ recipe: recipeId, image: image.id }), {
            data: {
                locale,
                alt: changes.alt ?? image.alt,
                is_cover: changes.isCover ?? false,
            },
            preserveScroll: true,
            only: ['images'],
        });

    return (
        <section className="grid gap-6 lg:grid-cols-[16rem_1fr]">
            <div className="space-y-1">
                <h2 className="font-display text-xl font-semibold">
                    {t('editor.images.title')}
                </h2>
                <p className="text-sm text-muted-foreground">
                    {t('editor.images.help')}
                </p>
            </div>

            <div className="space-y-5">
                {images.length > 0 && (
                    <ul className="grid gap-4 sm:grid-cols-2">
                        {images.map((image) => (
                            <li
                                key={image.id}
                                className={cn(
                                    'overflow-hidden rounded-xl border bg-card',
                                    image.isCover
                                        ? 'border-paprika ring-2 ring-paprika/30'
                                        : 'border-border',
                                )}
                            >
                                <div className="flex aspect-[4/3] items-center justify-center bg-muted">
                                    {image.url ? (
                                        <img
                                            src={image.url}
                                            alt={image.alt}
                                            className="size-full object-cover"
                                            loading="lazy"
                                        />
                                    ) : (
                                        <p
                                            className="flex items-center gap-2 text-sm text-muted-foreground"
                                            role="status"
                                        >
                                            <Loader2
                                                className="size-4 animate-spin"
                                                aria-hidden="true"
                                            />
                                            {t('editor.images.processing')}
                                        </p>
                                    )}
                                </div>
                                <div className="space-y-3 p-3">
                                    <div className="grid gap-1.5">
                                        <Label htmlFor={`alt-${image.id}`}>
                                            {t('editor.images.alt')}
                                        </Label>
                                        <Input
                                            id={`alt-${image.id}`}
                                            defaultValue={image.alt}
                                            maxLength={160}
                                            onBlur={(event) => {
                                                if (
                                                    event.target.value !==
                                                    image.alt
                                                ) {
                                                    save(image, {
                                                        alt: event.target.value,
                                                    });
                                                }
                                            }}
                                        />
                                    </div>
                                    <div className="flex items-center justify-between gap-2">
                                        {image.isCover ? (
                                            <span className="inline-flex items-center gap-1.5 text-sm font-medium text-paprika">
                                                <Star
                                                    className="size-4 fill-current"
                                                    aria-hidden="true"
                                                />
                                                {t('editor.images.cover')}
                                            </span>
                                        ) : (
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="ghost"
                                                onClick={() =>
                                                    save(image, {
                                                        isCover: true,
                                                    })
                                                }
                                            >
                                                <Star aria-hidden="true" />
                                                {t('editor.images.make_cover')}
                                            </Button>
                                        )}
                                        <Button
                                            type="button"
                                            size="icon"
                                            variant="ghost"
                                            aria-label={t(
                                                'editor.images.delete',
                                            )}
                                            onClick={() => {
                                                if (
                                                    window.confirm(
                                                        t(
                                                            'editor.images.delete_confirm',
                                                        ),
                                                    )
                                                ) {
                                                    router.visit(
                                                        destroy({
                                                            recipe: recipeId,
                                                            image: image.id,
                                                        }),
                                                        {
                                                            preserveScroll: true,
                                                            only: ['images'],
                                                        },
                                                    );
                                                }
                                            }}
                                        >
                                            <Trash2 aria-hidden="true" />
                                        </Button>
                                    </div>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}

                <form
                    onSubmit={submit}
                    className="space-y-4 rounded-xl border border-dashed border-border p-4"
                >
                    <div className="grid gap-1.5">
                        <Label htmlFor="photo">{t('editor.images.file')}</Label>
                        <Input
                            id="photo"
                            ref={fileInput}
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            onChange={(event) =>
                                upload.setData(
                                    'image',
                                    event.target.files?.[0] ?? null,
                                )
                            }
                        />
                        <p className="text-xs text-muted-foreground">
                            {t('editor.images.constraints')}
                        </p>
                        <InputError message={upload.errors.image} />
                    </div>
                    <div className="grid gap-1.5">
                        <Label htmlFor="photo-alt">
                            {t('editor.images.alt')}
                        </Label>
                        <Input
                            id="photo-alt"
                            value={upload.data.alt}
                            maxLength={160}
                            placeholder={t('editor.images.alt_placeholder')}
                            onChange={(event) =>
                                upload.setData('alt', event.target.value)
                            }
                        />
                        <InputError message={upload.errors.alt} />
                    </div>
                    {upload.progress && (
                        <progress
                            value={upload.progress.percentage}
                            max={100}
                            className="w-full accent-paprika"
                        />
                    )}
                    <Button
                        type="submit"
                        variant="outline"
                        disabled={upload.processing || !upload.data.image}
                    >
                        <ImagePlus aria-hidden="true" />
                        {t('editor.images.upload')}
                    </Button>
                </form>
            </div>
        </section>
    );
}
