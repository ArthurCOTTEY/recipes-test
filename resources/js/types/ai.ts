export type AiGenerationStatus =
    | 'pending'
    | 'running'
    | 'succeeded'
    | 'failed'
    | 'skipped_budget'
    | 'disabled';

export type AiGenerationType =
    | 'recipe'
    | 'translation'
    | 'enrichment'
    | 'seo'
    | 'image';

export type AiQualityReport = {
    passed: boolean;
    checks: { key: string; passed: boolean; detail: string }[];
};

export type AiGenerationRow = {
    id: number;
    type: AiGenerationType;
    status: AiGenerationStatus;
    provider: string;
    model: string | null;
    locale: string | null;
    theme: string | null;
    inputTokens: number;
    outputTokens: number;
    costUsd: number;
    error: string | null;
    retryable: boolean;
    quality: AiQualityReport | null;
    createdAt: string | null;
    recipe: { title: string | null; editUrl: string } | null;
};

export type AiProductionPlanRow = {
    id: number;
    name: string;
    isActive: boolean;
    recipesPerRun: number;
    sourceLocale: string;
    locales: string[];
    themes: string[];
    autoPublish: boolean;
    withImage: boolean;
    lastRunAt: string | null;
};

export type AiProviderState = {
    name: string;
    unavailableReason: string | null;
    textModel: string;
    imageModel: string;
    autoPublish: boolean;
};

export type AiBudget = {
    today: number;
    month: number;
    daily_limit: number;
    monthly_limit: number;
};

export type RecipeAiState = {
    unavailableReason: string | null;
    generations: {
        id: number;
        type: AiGenerationType;
        status: AiGenerationStatus;
        locale: string | null;
        error: string | null;
        createdAt: string | null;
    }[];
};

export type AiCostRow = {
    period: string;
    cost: number;
    count: number;
    failed: number;
};

export type AiCosts = {
    daily: AiCostRow[];
    monthly: AiCostRow[];
};
