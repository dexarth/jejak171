import { Head, Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import Heading from '@/components/heading';
import { index, show } from '@/routes/checkin';
import type { CheckInProgramRow } from '@/types';

type Props = {
    programs: CheckInProgramRow[];
};

const formatDate = (isoDate: string) =>
    new Date(`${isoDate}T00:00:00`).toLocaleDateString('ms-MY', {
        dateStyle: 'full',
    });

export default function CheckInIndex({ programs }: Props) {
    return (
        <>
            <Head title="Pendaftaran Peserta" />

            <div className="space-y-6 px-4 py-6">
                <Heading
                    title="Pendaftaran Peserta"
                    description="Pilih program untuk merekod kehadiran. Hanya program yang pendaftarannya dibuka disenaraikan."
                />

                {programs.length === 0 ? (
                    <p className="rounded-lg border p-6 text-sm text-muted-foreground">
                        Tiada program dengan pendaftaran dibuka. Minta Pegawai
                        membuka pendaftaran program.
                    </p>
                ) : (
                    <ul className="grid gap-3 lg:grid-cols-2">
                        {programs.map((program) => (
                            <li key={program.id}>
                                <Link
                                    href={show(program.id)}
                                    className="flex items-center justify-between gap-4 rounded-lg border p-4 hover:bg-muted/50"
                                    data-test={`checkin-program-${program.id}`}
                                >
                                    <div className="space-y-1">
                                        <div className="font-medium">
                                            {program.name}
                                        </div>
                                        <div className="text-sm text-muted-foreground">
                                            {formatDate(program.held_on)},{' '}
                                            {program.starts_at} -{' '}
                                            {program.ends_at}
                                        </div>
                                        <div className="text-sm text-muted-foreground">
                                            {program.location} ·{' '}
                                            {program.counters} kaunter
                                        </div>
                                    </div>
                                    <ChevronRight className="size-5 shrink-0 text-muted-foreground" />
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

CheckInIndex.layout = {
    breadcrumbs: [{ title: 'Pendaftaran Peserta', href: index() }],
};
