import { Checkbox } from '@/components/ui/checkbox';
import { cn } from '@/lib/utils';
import type { LocaleOption } from '@/types';

type Props = {
    options: LocaleOption[];
    value: string[];
    exclude?: string;
    onChange: (value: string[]) => void;
};

/**
 * Multiple choice of languages, as toggleable chips.
 */
export function LocaleChips({ options, value, exclude, onChange }: Props) {
    return (
        <div className="flex flex-wrap gap-2">
            {options
                .filter((option) => option.code !== exclude)
                .map((option) => {
                    const checked = value.includes(option.code);

                    return (
                        <label
                            key={option.code}
                            className={cn(
                                'inline-flex cursor-pointer items-center gap-2 rounded-full border px-3 py-1.5 text-sm transition-colors',
                                checked
                                    ? 'border-paprika bg-paprika/10 text-foreground'
                                    : 'border-border text-muted-foreground hover:border-foreground/30',
                            )}
                        >
                            <Checkbox
                                checked={checked}
                                onCheckedChange={(state) =>
                                    onChange(
                                        state
                                            ? [...value, option.code]
                                            : value.filter(
                                                  (code) =>
                                                      code !== option.code,
                                              ),
                                    )
                                }
                            />
                            {option.native}
                        </label>
                    );
                })}
        </div>
    );
}
