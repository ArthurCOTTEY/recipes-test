import type { SVGAttributes } from 'react';

/** Brand mark: a warm bowl with rising steam. */
export function BrandMark(props: SVGAttributes<SVGElement>) {
    return (
        <svg viewBox="0 0 32 32" aria-hidden="true" {...props}>
            <path d="M3.5 15.5h25a12.5 11 0 0 1-25 0Z" fill="currentColor" />
            <path
                d="M9 27.5h14"
                stroke="currentColor"
                strokeWidth="2"
                strokeLinecap="round"
            />
            <path
                d="M11 11.5c-1.4-1.6 1.4-3 0-4.8M16 11.5c-1.4-1.6 1.4-3 0-4.8M21 11.5c-1.4-1.6 1.4-3 0-4.8"
                fill="none"
                stroke="currentColor"
                strokeWidth="1.8"
                strokeLinecap="round"
            />
        </svg>
    );
}
