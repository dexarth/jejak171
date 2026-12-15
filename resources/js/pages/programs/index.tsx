import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import Heading from '@/components/heading';
import { ProgramStatusBadge } from '@/components/program-status-badge';
import { Button } from '@/components/ui/button';
import { create, index, show } from '@/routes/programs';
import type { Paginated, Program, ProgramStatusOption } from '@/types';

type Props = {
    programs: Paginated<Program>;
    filter: string | null;
    statuses: ProgramStatusOption[];
};

const formatDate = (isoDate: string) =>
    new Date(`${isoDate}T00:00:00`).toLocaleDateString('ms-MY', {
        dateStyle: 'medium',
    });

export default function ProgramIndex({ programs, filter, statuses }: Props) {
    return (
        <>
            <Head title="Program" />

            <div className="space-y-6 px-4 py-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Program"
                        description="Program komuniti yang dianjurkan oleh ruang kerja ini."
                    />
                    <Button asChild>
                        <Link href={create()} data-test="new-program-button">
                            <Plus />
                            Program baharu
                        </Link>
                    </Button>
                </div>

                <nav
                    className="flex flex-wrap gap-2"
                    aria-label="Tapis mengikut status"
                >
                    <Button
                        asChild
                        size="sm"
                        variant={filter === null ? 'default' : 'outline'}
                    >
                        <Link href={index()}>Semua</Link>
                    </Button>
                    {statuses.map((status) => (
                        <Button
                            key={status.value}
                            asChild
                            size="sm"
                            variant={
                                filter === status.value ? 'default' : 'outline'
                            }
                        >
                            <Link
                                href={index({
                                    query: { status: status.value },
                                })}
                            >
                                {status.label}
                            </Link>
                        </Button>
                    ))}
                </nav>

                {programs.data.length === 0 ? (
                    <p className="rounded-lg border p-6 text-sm text-muted-foreground">
                        Tiada program{filter ? ' dengan status ini' : ''}.
                    </p>
                ) : (
                    <div className="overflow-x-auto rounded-lg border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-2 font-medium">
                                        Program
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Tarikh dan masa
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Lokasi
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Jenis aktiviti
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Status
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {programs.data.map((program) => (
                                    <tr
                                        key={program.id}
                                        data-test={`program-${program.id}`}
                                    >
                                        <td className="px-4 py-3 font-medium">
                                            <Link
                                                href={show(program.id)}
                                                className="hover:underline"
                                            >
                                                {program.name}
                                            </Link>
                                        </td>
                                        <td className="px-4 py-3">
                                            <div>
                                                {formatDate(program.held_on)}
                                            </div>
                                            <div className="text-muted-foreground">
                                                {program.starts_at} -{' '}
                                                {program.ends_at}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3">
                                            {program.location}
                                            {program.polling_district && (
                                                <div className="text-muted-foreground">
                                                    {
                                                        program.polling_district
                                                            .code
                                                    }{' '}
                                                    {
                                                        program.polling_district
                                                            .name
                                                    }
                                                </div>
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            {program.activity_type.label}
                                        </td>
                                        <td className="px-4 py-3">
                                            <ProgramStatusBadge
                                                status={program.status}
                                            />
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {(programs.prev_page_url || programs.next_page_url) && (
                    <div className="flex justify-between">
                        {programs.prev_page_url ? (
                            <Button asChild variant="outline" size="sm">
                                <Link href={programs.prev_page_url}>
                                    Sebelumnya
                                </Link>
                            </Button>
                        ) : (
                            <span />
                        )}
                        {programs.next_page_url && (
                            <Button asChild variant="outline" size="sm">
                                <Link href={programs.next_page_url}>
                                    Seterusnya
                                </Link>
                            </Button>
                        )}
                    </div>
                )}
            </div>
        </>
    );
}

ProgramIndex.layout = {
    breadcrumbs: [{ title: 'Program', href: index() }],
};
