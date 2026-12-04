import { Link, usePage } from '@inertiajs/react';
import { Menu, Search } from 'lucide-react';

import { BrandLogo } from '@/components/site/brand-logo';
import { LanguageSwitcher } from '@/components/site/language-switcher';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { useTranslations } from '@/hooks/use-translations';
import { dashboard, login, register } from '@/routes';

export function SiteHeader() {
    const { auth, siteLinks } = usePage().props;
    const { t } = useTranslations();

    const navigation = [
        { label: t('nav.recipes'), href: siteLinks.recipes },
        { label: t('nav.categories'), href: siteLinks.categories },
    ].filter((item): item is { label: string; href: string } =>
        Boolean(item.href),
    );

    return (
        <header className="sticky top-0 z-40 border-b border-border/70 bg-background/85 backdrop-blur-md supports-[backdrop-filter]:bg-background/70">
            <div className="container-site flex h-16 items-center gap-6">
                <Link
                    href={siteLinks.home}
                    className="shrink-0 rounded-md text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    <BrandLogo />
                </Link>

                <nav
                    aria-label={t('nav.main')}
                    className="hidden items-center gap-1 md:flex"
                >
                    {navigation.map((item) => (
                        <Link
                            key={item.href}
                            href={item.href}
                            className="rounded-full px-3 py-1.5 text-sm font-medium text-foreground/80 transition-colors hover:bg-accent hover:text-foreground"
                        >
                            {item.label}
                        </Link>
                    ))}
                </nav>

                <div className="ml-auto flex items-center gap-1">
                    {siteLinks.search && (
                        <Button variant="ghost" size="icon" asChild>
                            <Link
                                href={siteLinks.search}
                                aria-label={t('nav.search')}
                            >
                                <Search className="size-5" aria-hidden="true" />
                            </Link>
                        </Button>
                    )}

                    <LanguageSwitcher />

                    <div className="hidden items-center gap-2 md:flex">
                        {auth.user ? (
                            <Button asChild size="sm" className="rounded-full">
                                <Link href={dashboard()}>
                                    {t('nav.dashboard')}
                                </Link>
                            </Button>
                        ) : (
                            <>
                                <Button asChild variant="ghost" size="sm">
                                    <Link href={login()}>{t('nav.login')}</Link>
                                </Button>
                                <Button
                                    asChild
                                    size="sm"
                                    className="rounded-full"
                                >
                                    <Link href={register()}>
                                        {t('nav.register')}
                                    </Link>
                                </Button>
                            </>
                        )}
                    </div>

                    <Sheet>
                        <SheetTrigger asChild>
                            <Button
                                variant="ghost"
                                size="icon"
                                className="md:hidden"
                                aria-label={t('nav.menu')}
                            >
                                <Menu className="size-5" aria-hidden="true" />
                            </Button>
                        </SheetTrigger>
                        <SheetContent
                            side="right"
                            className="w-72 bg-background"
                        >
                            <SheetTitle className="sr-only">
                                {t('nav.menu')}
                            </SheetTitle>
                            <SheetDescription className="sr-only">
                                {t('nav.main')}
                            </SheetDescription>
                            <nav className="mt-10 flex flex-col gap-1 px-4">
                                {navigation.map((item) => (
                                    <Link
                                        key={item.href}
                                        href={item.href}
                                        className="rounded-lg px-3 py-2 font-display text-2xl"
                                    >
                                        {item.label}
                                    </Link>
                                ))}
                                <div className="mt-6 flex flex-col gap-2">
                                    {auth.user ? (
                                        <Button asChild>
                                            <Link href={dashboard()}>
                                                {t('nav.dashboard')}
                                            </Link>
                                        </Button>
                                    ) : (
                                        <>
                                            <Button asChild>
                                                <Link href={register()}>
                                                    {t('nav.register')}
                                                </Link>
                                            </Button>
                                            <Button asChild variant="outline">
                                                <Link href={login()}>
                                                    {t('nav.login')}
                                                </Link>
                                            </Button>
                                        </>
                                    )}
                                </div>
                            </nav>
                        </SheetContent>
                    </Sheet>
                </div>
            </div>
        </header>
    );
}
