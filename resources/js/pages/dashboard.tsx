import { Head, router, usePage } from '@inertiajs/react';
import { lazy, Suspense, useState } from 'react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { dashboard } from '@/routes';
import type {
    DashboardDistrict,
    DashboardDun,
    DashboardFilters,
    DashboardKpis,
    DashboardProgram,
} from '@/types';

// Leaflet needs a browser, so the map is loaded on its own once the page is on screen.
const CoverageMap = lazy(() => import('@/components/coverage-map'));

type Props = {
    kpis: DashboardKpis;
    districts: DashboardDistrict[];
    duns: DashboardDun[];
    filters: DashboardFilters;
    programs: DashboardProgram[];
};

const ALL = 'all';

const number = (value: number) => value.toLocaleString('ms-MY');

const formatDate = (isoDate: string) =>
    new Date(`${isoDate}T00:00:00`).toLocaleDateString('ms-MY', {
        dateStyle: 'medium',
    });

function Kpi({
    label,
    value,
    hint,
    testId,
}: {
    label: string;
    value: number;
    hint?: string;
    testId: string;
}) {
    return (
        <div className="rounded-lg border p-4" data-test={testId}>
            <div className="text-sm text-muted-foreground">{label}</div>
            <div className="mt-1 text-3xl font-semibold tabular-nums">
                {number(value)}
            </div>
            {hint && (
                <div className="mt-1 text-xs text-muted-foreground">{hint}</div>
            )}
        </div>
    );
}

export default function Dashboard({
    kpis,
    districts,
    duns,
    filters,
    programs,
}: Props) {
    const { aid_requires_confirmation: needsConfirmation } = usePage().props;
    const [programId, setProgramId] = useState(
        filters.program_id === null ? ALL : String(filters.program_id),
    );
    const [from, setFrom] = useState(filters.from ?? '');
    const [to, setTo] = useState(filters.to ?? '');

    const filtered =
        filters.program_id !== null ||
        filters.from !== null ||
        filters.to !== null;

    const apply = (event: FormEvent) => {
        event.preventDefault();

        router.get(
            dashboard.url(),
            {
                program_id: programId === ALL ? undefined : programId,
                from: from || undefined,
                to: to || undefined,
            },
            { preserveScroll: true, preserveState: true },
        );
    };

    const reset = () => {
        setProgramId(ALL);
        setFrom('');
        setTo('');
        router.get(dashboard.url(), {}, { preserveScroll: true });
    };

    const ranked = [...districts].sort(
        (a, b) => b.reached - a.reached || a.code.localeCompare(b.code),
    );
    const max = Math.max(1, ...districts.map((district) => district.reached));

    return (
        <>
            <Head title="Dashboard" />

            <div className="space-y-8 px-4 py-6">
                <Heading
                    title="Dashboard Liputan"
                    description="Sejauh mana program dan bantuan telah sampai kepada pengundi P.171 Sepanggar dalam ruang kerja ini. Angka sahaja, tanpa nama atau nombor IC."
                />

                <form
                    onSubmit={apply}
                    className="flex flex-wrap items-end gap-4 rounded-lg border p-4"
                    data-test="dashboard-filters"
                >
                    <div className="grid gap-2">
                        <Label htmlFor="program">Program</Label>
                        <Select value={programId} onValueChange={setProgramId}>
                            <SelectTrigger id="program" className="w-72">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value={ALL}>
                                    Semua program
                                </SelectItem>
                                {programs.map((program) => (
                                    <SelectItem
                                        key={program.id}
                                        value={String(program.id)}
                                    >
                                        {program.name} (
                                        {formatDate(program.held_on)})
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="from">Tarikh program: dari</Label>
                        <Input
                            id="from"
                            type="date"
                            value={from}
                            onChange={(event) => setFrom(event.target.value)}
                            className="w-44"
                        />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="to">hingga</Label>
                        <Input
                            id="to"
                            type="date"
                            value={to}
                            onChange={(event) => setTo(event.target.value)}
                            className="w-44"
                        />
                    </div>
                    <div className="flex gap-2">
                        <Button type="submit">Tapis</Button>
                        {filtered && (
                            <Button
                                type="button"
                                variant="ghost"
                                onClick={reset}
                            >
                                Set semula
                            </Button>
                        )}
                    </div>
                </form>

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <Kpi
                        testId="kpi-voters"
                        label="Pengundi dicapai (unik)"
                        value={kpis.voters_reached}
                        hint={
                            kpis.temporary_reached > 0
                                ? `Tidak termasuk ${number(kpis.temporary_reached)} peserta sementara`
                                : 'Pengundi daftar P.171 yang pernah hadir'
                        }
                    />
                    <Kpi
                        testId="kpi-recipients"
                        label="Penerima bantuan (unik)"
                        value={kpis.aid_recipients}
                        hint={`${number(kpis.aid_recipients_voters)} pengundi, ${number(kpis.aid_recipients_temporary)} peserta sementara`}
                    />
                    <Kpi
                        testId="kpi-attendances"
                        label="Jumlah kehadiran"
                        value={kpis.attendances}
                        hint="Setiap kehadiran di setiap program"
                    />
                    <Kpi
                        testId="kpi-deliveries"
                        label="Jumlah serahan bantuan"
                        value={kpis.aid_deliveries}
                        hint={`${number(kpis.aid_quantity)} unit.${needsConfirmation ? ' Hanya serahan yang disahkan dikira.' : ''}`}
                    />
                </div>

                <div className="grid items-start gap-8 xl:grid-cols-2">
                    <section className="space-y-4">
                        <Heading
                            variant="small"
                            title="Peta liputan P.171"
                            description="26 Daerah Mengundi mengikut 3 DUN. Arahkan tetikus pada sesuatu daerah untuk melihat angkanya."
                        />
                        <Suspense
                            fallback={
                                <div className="flex h-[28rem] items-center justify-center rounded-lg border text-sm text-muted-foreground">
                                    Memuatkan peta...
                                </div>
                            }
                        >
                            <CoverageMap districts={districts} duns={duns} />
                        </Suspense>
                    </section>

                    <section className="space-y-4">
                        <Heading
                            variant="small"
                            title="Pengundi dicapai mengikut Daerah Mengundi"
                            description="Disusun dari yang tertinggi. Pengundi dikira sekali sahaja."
                        />

                        <div className="grid gap-3 sm:grid-cols-3">
                            {duns.map((dun) => (
                                <div
                                    key={dun.code}
                                    className="rounded-lg border p-3"
                                    style={{
                                        borderTopColor: dun.color,
                                        borderTopWidth: 4,
                                    }}
                                    data-test={`dun-${dun.code}`}
                                >
                                    <div className="text-sm text-muted-foreground">
                                        {dun.code} {dun.name}
                                    </div>
                                    <div className="text-xl font-semibold tabular-nums">
                                        {number(dun.reached)}
                                    </div>
                                </div>
                            ))}
                        </div>

                        <ol className="space-y-2" data-test="district-ranking">
                            {ranked.map((district) => (
                                <li
                                    key={district.code}
                                    className="grid grid-cols-[minmax(0,12rem)_1fr_3.5rem] items-center gap-3 text-sm"
                                >
                                    <div
                                        className="truncate"
                                        title={`${district.code} ${district.name}`}
                                    >
                                        {district.name}
                                        <span className="ml-1 text-xs text-muted-foreground">
                                            {district.code.slice(4)}
                                        </span>
                                    </div>
                                    <div className="h-4 rounded-sm bg-muted">
                                        <div
                                            className="h-4 rounded-sm"
                                            style={{
                                                width: `${(district.reached / max) * 100}%`,
                                                backgroundColor: district.color,
                                            }}
                                        />
                                    </div>
                                    <div className="text-right tabular-nums">
                                        {number(district.reached)}
                                    </div>
                                </li>
                            ))}
                        </ol>
                    </section>
                </div>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
