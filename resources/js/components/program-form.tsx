import { Form } from '@inertiajs/react';
import { Save, Send } from 'lucide-react';
import { useRef, useState } from 'react';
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
import { store, update } from '@/routes/programs';
import type {
    ActivityTypeOption,
    PollingDistrictOption,
    Program,
} from '@/types';

type Props = {
    program?: Program;
    activityTypes: ActivityTypeOption[];
    pollingDistricts: PollingDistrictOption[];
};

// The select cannot hold an empty value, so "no district" is sent as an empty string.
const NO_DISTRICT = 'none';

const formatDate = (isoDate: string) =>
    new Date(`${isoDate}T00:00:00`).toLocaleDateString('ms-MY', {
        dateStyle: 'full',
    });

export function ProgramForm({
    program,
    activityTypes,
    pollingDistricts,
}: Props) {
    const isDraft = !program || program.status.value === 'draft';
    const fixed = program?.fixed_date_and_type ?? false;

    const [activityType, setActivityType] = useState(
        program?.activity_type.value ?? activityTypes[0]?.value ?? '',
    );
    const [district, setDistrict] = useState(
        program?.polling_district
            ? String(program.polling_district.id)
            : NO_DISTRICT,
    );

    // Which button was pressed: Simpan draf or Buka pendaftaran. Set on click, before the form submits.
    const actionInput = useRef<HTMLInputElement>(null);
    const pressed = (action: 'draft' | 'open') => () => {
        if (actionInput.current) {
            actionInput.current.value = action;
        }
    };

    return (
        <Form
            {...(program ? update.form(program.id) : store.form())}
            className="max-w-3xl space-y-5 rounded-lg border p-4"
            data-test="program-form"
        >
            {({ processing, errors }) => (
                <>
                    <input
                        ref={actionInput}
                        type="hidden"
                        name="action"
                        defaultValue="draft"
                    />

                    <div className="grid gap-2">
                        <Label htmlFor="name">Nama program</Label>
                        <Input
                            id="name"
                            name="name"
                            defaultValue={program?.name ?? ''}
                            required
                            maxLength={255}
                            autoComplete="off"
                            placeholder="Contoh: Program Santuni Warga Emas"
                        />
                        <InputError message={errors.name} />
                    </div>

                    <div className="grid gap-4 sm:grid-cols-3">
                        <div className="grid gap-2">
                            <Label htmlFor="held_on">Tarikh</Label>
                            {fixed && program ? (
                                <p className="text-sm font-medium">
                                    {formatDate(program.held_on)}
                                </p>
                            ) : (
                                <Input
                                    id="held_on"
                                    type="date"
                                    name="held_on"
                                    defaultValue={program?.held_on ?? ''}
                                    required
                                />
                            )}
                            <InputError message={errors.held_on} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="starts_at">Masa mula</Label>
                            <Input
                                id="starts_at"
                                type="time"
                                name="starts_at"
                                defaultValue={program?.starts_at ?? ''}
                                required
                            />
                            <InputError message={errors.starts_at} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="ends_at">Masa tamat</Label>
                            <Input
                                id="ends_at"
                                type="time"
                                name="ends_at"
                                defaultValue={program?.ends_at ?? ''}
                                required
                            />
                            <InputError message={errors.ends_at} />
                        </div>
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="location">Lokasi</Label>
                        <Input
                            id="location"
                            name="location"
                            defaultValue={program?.location ?? ''}
                            required
                            maxLength={255}
                            autoComplete="off"
                            placeholder="Contoh: Dewan Komuniti Kampung Likas"
                        />
                        <InputError message={errors.location} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="polling_district_id">
                            Daerah Mengundi (pilihan)
                        </Label>
                        <input
                            type="hidden"
                            name="polling_district_id"
                            value={district === NO_DISTRICT ? '' : district}
                        />
                        <Select value={district} onValueChange={setDistrict}>
                            <SelectTrigger
                                id="polling_district_id"
                                className="w-full sm:w-96"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value={NO_DISTRICT}>
                                    Tiada (tidak dikaitkan dengan PDM)
                                </SelectItem>
                                {pollingDistricts.map((option) => (
                                    <SelectItem
                                        key={option.id}
                                        value={String(option.id)}
                                    >
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <p className="text-xs text-muted-foreground">
                            Hanya untuk penapis DUN dan PDM pada dashboard.
                        </p>
                        <InputError message={errors.polling_district_id} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="activity_type">Jenis aktiviti</Label>
                        {fixed && program ? (
                            <p className="text-sm font-medium">
                                {program.activity_type.label}
                            </p>
                        ) : (
                            <>
                                <input
                                    type="hidden"
                                    name="activity_type"
                                    value={activityType}
                                />
                                <Select
                                    value={activityType}
                                    onValueChange={setActivityType}
                                >
                                    <SelectTrigger
                                        id="activity_type"
                                        className="w-full sm:w-96"
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {activityTypes.map((option) => (
                                            <SelectItem
                                                key={option.value}
                                                value={option.value}
                                            >
                                                {option.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </>
                        )}
                        <InputError message={errors.activity_type} />
                    </div>

                    {fixed && (
                        <p className="text-xs text-muted-foreground">
                            Pendaftaran telah dibuka, jadi tarikh dan jenis
                            aktiviti tidak boleh diubah.
                        </p>
                    )}

                    <div className="flex flex-wrap gap-3">
                        {isDraft ? (
                            <>
                                <Button
                                    type="submit"
                                    variant="secondary"
                                    disabled={processing}
                                    onClick={pressed('draft')}
                                    data-test="save-draft-button"
                                >
                                    {processing ? <Spinner /> : <Save />}
                                    Simpan draf
                                </Button>
                                <Button
                                    type="submit"
                                    disabled={processing}
                                    onClick={pressed('open')}
                                    data-test="open-registration-button"
                                >
                                    {processing ? <Spinner /> : <Send />}
                                    Buka pendaftaran
                                </Button>
                            </>
                        ) : (
                            <Button type="submit" disabled={processing}>
                                {processing ? <Spinner /> : <Save />}
                                Simpan perubahan
                            </Button>
                        )}
                    </div>
                </>
            )}
        </Form>
    );
}
