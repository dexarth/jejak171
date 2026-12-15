import { Form, Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { ProgramStatusBadge } from '@/components/program-status-badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { edit, index, status as changeStatus } from '@/routes/programs';
import {
    destroy as removeCounter,
    store as addCounter,
} from '@/routes/programs/counters';
import type { Program, ProgramCounter, ProgramStatusOption } from '@/types';

type Props = {
    program: Program;
    counters: ProgramCounter[];
};

function Field({
    label,
    children,
}: {
    label: string;
    children: React.ReactNode;
}) {
    return (
        <div className="grid gap-1 sm:grid-cols-[11rem_1fr] sm:gap-4">
            <dt className="text-sm text-muted-foreground">{label}</dt>
            <dd className="text-sm font-medium">{children}</dd>
        </div>
    );
}

const formatDate = (isoDate: string) =>
    new Date(`${isoDate}T00:00:00`).toLocaleDateString('ms-MY', {
        dateStyle: 'full',
    });

// Finishing and cancelling cannot be undone, so they ask first. Opening registration does not.
const needsConfirmation = (status: ProgramStatusOption) =>
    status.value === 'completed' || status.value === 'cancelled';

const confirmationText: Partial<Record<ProgramStatusOption['value'], string>> =
    {
        completed:
            'Program ditanda selesai dan tidak boleh diubah lagi. Pendaftaran kehadiran ditutup.',
        cancelled:
            'Program dibatalkan dan tidak boleh diubah lagi. Pendaftaran kehadiran ditutup.',
    };

export default function ProgramShow({ program, counters }: Props) {
    const { errors } = usePage().props;
    const [pending, setPending] = useState<ProgramStatusOption | null>(null);
    const [saving, setSaving] = useState(false);

    const move = (status: ProgramStatusOption) => {
        router.post(
            changeStatus.url(program.id),
            { status: status.value },
            {
                preserveScroll: true,
                onStart: () => setSaving(true),
                onFinish: () => {
                    setSaving(false);
                    setPending(null);
                },
            },
        );
    };

    return (
        <>
            <Head title={program.name} />

            <div className="space-y-8 px-4 py-6">
                <div className="space-y-3">
                    <Button variant="ghost" size="sm" asChild className="-ml-3">
                        <Link href={index()}>
                            <ArrowLeft />
                            Semua program
                        </Link>
                    </Button>

                    <div className="flex flex-wrap items-start justify-between gap-4">
                        <div className="space-y-2">
                            <Heading title={program.name} />
                            <ProgramStatusBadge status={program.status} />
                        </div>

                        <div className="flex flex-wrap gap-2">
                            {program.can_edit && (
                                <Button variant="outline" asChild>
                                    <Link
                                        href={edit(program.id)}
                                        data-test="edit-program-button"
                                    >
                                        <Pencil />
                                        Ubah
                                    </Link>
                                </Button>
                            )}
                            {program.transitions.map((status) => (
                                <Button
                                    key={status.value}
                                    variant={
                                        status.value === 'cancelled'
                                            ? 'destructive'
                                            : 'default'
                                    }
                                    disabled={saving}
                                    onClick={() =>
                                        needsConfirmation(status)
                                            ? setPending(status)
                                            : move(status)
                                    }
                                    data-test={`status-${status.value}`}
                                >
                                    {status.value === 'registration_open'
                                        ? 'Buka pendaftaran'
                                        : status.value === 'completed'
                                          ? 'Tandakan selesai'
                                          : 'Batalkan program'}
                                </Button>
                            ))}
                        </div>
                    </div>

                    <InputError message={errors?.status} />
                </div>

                <div className="grid items-start gap-8 lg:grid-cols-2">
                    <dl
                        className="space-y-3 rounded-lg border p-4"
                        data-test="program-details"
                    >
                        <Field label="Tarikh">
                            {formatDate(program.held_on)}
                        </Field>
                        <Field label="Masa">
                            {program.starts_at} - {program.ends_at}
                        </Field>
                        <Field label="Lokasi">{program.location}</Field>
                        <Field label="Daerah Mengundi">
                            {program.polling_district
                                ? `${program.polling_district.code} ${program.polling_district.name}`
                                : '-'}
                        </Field>
                        <Field label="Jenis aktiviti">
                            {program.activity_type.label}
                        </Field>
                        <Field label="Dicipta oleh">{program.created_by}</Field>
                    </dl>

                    <section className="space-y-4" data-test="counters">
                        <Heading
                            variant="small"
                            title="Kaunter"
                            description="Petugas memilih kaunter apabila merekod kehadiran. Setiap program bermula dengan Kaunter 01."
                        />

                        <InputError message={errors?.counter} />

                        <ul className="divide-y rounded-lg border">
                            {counters.map((counter) => (
                                <li
                                    key={counter.id}
                                    className="flex items-center justify-between gap-3 px-4 py-3 text-sm"
                                >
                                    <div>
                                        <span className="font-medium">
                                            {counter.name}
                                        </span>
                                        <span className="ml-2 text-muted-foreground">
                                            {counter.attendances} kehadiran
                                        </span>
                                    </div>
                                    {program.can_edit &&
                                        counter.attendances === 0 &&
                                        counters.length > 1 && (
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                aria-label={`Buang ${counter.name}`}
                                                onClick={() =>
                                                    router.delete(
                                                        removeCounter.url({
                                                            program: program.id,
                                                            counter: counter.id,
                                                        }),
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                <Trash2 />
                                            </Button>
                                        )}
                                </li>
                            ))}
                        </ul>

                        {program.can_edit && (
                            <Form
                                {...addCounter.form(program.id)}
                                options={{ preserveScroll: true }}
                                resetOnSuccess={['name']}
                                className="flex flex-wrap items-start gap-2"
                            >
                                {({ processing, errors: formErrors }) => (
                                    <>
                                        <div className="grid gap-2">
                                            <Label
                                                htmlFor="counter-name"
                                                className="sr-only"
                                            >
                                                Nama kaunter
                                            </Label>
                                            <Input
                                                id="counter-name"
                                                name="name"
                                                required
                                                maxLength={50}
                                                autoComplete="off"
                                                placeholder="Contoh: Kaunter 02"
                                            />
                                            <InputError
                                                message={formErrors.name}
                                            />
                                        </div>
                                        <Button
                                            type="submit"
                                            variant="outline"
                                            disabled={processing}
                                        >
                                            {processing ? (
                                                <Spinner />
                                            ) : (
                                                <Plus />
                                            )}
                                            Tambah kaunter
                                        </Button>
                                    </>
                                )}
                            </Form>
                        )}
                    </section>
                </div>
            </div>

            <Dialog
                open={pending !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setPending(null);
                    }
                }}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {pending?.value === 'cancelled'
                                ? 'Batalkan program?'
                                : 'Tandakan program selesai?'}
                        </DialogTitle>
                        <DialogDescription>
                            {pending ? confirmationText[pending.value] : ''}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button variant="secondary">Kembali</Button>
                        </DialogClose>
                        <Button
                            variant={
                                pending?.value === 'cancelled'
                                    ? 'destructive'
                                    : 'default'
                            }
                            disabled={saving}
                            onClick={() => pending && move(pending)}
                            data-test="confirm-status-button"
                        >
                            {saving && <Spinner />}
                            {pending?.value === 'cancelled'
                                ? 'Batalkan program'
                                : 'Tandakan selesai'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

ProgramShow.layout = {
    breadcrumbs: [
        { title: 'Program', href: index() },
        { title: 'Butiran program', href: index() },
    ],
};
