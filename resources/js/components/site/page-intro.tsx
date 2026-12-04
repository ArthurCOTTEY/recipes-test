import type { ReactNode } from 'react';

import { SiteBreadcrumbs } from '@/components/site/site-breadcrumbs';
import type { Breadcrumb } from '@/types';

type Props = {
    eyebrow?: string;
    title: string;
    description?: string | null;
    breadcrumbs?: Breadcrumb[];
    children?: ReactNode;
};

export function PageIntro({
    eyebrow,
    title,
    description,
    breadcrumbs,
    children,
}: Props) {
    return (
        <header className="container-site space-y-5 pt-10 pb-12 md:pt-14">
            {breadcrumbs && <SiteBreadcrumbs items={breadcrumbs} />}
            {eyebrow && (
                <p className="text-xs font-semibold tracking-[0.25em] text-paprika uppercase">
                    {eyebrow}
                </p>
            )}
            <h1 className="max-w-3xl font-display text-4xl leading-tight font-semibold tracking-tight text-balance-pretty md:text-5xl">
                {title}
            </h1>
            {description && (
                <p className="max-w-2xl text-lg leading-relaxed text-muted-foreground">
                    {description}
                </p>
            )}
            {children}
        </header>
    );
}
