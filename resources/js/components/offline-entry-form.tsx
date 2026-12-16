import { usePage } from '@inertiajs/react';
import { WifiOff } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import type { OfflineEntry } from '@/lib/offline-queue';
import type { BangsaOption } from '@/types';

type Props = {
    bangsaOptions: BangsaOption[];
    /** Saves the entry on the device. Throws if it could not be saved. */
    onSave: (entry: OfflineEntry) => Promise<void>;
};

const NOT_STATED = 'tidak_dinyatakan';

/**
 * Check-in without a connection. The roll cannot be checked, so staff type the IC and name and the server
 * matches the person when the entry is sent. The entry stays on this device until then.
 */
export function OfflineEntryForm({ bangsaOptions, onSave }: Props) {
    const { privacy_notice_required: privacyRequired } = usePage().props;
    const [ic, setIc] = useState('');
    const [name, setName] = useState('');
    const [bangsa, setBangsa] = useState(NOT_STATED);
    const [privacy, setPrivacy] = useState(false);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [saved, setSaved] = useState<string | null>(null);

    const digits = ic.replace(/\D/g, '');

    const submit = async (event: FormEvent) => {
        event.preventDefault();
        setError(null);
        setSaved(null);

        if (digits.length !== 12) {
            setError('No. IC mesti 12 digit.');

            return;
        }

        if (name.trim() === '') {
            setError('Nama peserta wajib diisi apabila luar talian.');

            return;
        }

        if (privacyRequired && !privacy) {
            setError('Sahkan notis privasi telah disampaikan.');

            return;
        }

        setSaving(true);

        try {
            await onSave({
                ic: digits,
                name: name.trim(),
                bangsa,
                privacy_notice_confirmed: privacyRequired && privacy,
            });
            setSaved(`${name.trim()} disimpan pada peranti ini.`);
            setIc('');
            setName('');
            setBangsa(NOT_STATED);
            setPrivacy(false);
        } catch {
            setError('Entri tidak dapat disimpan pada peranti ini. Cuba lagi.');
        } finally {
            setSaving(false);
        }
    };

    return (
        <form
            onSubmit={submit}
            className="space-y-4 rounded-lg border p-4"
            data-test="offline-form"
        >
            {saved && (
                <p
                    className="rounded-md bg-muted p-3 text-sm"
                    role="status"
                    data-test="offline-saved"
                >
                    {saved} Akan dihantar apabila sambungan pulih.
                </p>
            )}

            <div className="grid gap-2">
                <Label htmlFor="offline-ic">No. IC</Label>
                <Input
                    id="offline-ic"
                    name="ic"
                    value={ic}
                    onChange={(event) => setIc(event.target.value)}
                    inputMode="numeric"
                    autoComplete="off"
                    maxLength={20}
                    placeholder="000000-00-0000"
                />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="offline-name">Nama peserta</Label>
                <Input
                    id="offline-name"
                    name="name"
                    value={name}
                    onChange={(event) => setName(event.target.value)}
                    maxLength={255}
                    autoComplete="off"
                />
                <p className="text-xs text-muted-foreground">
                    Rekod tidak dapat disemak sekarang. Jika peserta tiada dalam
                    daftar pemilih P.171, nama ini digunakan untuk mendaftarkan
                    peserta sementara.
                </p>
            </div>

            <div className="grid gap-2">
                <Label htmlFor="offline-bangsa">Bangsa (pilihan)</Label>
                <Select value={bangsa} onValueChange={setBangsa}>
                    <SelectTrigger
                        id="offline-bangsa"
                        className="w-full sm:w-72"
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {bangsaOptions.map((option) => (
                            <SelectItem key={option.value} value={option.value}>
                                {option.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>

            {privacyRequired && (
                <div className="flex items-start gap-3">
                    <Checkbox
                        id="offline-privacy"
                        checked={privacy}
                        onCheckedChange={(checked) =>
                            setPrivacy(checked === true)
                        }
                    />
                    <div className="grid gap-1">
                        <Label htmlFor="offline-privacy">
                            Notis privasi telah disampaikan
                        </Label>
                        <p className="text-xs text-muted-foreground">
                            Bacakan notis privasi yang diluluskan kepada peserta
                            sebelum menanda kotak ini.
                        </p>
                    </div>
                </div>
            )}

            <InputError message={error ?? undefined} />

            <Button type="submit" disabled={saving} data-test="offline-save">
                {saving ? <Spinner /> : <WifiOff />}
                Simpan luar talian
            </Button>
        </form>
    );
}
