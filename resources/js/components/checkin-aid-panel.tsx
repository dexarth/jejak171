import { useHttp } from '@inertiajs/react';
import { HandHelping } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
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
import { isNetworkError } from '@/hooks/use-offline-queue';
import { store as recordAid } from '@/routes/checkin/aid';
import type { AidGiven, AidRecordedResult } from '@/types';

export type AidPerson = {
    /** Held in memory only, so the aid can be tied to the person just checked. Never stored or put in a URL. */
    ic: string;
    name: string;
    masked_ic: string;
    aid_given: AidGiven[];
};

type Props = {
    programId: number;
    person: AidPerson;
    types: { id: number; name: string }[];
    onRecorded: (aidGiven: AidGiven[]) => void;
    onDone?: () => void;
};

/** "Rekod serahan bantuan" at the counter, for someone already recorded as present. */
export function CheckInAidPanel({
    programId,
    person,
    types,
    onRecorded,
    onDone,
}: Props) {
    const form = useHttp({
        ic: person.ic,
        aid_type_id: types.length === 1 ? String(types[0].id) : '',
        quantity: '1',
    });
    const [message, setMessage] = useState<string | null>(null);

    const submit = async (event: FormEvent) => {
        event.preventDefault();
        setMessage(null);

        try {
            const answer = (await form.post(
                recordAid.url(programId),
            )) as AidRecordedResult;

            setMessage(
                answer.handoff_status === 'Direkodkan'
                    ? `${answer.aid_type} × ${answer.quantity} direkodkan.`
                    : `${answer.aid_type} × ${answer.quantity} direkodkan (${answer.handoff_status.toLowerCase()}).`,
            );
            form.setData({
                ...form.data,
                aid_type_id: types.length === 1 ? String(types[0].id) : '',
                quantity: '1',
            });
            onRecorded(answer.aid_given);
        } catch (error) {
            if (isNetworkError(error)) {
                setMessage(
                    'Tiada sambungan. Bantuan tidak boleh direkodkan luar talian. Cuba lagi apabila sambungan pulih.',
                );
            }
            // Other errors are shown under the fields from form.errors.
        }
    };

    return (
        <div className="space-y-4 rounded-lg border p-4" data-test="aid-panel">
            <div className="flex items-start justify-between gap-3">
                <div>
                    <div className="flex items-center gap-2 font-semibold">
                        <HandHelping className="size-4" />
                        Serahan bantuan
                    </div>
                    <div className="text-sm text-muted-foreground">
                        {person.name} · {person.masked_ic}
                    </div>
                </div>
                {onDone && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={onDone}
                    >
                        Selesai
                    </Button>
                )}
            </div>

            {person.aid_given.length > 0 && (
                <ul
                    className="divide-y rounded-md border text-sm"
                    data-test="aid-given"
                >
                    {person.aid_given.map((item, index) => (
                        <li
                            key={`${item.aid_type}-${index}`}
                            className="flex items-center justify-between gap-3 px-3 py-2"
                        >
                            <span>
                                {item.aid_type} × {item.quantity}
                            </span>
                            <Badge variant="secondary">{item.status}</Badge>
                        </li>
                    ))}
                </ul>
            )}

            {types.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    Belum ada jenis bantuan. Minta Pentadbir menambahnya di
                    halaman Jenis Bantuan.
                </p>
            ) : (
                <form onSubmit={submit} className="space-y-4">
                    <div className="grid gap-4 sm:grid-cols-[1fr_8rem]">
                        <div className="grid gap-2">
                            <Label htmlFor="aid_type_id">Jenis bantuan</Label>
                            <Select
                                value={form.data.aid_type_id}
                                onValueChange={(value) =>
                                    form.setData('aid_type_id', value)
                                }
                            >
                                <SelectTrigger
                                    id="aid_type_id"
                                    className="w-full"
                                >
                                    <SelectValue placeholder="Pilih bantuan" />
                                </SelectTrigger>
                                <SelectContent>
                                    {types.map((type) => (
                                        <SelectItem
                                            key={type.id}
                                            value={String(type.id)}
                                        >
                                            {type.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={form.errors.aid_type_id} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="quantity">Kuantiti</Label>
                            <Input
                                id="quantity"
                                type="number"
                                min={1}
                                max={1000}
                                inputMode="numeric"
                                value={form.data.quantity}
                                onChange={(event) =>
                                    form.setData('quantity', event.target.value)
                                }
                                required
                            />
                            <InputError message={form.errors.quantity} />
                        </div>
                    </div>

                    <InputError message={form.errors.ic} />

                    <p className="text-xs text-muted-foreground">
                        Bantuan dikira diterima selepas Pegawai atau Pentadbir
                        mengesahkan serahan.
                    </p>

                    <div className="flex flex-wrap items-center gap-3">
                        <Button
                            type="submit"
                            disabled={
                                form.processing || form.data.aid_type_id === ''
                            }
                            data-test="record-aid-button"
                        >
                            {form.processing ? <Spinner /> : <HandHelping />}
                            Rekod serahan
                        </Button>
                        {message && (
                            <span
                                className="text-sm text-green-700 dark:text-green-400"
                                role="status"
                            >
                                {message}
                            </span>
                        )}
                    </div>
                </form>
            )}
        </div>
    );
}
