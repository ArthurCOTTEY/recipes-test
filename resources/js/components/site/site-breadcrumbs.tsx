import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { Fragment } from 'react';

import { useTranslations } from '@/hooks/use-translations';
import type { Breadcrumb } from '@/types';

export function SiteBreadcrumbs({ items }: { items: Breadcrumb[] }) {
    const { t } = useTranslations();

    return (
        <nav aria-label={t('breadcrumbs.label')} className="text-sm">
            <ol className="flex flex-wrap items-center gap-1.5 text-muted-foreground">
                {items.map((item, index) => {
                    const isLast = index === items.length - 1;

                    return (
                        <Fragment key={item.url}>
                            <li>
                                {isLast ? (
                                    <span
                                        aria-current="page"
                                        className="text-foreground"
                                    >
                                        {item.name}
                                    </span>
                                ) : (
                                    <Link
                                        href={item.url}
                                        className="hover:text-foreground"
                                    >
                                        {item.name}
                                    </Link>
                                )}
                            </li>
                            {!isLast && (
                                <li aria-hidden="true">
                                    <ChevronRight className="size-3.5" />
                                </li>
                            )}
                        </Fragment>
                    );
                })}
            </ol>
        </nav>
    );
}
