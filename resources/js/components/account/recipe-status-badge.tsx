import { Badge } from '@/components/ui/badge';
import { useTranslations } from '@/hooks/use-translations';
import { cn } from '@/lib/utils';
import type { RecipeStatus } from '@/types';

const styles: Record<RecipeStatus, string> = {
    draft: 'border-border bg-muted text-muted-foreground',
    pending_review: 'border-saffron/50 bg-saffron/20 text-foreground',
    published: 'border-olive/40 bg-sage/30 text-foreground',
    rejected: 'border-paprika/40 bg-paprika/10 text-paprika',
    archived: 'border-border bg-transparent text-muted-foreground',
};

export function RecipeStatusBadge({ status }: { status: RecipeStatus }) {
    const { t } = useTranslations();

    return (
        <Badge variant="outline" className={cn('font-medium', styles[status])}>
            {t(`recipe.status.${status}`)}
        </Badge>
    );
}
