import type { SVGAttributes } from 'react';

import { BrandMark } from '@/components/site/brand-mark';

/** Application logo used by the starter kit layouts: the Mijote brand mark. */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return <BrandMark {...props} />;
}
