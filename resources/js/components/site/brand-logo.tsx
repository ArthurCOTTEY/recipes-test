import { usePage } from '@inertiajs/react';

import { BrandMark } from '@/components/site/brand-mark';
import { cn } from '@/lib/utils';

export function BrandLogo({ className }: { className?: string }) {
    const { name } = usePage().props;

    return (
        <span className={cn('inline-flex items-center gap-2', className)}>
            <BrandMark className="size-8 text-paprika" />
            <span className="font-display text-2xl leading-none font-semibold tracking-tight">
                {name}
            </span>
        </span>
    );
}
