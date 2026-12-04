import type { AiBudget } from './ai';
import type { LocaleOption } from './i18n';

export type UserRole = 'member' | 'moderator' | 'editor' | 'admin';

export type AdminUserRow = {
    id: number;
    name: string;
    username: string;
    email: string | null;
    role: UserRole;
    recipesCount: number;
    createdAt: string | null;
    bannedAt: string | null;
    can: { changeRole: boolean; ban: boolean };
};

export type CategoryTranslationFields = {
    name: string;
    description: string | null;
    url?: string | null;
};

export type AdminCategoryRow = {
    id: number;
    position: number;
    recipesCount: number;
    translations: Partial<Record<string, CategoryTranslationFields>>;
};

export type IngredientTranslationFields = {
    name: string;
    plural_name: string | null;
};

export type AdminIngredientRow = {
    id: number;
    defaultUnit: string | null;
    usageCount: number;
    translations: Partial<Record<string, IngredientTranslationFields>>;
};

export type AdminDashboardProps = {
    recipes: Record<string, number>;
    coverage: (LocaleOption & { count: number; total: number })[];
    users: { total: number; lastWeek: number; banned: number };
    community: { ratings: number; comments: number; hiddenComments: number };
    ai: { budget: AiBudget; failedLastWeek: number } | null;
};
