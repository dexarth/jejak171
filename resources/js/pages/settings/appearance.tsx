import { Head } from '@inertiajs/react';
import AppearanceTabs from '@/components/appearance-tabs';
import Heading from '@/components/heading';
import { edit as editAppearance } from '@/routes/appearance';

export default function Appearance() {
    return (
        <>
            <Head title="Tetapan paparan" />

            <h1 className="sr-only">Tetapan paparan</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Tetapan paparan"
                    description="Kemas kini tetapan paparan untuk akaun anda"
                />
                <AppearanceTabs />
            </div>
        </>
    );
}

Appearance.layout = {
    breadcrumbs: [
        {
            title: 'Tetapan paparan',
            href: editAppearance(),
        },
    ],
};
