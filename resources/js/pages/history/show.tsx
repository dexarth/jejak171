import { Form, Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft, HandHelping } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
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
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import type {
    AidProgramOption,
    AidTypeOption,
    HistoryKpis,
    HistoryPerson,
    HistoryReview,
    HistoryRow,
} from '@/types';

type Props = {
    person: HistoryPerson;
    kpis: HistoryKpis;
    rows: HistoryRow[];
    review: HistoryReview | null;
    aid_types: AidTypeOption[];
    programs: AidProgramOption[];
};

const NO_PROGRAM = 'none';

const formatDate = (isoDate: string) =>
    new Date(`${isoDate}T00:00:00`).toLocaleDateString('ms-MY', {
        dateStyle: 'medium',
    });

const formatDateTime = (iso: string) =>
    new Date(iso).toLocaleString('ms-MY', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });

function Kpi({
    label,
    value,
    hint,
}: {
    label: string;
    value: string | number;
    hint?: string;
}) {
    return (
        <div className="rounded-lg border p-4">
            <div className="text-sm text-muted-foreground">{label}</div>
            <div className="mt-1 text-2xl font-semibold">{value}</div>
            {hint && (
                <div className="mt-1 text-xs text-muted-foreground">{hint}</div>
            )}
        </div>
    );
}

export default function HistoryShow({
    person,
    kpis,
    rows,
    review,
    aid_types,
    programs,
}: Props) {
    const [aidTypeId, setAidTypeId] = useState('');
    const [programId, setProgramId] = useState(NO_PROGRAM);
    const [reviewing, setReviewing] = useState(false);
    const { aid_requires_confirmation: needsConfirmation } = usePage().props;

    return (
        <>
            <Head title={`Sejarah ${person.name}`} />

            <div className="space-y-8 px-4 py-6">
                <div className="space-y-3">
                    <Button variant="ghost" size="sm" asChild className="-ml-3">
                        <Link href={person.back_url}>
                            <ArrowLeft />
                            {person.back_label}
                        </Link>
                    </Button>
                    <div className="flex flex-wrap items-start justify-between gap-3">
                        <Heading
                            title={person.name}
                            description={`${person.masked_ic} · ${person.detail}`}
                        />
                        {person.kind === 'temporary' && (
                            <Badge variant="secondary">Peserta sementara</Badge>
                        )}
                    </div>
                </div>

                <div
                    className="grid gap-4 sm:grid-cols-3"
                    data-test="history-kpis"
                >
                    <Kpi
                        label="Program dihadiri"
                        value={kpis.programs_attended}
                    />
                    <Kpi
                        label="Bantuan diterima"
                        value={kpis.aid_received}
                        hint={
                            kpis.aid_pending > 0
                                ? `${kpis.aid_pending} menunggu pengesahan`
                                : needsConfirmation
                                  ? 'Hanya serahan yang telah disahkan'
                                  : 'Semua serahan yang direkodkan'
                        }
                    />
                    <Kpi
                        label="Kehadiran terakhir"
                        value={
                            kpis.latest_attendance
                                ? formatDateTime(kpis.latest_attendance)
                                : '-'
                        }
                    />
                </div>

                {review && (
                    <section
                        className="flex flex-wrap items-center justify-between gap-4 rounded-lg border p-4"
                        data-test="review-panel"
                    >
                        <div className="space-y-1 text-sm">
                            <div className="font-medium">
                                Semakan peserta sementara: {review.status.label}
                            </div>
                            <p className="text-muted-foreground">
                                {review.reviewed_by && review.reviewed_at
                                    ? `Disemak oleh ${review.reviewed_by}, ${formatDateTime(review.reviewed_at)}.`
                                    : 'Selepas program, sahkan bahawa orang ini bukan pengundi P.171. Jika daftar pemilih baharu yang diimport mengandungi IC mereka, rekod akan dipautkan secara automatik.'}
                            </p>
                        </div>
                        {review.can_review && (
                            <Button
                                disabled={reviewing}
                                onClick={() =>
                                    router.post(
                                        review.url,
                                        {},
                                        {
                                            preserveScroll: true,
                                            onStart: () => setReviewing(true),
                                            onFinish: () => setReviewing(false),
                                        },
                                    )
                                }
                                data-test="review-button"
                            >
                                {reviewing && <Spinner />}
                                Sahkan bukan pengundi
                            </Button>
                        )}
                    </section>
                )}

                <div className="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_22rem]">
                    {/* min-w-0 lets this column shrink to the screen, so the table scrolls inside it. */}
                    <section className="min-w-0 space-y-4">
                        <Heading variant="small" title="Sejarah" />

                        {rows.length === 0 ? (
                            <p className="rounded-lg border p-4 text-sm text-muted-foreground">
                                Belum ada kehadiran atau bantuan direkodkan.
                            </p>
                        ) : (
                            <div className="overflow-x-auto rounded-lg border">
                                <table className="w-full min-w-[40rem] text-sm">
                                    <thead className="bg-muted/50 text-left text-muted-foreground">
                                        <tr>
                                            <th className="px-4 py-2 font-medium">
                                                Tarikh
                                            </th>
                                            <th className="px-4 py-2 font-medium">
                                                Program
                                            </th>
                                            <th className="px-4 py-2 font-medium">
                                                Kehadiran
                                            </th>
                                            <th className="px-4 py-2 font-medium">
                                                Bantuan diserahkan
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y">
                                        {rows.map((row) => (
                                            <tr
                                                key={row.key}
                                                className="align-top"
                                            >
                                                <td className="px-4 py-3 whitespace-nowrap">
                                                    {formatDate(row.date)}
                                                </td>
                                                <td className="px-4 py-3">
                                                    {row.program?.name ?? '-'}
                                                </td>
                                                <td className="px-4 py-3">
                                                    {row.attendance ? (
                                                        <>
                                                            <div>Hadir</div>
                                                            <div className="text-muted-foreground">
                                                                {
                                                                    row
                                                                        .attendance
                                                                        .counter
                                                                }
                                                            </div>
                                                        </>
                                                    ) : (
                                                        <span className="text-muted-foreground">
                                                            Tiada rekod
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="px-4 py-3">
                                                    {row.aid.length === 0 ? (
                                                        <span className="text-muted-foreground">
                                                            -
                                                        </span>
                                                    ) : (
                                                        <ul className="space-y-2">
                                                            {row.aid.map(
                                                                (item) => (
                                                                    <li
                                                                        key={
                                                                            item.id
                                                                        }
                                                                    >
                                                                        <div className="flex flex-wrap items-center gap-2">
                                                                            <span>
                                                                                {
                                                                                    item.aid_type
                                                                                }{' '}
                                                                                ×{' '}
                                                                                {
                                                                                    item.quantity
                                                                                }
                                                                            </span>
                                                                            <Badge
                                                                                variant={
                                                                                    item
                                                                                        .status
                                                                                        .value ===
                                                                                    'confirmed'
                                                                                        ? 'outline'
                                                                                        : 'secondary'
                                                                                }
                                                                            >
                                                                                {
                                                                                    item
                                                                                        .status
                                                                                        .label
                                                                                }
                                                                            </Badge>
                                                                        </div>
                                                                        {needsConfirmation &&
                                                                            item.confirmed_by &&
                                                                            item.confirmed_at && (
                                                                                <div className="text-xs text-muted-foreground">
                                                                                    Disahkan
                                                                                    oleh{' '}
                                                                                    {
                                                                                        item.confirmed_by
                                                                                    }
                                                                                    ,{' '}
                                                                                    {formatDateTime(
                                                                                        item.confirmed_at,
                                                                                    )}
                                                                                </div>
                                                                            )}
                                                                    </li>
                                                                ),
                                                            )}
                                                        </ul>
                                                    )}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </section>

                    <section className="space-y-4">
                        <Heading
                            variant="small"
                            title="Rekod serahan baharu"
                            description={
                                needsConfirmation
                                    ? 'Serahan bermula sebagai menunggu pengesahan dan dikira selepas disahkan.'
                                    : 'Serahan dikira sebaik sahaja ia direkodkan.'
                            }
                        />

                        {aid_types.length === 0 ? (
                            <p className="rounded-lg border p-4 text-sm text-muted-foreground">
                                Belum ada jenis bantuan yang aktif. Minta
                                Pentadbir menambahnya di halaman Jenis Bantuan.
                            </p>
                        ) : (
                            <Form
                                action={person.aid_url}
                                method="post"
                                options={{ preserveScroll: true }}
                                onSuccess={() => {
                                    setAidTypeId('');
                                    setProgramId(NO_PROGRAM);
                                }}
                                resetOnSuccess={['quantity', 'notes']}
                                className="space-y-4 rounded-lg border p-4"
                                data-test="aid-form"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <div className="grid gap-2">
                                            <Label htmlFor="aid_type_id">
                                                Jenis bantuan
                                            </Label>
                                            <input
                                                type="hidden"
                                                name="aid_type_id"
                                                value={aidTypeId}
                                            />
                                            <Select
                                                value={aidTypeId}
                                                onValueChange={setAidTypeId}
                                            >
                                                <SelectTrigger
                                                    id="aid_type_id"
                                                    className="w-full"
                                                >
                                                    <SelectValue placeholder="Pilih bantuan" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {aid_types.map((type) => (
                                                        <SelectItem
                                                            key={type.id}
                                                            value={String(
                                                                type.id,
                                                            )}
                                                        >
                                                            {type.name}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                            <InputError
                                                message={errors.aid_type_id}
                                            />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="quantity">
                                                Kuantiti
                                            </Label>
                                            <Input
                                                id="quantity"
                                                name="quantity"
                                                type="number"
                                                min={1}
                                                max={1000}
                                                defaultValue={1}
                                                required
                                            />
                                            <InputError
                                                message={errors.quantity}
                                            />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="program_id">
                                                Program (pilihan)
                                            </Label>
                                            <input
                                                type="hidden"
                                                name="program_id"
                                                value={
                                                    programId === NO_PROGRAM
                                                        ? ''
                                                        : programId
                                                }
                                            />
                                            <Select
                                                value={programId}
                                                onValueChange={setProgramId}
                                            >
                                                <SelectTrigger
                                                    id="program_id"
                                                    className="w-full"
                                                >
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem
                                                        value={NO_PROGRAM}
                                                    >
                                                        Tiada program
                                                    </SelectItem>
                                                    {programs.map((program) => (
                                                        <SelectItem
                                                            key={program.id}
                                                            value={String(
                                                                program.id,
                                                            )}
                                                        >
                                                            {program.name} (
                                                            {formatDate(
                                                                program.held_on,
                                                            )}
                                                            )
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                            <InputError
                                                message={errors.program_id}
                                            />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="notes">
                                                Catatan (pilihan)
                                            </Label>
                                            <Textarea
                                                id="notes"
                                                name="notes"
                                                maxLength={500}
                                                rows={3}
                                            />
                                            <InputError
                                                message={errors.notes}
                                            />
                                        </div>

                                        <Button
                                            type="submit"
                                            disabled={
                                                processing || aidTypeId === ''
                                            }
                                            data-test="record-aid-button"
                                        >
                                            {processing ? (
                                                <Spinner />
                                            ) : (
                                                <HandHelping />
                                            )}
                                            Rekod serahan
                                        </Button>
                                    </>
                                )}
                            </Form>
                        )}
                    </section>
                </div>
            </div>
        </>
    );
}
