import { Head } from '@inertiajs/react';
import AppearanceTabs from '@/components/appearance-tabs';
import Heading from '@/components/heading';
import { edit as editAppearance } from '@/routes/appearance';
import { useTranslations } from '@/hooks/use-translations';

export default function Appearance() {
    const { t } = useTranslations();

    return (
        <>
            <Head title={t('kit.appearance.title')} />

            <h1 className="sr-only">{t('kit.appearance.title')}</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title={t('kit.appearance.title')}
                    description={t('kit.appearance.description')}
                />
                <AppearanceTabs />
            </div>
        </>
    );
}

Appearance.layout = {
    breadcrumbs: [
        {
            title: 'kit.appearance.title',
            href: editAppearance(),
        },
    ],
};
