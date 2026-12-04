export type Difficulty = 'easy' | 'medium' | 'hard';

export type RecipeImage = {
    url: string;
    /** WebP variants, e.g. "…-480.webp 480w, …-960.webp 960w". */
    srcset: string | null;
    alt: string | null;
    width: number | null;
    height: number | null;
};

export type Rating = {
    average: number;
    count: number;
};

export type RecipeCard = {
    id: number;
    title: string;
    summary: string;
    url: string;
    image: RecipeImage | null;
    totalMinutes: number;
    difficulty: Difficulty;
    category: string | null;
    rating: Rating | null;
};

export type RecipeIngredientLine = {
    id: number;
    quantity: number | null;
    /** Unit labels keyed by CLDR plural category (one, few, many, other). */
    unitForms: Record<string, string> | null;
    name: string;
    note: string | null;
    group: string | null;
    isOptional: boolean;
};

export type RecipeStep = {
    id: number;
    position: number;
    instruction: string;
    durationMinutes: number | null;
};

export type RecipeDetail = {
    id: number;
    title: string;
    summary: string;
    intro: string | null;
    tips: string | null;
    difficulty: Difficulty;
    source: 'human' | 'ai';
    prepMinutes: number;
    cookMinutes: number;
    restMinutes: number;
    totalMinutes: number;
    servings: number;
    publishedAt: string | null;
    author: { name: string; username: string; url: string | null };
    images: (RecipeImage & { isCover: boolean })[];
    ingredients: RecipeIngredientLine[];
    steps: RecipeStep[];
    tags: { name: string; type: string }[];
    favoritesCount: number;
    commentsCount: number;
    rating: Rating | null;
};

export type Breadcrumb = {
    name: string;
    url: string;
};

/** Laravel paginated resource collection. */
export type Paginated<T> = {
    data: T[];
    links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
    meta: {
        current_page: number;
        last_page: number;
        total: number;
        per_page: number;
    };
};
