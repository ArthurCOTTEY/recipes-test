import { Link } from '@inertiajs/react';
import { ArrowLeft, ArrowRight } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { useTranslations } from '@/hooks/use-translations';
import type { Paginated } from '@/types';

export function PaginationNav<T>({ page }: { page: Paginated<T> }) {
    const { t } = useTranslations();

    if (page.meta.last_page <= 1) {
        return null;
    }

    return (
        <nav
            aria-label={t('pagination.label')}
            className="mt-16 flex items-center justify-between gap-4 border-t border-border pt-8"
        >
            {page.links.prev ? (
                <Button asChild variant="outline" className="rounded-full">
                    <Link href={page.links.prev} rel="prev">
                        <ArrowLeft aria-hidden="true" />
                        {t('pagination.previous')}
                    </Link>
                </Button>
            ) : (
                <span />
            )}
            <span className="text-sm text-muted-foreground">
                {t('pagination.page', { page: page.meta.current_page })} /{' '}
                {page.meta.last_page}
            </span>
            {page.links.next ? (
                <Button asChild variant="outline" className="rounded-full">
                    <Link href={page.links.next} rel="next">
                        {t('pagination.next')}
                        <ArrowRight aria-hidden="true" />
                    </Link>
                </Button>
            ) : (
                <span />
            )}
        </nav>
    );
}
