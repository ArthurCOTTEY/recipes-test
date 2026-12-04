import { Link, usePage } from '@inertiajs/react';
import {
    BookMarked,
    Carrot,
    ChefHat,
    FolderTree,
    Gauge,
    Globe,
    Heart,
    LayoutGrid,
    MessageSquareWarning,
    ShieldCheck,
    Sparkles,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useTranslations } from '@/hooks/use-translations';
import { dashboard } from '@/routes';
import { dashboard as adminDashboard } from '@/routes/admin';
import { index as accountRecipes } from '@/routes/account/recipes';
import { index as accountCollections } from '@/routes/account/collections';
import { index as accountFavorites } from '@/routes/account/favorites';
import { index as aiIndex } from '@/routes/admin/ai';
import { index as categoriesIndex } from '@/routes/admin/categories';
import { index as moderationComments } from '@/routes/admin/comments';
import { index as ingredientsIndex } from '@/routes/admin/ingredients';
import { review } from '@/routes/admin/recipes';
import { index as usersIndex } from '@/routes/admin/users';
import type { NavItem } from '@/types';

export function AppSidebar() {
    const { auth, siteLinks } = usePage().props;
    const { t } = useTranslations();

    const mainNavItems: NavItem[] = [
        { title: t('nav.dashboard'), href: dashboard(), icon: LayoutGrid },
        {
            title: t('account.recipes.title'),
            href: accountRecipes(),
            icon: ChefHat,
        },
        { title: t('favorites.title'), href: accountFavorites(), icon: Heart },
        {
            title: t('collections.title'),
            href: accountCollections(),
            icon: BookMarked,
        },
        ...(auth.can.moderate
            ? [
                  {
                      title: t('admin.dashboard.title'),
                      href: adminDashboard(),
                      icon: Gauge,
                  },
                  {
                      title: t('admin.review.title'),
                      href: review(),
                      icon: ShieldCheck,
                  },
                  {
                      title: t('admin.comments.title'),
                      href: moderationComments(),
                      icon: MessageSquareWarning,
                  },
                  {
                      title: t('admin.users.title'),
                      href: usersIndex(),
                      icon: Users,
                  },
              ]
            : []),
        ...(auth.can.manageContent
            ? [
                  {
                      title: t('admin.categories.title'),
                      href: categoriesIndex(),
                      icon: FolderTree,
                  },
                  {
                      title: t('admin.ingredients.title'),
                      href: ingredientsIndex(),
                      icon: Carrot,
                  },
              ]
            : []),
        ...(auth.can.manageAi
            ? [{ title: t('ai.title'), href: aiIndex(), icon: Sparkles }]
            : []),
    ];

    const footerNavItems: NavItem[] = siteLinks.home
        ? [{ title: t('nav.back_to_site'), href: siteLinks.home, icon: Globe }]
        : [];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
