import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { ProgramForm } from '@/components/program-form';
import { create, index } from '@/routes/programs';
import type { ActivityTypeOption, PollingDistrictOption } from '@/types';

type Props = {
    activity_types: ActivityTypeOption[];
    polling_districts: PollingDistrictOption[];
};

export default function ProgramCreate({
    activity_types,
    polling_districts,
}: Props) {
    return (
        <>
            <Head title="Program baharu" />

            <div className="space-y-6 px-4 py-6">
                <Heading
                    title="Program baharu"
                    description="Simpan sebagai draf untuk disemak kemudian, atau buka pendaftaran sekarang supaya petugas kaunter boleh merekod kehadiran."
                />

                <ProgramForm
                    activityTypes={activity_types}
                    pollingDistricts={polling_districts}
                />
            </div>
        </>
    );
}

ProgramCreate.layout = {
    breadcrumbs: [
        { title: 'Program', href: index() },
        { title: 'Program baharu', href: create() },
    ],
};
