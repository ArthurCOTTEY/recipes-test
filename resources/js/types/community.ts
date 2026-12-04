export type RecipeComment = {
    id: number;
    body: string;
    locale: string;
    createdAt: string | null;
    author: { name: string; url: string | null };
    can: { delete: boolean; moderate: boolean };
    replies?: RecipeComment[];
};

export type RecipeViewer = {
    rating: number | null;
    isFavorite: boolean;
    canRate: boolean;
    canInteract: boolean;
    collections: { id: number; name: string; containsRecipe: boolean }[];
};

export type CookProfile = {
    name: string;
    username: string;
    bio: string | null;
    memberSince: string | null;
    recipesCount: number;
    followersCount: number;
    followingCount: number;
};

export type CookCollectionSummary = {
    id: number;
    name: string;
    description: string | null;
    recipesCount: number;
    url?: string;
    isPublic?: boolean;
};

export type ModerationComment = {
    id: number;
    body: string;
    locale: string;
    status: 'visible' | 'hidden';
    createdAt: string | null;
    author: string;
    recipe: { title: string | null; url: string | null };
};
