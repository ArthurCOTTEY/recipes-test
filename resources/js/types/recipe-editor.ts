import type { AiQualityReport } from './ai';

import type { Difficulty } from './recipe';

export type RecipeStatus =
    | 'draft'
    | 'pending_review'
    | 'published'
    | 'rejected'
    | 'archived';

export type SelectOption<T extends string | number = number> = {
    value: T;
    label: string;
};

export type RecipeEditorOptions = {
    categories: SelectOption[];
    tags: (SelectOption & { type: string })[];
    ingredients: SelectOption[];
    units: SelectOption<string>[];
    difficulties: Difficulty[];
    locales: { code: string; native: string }[];
};

export type RecipeFormIngredient = {
    id: number | null;
    ingredient_id: number | null;
    quantity: number | null;
    unit: string | null;
    note: string;
    is_optional: boolean;
};

export type RecipeFormStep = {
    id: number | null;
    instruction: string;
    duration_minutes: number | null;
};

export type RecipeFormData = {
    locale: string;
    title: string;
    summary: string;
    intro: string;
    tips: string;
    category_id: number | null;
    difficulty: Difficulty;
    prep_minutes: number;
    cook_minutes: number;
    rest_minutes: number;
    servings: number;
    tags: number[];
    ingredients: RecipeFormIngredient[];
    steps: RecipeFormStep[];
};

export type EditorImage = {
    id: number;
    url: string | null;
    alt: string;
    isCover: boolean;
    processing: boolean;
};

export type EditableRecipe = {
    id: number;
    status: RecipeStatus;
    originalLocale: string;
    rejectionReason: string | null;
    translatedLocales: string[];
    canSubmit: boolean;
};

export type AccountRecipeRow = {
    id: number;
    title: string | null;
    status: RecipeStatus;
    rejectionReason: string | null;
    locales: string[];
    updatedAt: string | null;
    publicUrl: string | null;
    can: { update: boolean; submit: boolean; delete: boolean };
};

export type ReviewRecipeRow = {
    id: number;
    title: string | null;
    summary: string | null;
    author: string;
    source: 'human' | 'ai';
    originalLocale: string;
    submittedAt: string | null;
    previewUrl: string;
    quality: AiQualityReport | null;
};
