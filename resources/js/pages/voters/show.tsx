import { Form, Head, Link, usePage } from '@inertiajs/react';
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

const formatDateTime = (iso: string) =>
    new Date(iso).toLocaleString('ms-MY', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });

export default function VoterShow({ voter, profile, bangsa_options }: Props) {
    const { workspace } = usePage().props;
    const [bangsa, setBangsa] = useState(profile.bangsa);

    const addressIsVerified = profile.verified_address !== null;

    return (
        <>
            <Head title={`Profil ${voter.name}`} />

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
                            description={`Daftar pemilih bersama. Catatan di bawah hanya kelihatan dalam ruang kerja ${workspace?.name ?? ''}.`}
                        />
                        <Button variant="outline" asChild>
                            <Link href={personHistory(voter.id)}>
                                <History />
                                Sejarah individu
                            </Link>
                        </Button>
                    </div>
                </div>

                {/* Side by side on wide screens, stacked on narrow ones. */}
                <div className="grid items-start gap-8 lg:grid-cols-2">
                    <section className="space-y-4">
                        <Heading
                            variant="small"
                            title="Maklumat daftar pemilih"
                            description="Daripada daftar SPR. Tidak boleh diubah."
                        />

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
                            <Field label="Alamat (daftar SPR)">
                                {voter.roll_address ?? '-'}
                            </Field>
                        </dl>
                    </section>

                    <section className="space-y-4">
                        <Heading
                            variant="small"
                            title="Profil ruang kerja"
                            description="Alamat disahkan, bangsa dan catatan disimpan berasingan daripada daftar SPR."
                        />

                        <Form
                            {...update.form(voter.id)}
                            options={{ preserveScroll: true }}
                            className="space-y-5 rounded-lg border p-4"
                            data-test="voter-profile-form"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="verified_address">
                                            Alamat disahkan
                                        </Label>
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
                                        <p className="text-xs text-muted-foreground">
                                            {addressIsVerified
                                                ? 'Alamat ini menggantikan alamat daftar SPR. Kosongkan untuk kembali kepada alamat SPR.'
                                                : 'Kosong: alamat daftar SPR digunakan.'}
                                        </p>
                                        <InputError
                                            message={errors.verified_address}
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="bangsa">Bangsa</Label>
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
                                        <p className="text-xs text-muted-foreground">
                                            Pengisytiharan sukarela oleh
                                            individu. Jangan meneka daripada
                                            nama atau IC.
                                        </p>
                                        <InputError message={errors.bangsa} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="remarks">Catatan</Label>
                                        <Textarea
                                            id="remarks"
                                            name="remarks"
                                            defaultValue={profile.remarks ?? ''}
                                            maxLength={2000}
                                            rows={4}
                                        />
                                        <InputError message={errors.remarks} />
                                    </div>

                                    <div className="flex flex-wrap items-center gap-4">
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
                                </>
                            )}
                        </Form>
                    </section>
                </div>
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
