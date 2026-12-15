import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { ProgramForm } from '@/components/program-form';
import { index } from '@/routes/programs';
import type {
    ActivityTypeOption,
    PollingDistrictOption,
    Program,
} from '@/types';

type Props = {
    program: Program;
    activity_types: ActivityTypeOption[];
    polling_districts: PollingDistrictOption[];
};

export default function ProgramEdit({
    program,
    activity_types,
    polling_districts,
}: Props) {
    return (
        <>
            <Head title={`Ubah ${program.name}`} />

            <div className="space-y-6 px-4 py-6">
                <Heading
                    title="Ubah program"
                    description={`Status semasa: ${program.status.label}.`}
                />

                <ProgramForm
                    program={program}
                    activityTypes={activity_types}
                    pollingDistricts={polling_districts}
                />
            </div>
        </>
    );
}

ProgramEdit.layout = {
    breadcrumbs: [
        { title: 'Program', href: index() },
        { title: 'Ubah program', href: index() },
    ],
};
