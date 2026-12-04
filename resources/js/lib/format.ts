type Translate = (
    key: string,
    replacements?: Record<string, string | number>,
) => string;

const FRACTIONS: [number, string][] = [
    [0.25, '¼'],
    [0.333, '⅓'],
    [0.5, '½'],
    [0.667, '⅔'],
    [0.75, '¾'],
];

/** "1 h 30 min" style duration from minutes. */
export function formatDuration(minutes: number, t: Translate): string {
    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;
    const parts: string[] = [];

    if (hours > 0) {
        parts.push(t('duration.hours', { count: hours }));
    }

    if (rest > 0 || hours === 0) {
        parts.push(t('duration.minutes', { count: rest }));
    }

    return parts.join(' ');
}

/** Kitchen-friendly quantity: common fractions as glyphs, otherwise localized decimals. */
export function formatQuantity(quantity: number, locale: string): string {
    const whole = Math.floor(quantity);
    const fraction = quantity - whole;
    const glyph = FRACTIONS.find(
        ([value]) => Math.abs(value - fraction) < 0.02,
    );

    if (glyph && whole < 10) {
        return whole > 0 ? `${whole} ${glyph[1]}` : glyph[1];
    }

    return new Intl.NumberFormat(locale, {
        maximumFractionDigits: quantity < 10 ? 1 : 0,
    }).format(quantity);
}

/** Pick the unit label matching the quantity's plural category. */
export function unitLabel(
    forms: Record<string, string>,
    quantity: number,
    locale: string,
): string {
    const category = new Intl.PluralRules(locale).select(quantity);

    return forms[category] ?? forms.other ?? '';
}
