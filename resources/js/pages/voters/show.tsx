import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft, History, Save } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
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
import { history as personHistory, index } from '@/routes/voters';
import { update } from '@/routes/voters/profile';
import type { BangsaOption, VoterDetails, VoterProfileNotes } from '@/types';

type Props = {
    voter: VoterDetails;
    profile: VoterProfileNotes;
    bangsa_options: BangsaOption[];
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

/** An editable row laid out like Field, so the labels line up with the read-only rows above it. */
function FormRow({
    label,
    htmlFor,
    children,
}: {
    label: string;
    htmlFor: string;
    children: React.ReactNode;
}) {
    return (
        <div className="grid gap-1 sm:grid-cols-[11rem_1fr] sm:gap-4">
            <Label
                htmlFor={htmlFor}
                className="text-sm font-normal text-muted-foreground sm:pt-2"
            >
                {label}
            </Label>
            <div className="grid gap-2">{children}</div>
        </div>
    );
}

const formatDateTime = (iso: string) =>
    new Date(iso).toLocaleString('ms-MY', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });

export default function VoterShow({ voter, profile, bangsa_options }: Props) {
    const [bangsa, setBangsa] = useState(profile.bangsa);

    return (
        <>
            <Head title={`Profil Pengundi: ${voter.name}`} />

            <div className="space-y-8 px-4 py-6">
                <div className="space-y-3">
                    <Button variant="ghost" size="sm" asChild className="-ml-3">
                        <Link href={index()}>
                            <ArrowLeft />
                            Carian baharu
                        </Link>
                    </Button>
                    <div className="flex flex-wrap items-start justify-between gap-3">
                        <Heading
                            title={voter.name}
                            description="Maklumat Pengundi"
                        />
                        <Button variant="outline" asChild>
                            <Link href={personHistory(voter.id)}>
                                <History />
                                Sejarah individu
                            </Link>
                        </Button>
                    </div>
                </div>

                <section className="space-y-4">
                    <Heading variant="small" title="Profil Pengundi" />

                    {/* Two cards under one heading, same top and same height: what the roll says, and what this workspace adds. */}
                    <div className="grid items-stretch gap-6 lg:grid-cols-2">
                        <dl
                            className="space-y-3 rounded-lg border p-4"
                            data-test="voter-details"
                        >
                            <Field label="Parlimen">{voter.parlimen}</Field>
                            <Field label="DUN">
                                {voter.dun.code} {voter.dun.name}
                            </Field>
                            <Field label="Daerah Mengundi">
                                {voter.polling_district.code}{' '}
                                {voter.polling_district.name}
                            </Field>
                            <Field label="Nama">{voter.name}</Field>
                            <Field label="No. IC">{voter.masked_ic}</Field>
                            <Field label="Jantina">{voter.gender ?? '-'}</Field>
                            <Field label="Umur">
                                {voter.age !== null
                                    ? `${voter.age} tahun`
                                    : '-'}
                            </Field>
                            <Field label="Alamat Berdaftar">
                                {voter.roll_address ?? '-'}
                            </Field>
                        </dl>

                        <Form
                            {...update.form(voter.id)}
                            options={{ preserveScroll: true }}
                            className="space-y-3 rounded-lg border p-4"
                            data-test="voter-profile-form"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <FormRow
                                        label="Alamat disahkan"
                                        htmlFor="verified_address"
                                    >
                                        <Input
                                            id="verified_address"
                                            name="verified_address"
                                            defaultValue={
                                                profile.verified_address ?? ''
                                            }
                                            maxLength={500}
                                            autoComplete="off"
                                            placeholder={
                                                voter.roll_address ??
                                                'Alamat yang telah disahkan'
                                            }
                                        />
                                        <InputError
                                            message={errors.verified_address}
                                        />
                                    </FormRow>

                                    <FormRow label="Bangsa" htmlFor="bangsa">
                                        <input
                                            type="hidden"
                                            name="bangsa"
                                            value={bangsa}
                                        />
                                        <Select
                                            value={bangsa}
                                            onValueChange={setBangsa}
                                        >
                                            <SelectTrigger
                                                id="bangsa"
                                                className="w-full sm:w-72"
                                            >
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {bangsa_options.map(
                                                    (option) => (
                                                        <SelectItem
                                                            key={option.value}
                                                            value={option.value}
                                                        >
                                                            {option.label}
                                                        </SelectItem>
                                                    ),
                                                )}
                                            </SelectContent>
                                        </Select>
                                        <InputError message={errors.bangsa} />
                                    </FormRow>

                                    <FormRow label="Catatan" htmlFor="remarks">
                                        <Textarea
                                            id="remarks"
                                            name="remarks"
                                            defaultValue={profile.remarks ?? ''}
                                            maxLength={2000}
                                            rows={4}
                                        />
                                        <InputError message={errors.remarks} />
                                    </FormRow>

                                    <div className="grid gap-1 sm:grid-cols-[11rem_1fr] sm:gap-4">
                                        <div className="flex flex-wrap items-center gap-4 sm:col-start-2">
                                            <Button
                                                type="submit"
                                                disabled={processing}
                                            >
                                                {processing ? (
                                                    <Spinner />
                                                ) : (
                                                    <Save />
                                                )}
                                                Simpan profil
                                            </Button>

                                            {profile.verified_at && (
                                                <p className="text-xs text-muted-foreground">
                                                    Dikemas kini oleh{' '}
                                                    {profile.verified_by ?? '-'}{' '}
                                                    pada{' '}
                                                    {formatDateTime(
                                                        profile.verified_at,
                                                    )}
                                                </p>
                                            )}
                                        </div>
                                    </div>
                                </>
                            )}
                        </Form>
                    </div>
                </section>
            </div>
        </>
    );
}

VoterShow.layout = {
    breadcrumbs: [
        {
            title: 'Profil Pengundi',
            href: index(),
        },
    ],
};
