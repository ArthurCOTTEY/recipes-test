import { BrandMark } from '@/components/site/brand-mark';
import { useTranslations } from '@/hooks/use-translations';
import { cn } from '@/lib/utils';
import type { RecipeImage as RecipeImageType } from '@/types';

const PALETTES = [
    'from-paprika/90 to-saffron/80',
    'from-olive/90 to-sage',
    'from-plum/90 to-paprika/70',
    'from-saffron/90 to-parchment',
];

type Props = {
    image: RecipeImageType | null;
    title: string;
    seed: number;
    priority?: boolean;
    sizes?: string;
    className?: string;
};

/**
 * Recipe photograph with explicit dimensions, or a warm illustrated
 * placeholder when no photo exists yet.
 */
export function RecipeImage({
    image,
    title,
    seed,
    priority = false,
    sizes,
    className,
}: Props) {
    const { t } = useTranslations();

    if (image) {
        return (
            <img
                src={image.url}
                srcSet={image.srcset ?? undefined}
                alt={image.alt ?? title}
                width={image.width ?? undefined}
                height={image.height ?? undefined}
                sizes={sizes}
                loading={priority ? 'eager' : 'lazy'}
                fetchPriority={priority ? 'high' : 'auto'}
                decoding="async"
                className={cn('size-full object-cover', className)}
            />
        );
    }

    return (
        <div
            role="img"
            aria-label={`${title} — ${t('recipe.no_photo')}`}
            className={cn(
                'relative flex size-full items-center justify-center overflow-hidden bg-gradient-to-br',
                PALETTES[seed % PALETTES.length],
                className,
            )}
        >
            <div
                className="absolute inset-0 grain opacity-40"
                aria-hidden="true"
            />
            <BrandMark className="relative size-14 text-cream/90" />
        </div>
    );
}
