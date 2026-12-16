import { Head, Link, router, useHttp, usePage } from '@inertiajs/react';
import {
    ArrowLeft,
    CheckCircle2,
    Search,
    UserPlus,
    Wifi,
    WifiOff,
} from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { CheckInAidPanel } from '@/components/checkin-aid-panel';
import type { AidPerson } from '@/components/checkin-aid-panel';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { OfflineEntryForm } from '@/components/offline-entry-form';
import { OfflineQueuePanel } from '@/components/offline-queue-panel';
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
import { isNetworkError, useOfflineQueue } from '@/hooks/use-offline-queue';
import { index, lookup } from '@/routes/checkin';
import { store as recordAttendance } from '@/routes/checkin/attendances';
import { store as registerTemporary } from '@/routes/checkin/temporary';
import type { OfflineEntry } from '@/lib/offline-queue';
import { cacheCounterPage } from '@/lib/service-worker';
import type {
    BangsaOption,
    CheckInAid,
    CheckInProgram,
    Counter,
    LookupResult,
    RecentCheckIn,
    RecordedResult,
} from '@/types';

type Props = {
    program: CheckInProgram;
    counters: Counter[];
    bangsa_options: BangsaOption[];
    attendance_count: number;
    recent: RecentCheckIn[];
    aid: CheckInAid;
};

type CheckInForm = {
    ic: string;
    counter_id: string;
    bangsa: string;
    privacy_notice_confirmed: boolean;
    name: string;
};

const NOT_STATED = 'tidak_dinyatakan';

const formatDate = (isoDate: string) =>
    new Date(`${isoDate}T00:00:00`).toLocaleDateString('ms-MY', {
        dateStyle: 'full',
    });

const formatTime = (iso: string) =>
    new Date(iso).toLocaleTimeString('ms-MY', { timeStyle: 'short' });

export default function CheckInShow({
    program,
    counters,
    bangsa_options,
    attendance_count,
    recent,
    aid,
}: Props) {
    const { auth, privacy_notice_required: privacyRequired } = usePage().props;
    const storageKey = `jejak171.counter.${program.id}`;

    // The counter is chosen at the start of a session and remembered on this device for this program.
    const [counterId, setCounterId] = useState(() => {
        const saved =
            typeof window === 'undefined'
                ? null
                : window.localStorage.getItem(storageKey);

        return counters.some((counter) => String(counter.id) === saved)
            ? (saved as string)
            : String(counters[0]?.id ?? '');
    });

    // useHttp sends JSON and never navigates. With no remember key, the IC typed here is not saved in the
    // browser's history state either: it lives in memory only, until the person is recorded or cancelled.
    const form = useHttp<CheckInForm>({
        ic: '',
        counter_id: counterId,
        bangsa: NOT_STATED,
        privacy_notice_confirmed: false,
        name: '',
    });

    const [result, setResult] = useState<LookupResult | null>(null);
    const [recorded, setRecorded] = useState<RecordedResult | null>(null);
    const [count, setCount] = useState(attendance_count);
    // Someone just recorded as present, who may be handed aid. Kept in memory only, like the IC itself.
    const [aidPerson, setAidPerson] = useState<AidPerson | null>(null);
    const icInput = useRef<HTMLInputElement>(null);

    const onSynced = useCallback((attendanceCount: number) => {
        setCount(attendanceCount);
        router.reload({ only: ['recent', 'attendance_count'] });
    }, []);

    // Keep a copy of this page for a reload with no connection (production build only).
    useEffect(() => {
        void cacheCounterPage(window.location.pathname);
    }, []);

    const offline = useOfflineQueue({
        programId: program.id,
        userId: auth.user.id,
        onSynced,
    });

    const clearPerson = () => {
        form.setData({
            ...form.data,
            ic: '',
            bangsa: NOT_STATED,
            privacy_notice_confirmed: false,
            name: '',
        });
        form.clearErrors();
        setResult(null);
    };

    const chooseCounter = (value: string) => {
        setCounterId(value);
        form.setData('counter_id', value);
        window.localStorage.setItem(storageKey, value);
    };

    const check = async (event: FormEvent) => {
        event.preventDefault();
        setRecorded(null);
        setResult(null);
        setAidPerson(null);

        try {
            setResult(
                (await form.post(lookup.url(program.id))) as LookupResult,
            );
        } catch (error) {
            // A validation error is shown under the field from form.errors. With no connection at all,
            // the counter switches to offline entry.
            if (isNetworkError(error)) {
                offline.reportNetworkFailure();
            }
        }
    };

    const record = async (event: FormEvent, url: string) => {
        event.preventDefault();

        try {
            const answer = (await form.post(url)) as RecordedResult;

            setRecorded(answer);
            setCount(answer.attendance_count);
            setAidPerson(
                aid.enabled
                    ? {
                          ic: form.data.ic,
                          name: answer.name,
                          masked_ic: answer.masked_ic,
                          aid_given: [],
                      }
                    : null,
            );
            clearPerson();
            router.reload({ only: ['recent'] });
            icInput.current?.focus();
        } catch (error) {
            // Shown under the field from form.errors. If the connection dropped, nothing was recorded:
            // the person is re-entered in offline mode, so keep what was typed.
            if (isNetworkError(error)) {
                offline.reportNetworkFailure();
            }
        }
    };

    const saveOffline = async (entry: OfflineEntry) => {
        await offline.enqueue(Number(counterId), entry);
    };

    const bangsaAndNotice = (
        <>
            <div className="grid gap-2">
                <Label htmlFor="bangsa">Bangsa (pilihan)</Label>
                <Select
                    value={form.data.bangsa}
                    onValueChange={(value) => form.setData('bangsa', value)}
                >
                    <SelectTrigger id="bangsa" className="w-full sm:w-72">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {bangsa_options.map((option) => (
                            <SelectItem key={option.value} value={option.value}>
                                {option.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <p className="text-xs text-muted-foreground">
                    Pengisytiharan sukarela oleh peserta sendiri. Jangan meneka.
                </p>
                <InputError message={form.errors.bangsa} />
            </div>

            {privacyRequired && (
                <div className="grid gap-2">
                    <div className="flex items-start gap-3">
                        <Checkbox
                            id="privacy_notice_confirmed"
                            checked={form.data.privacy_notice_confirmed}
                            onCheckedChange={(checked) =>
                                form.setData(
                                    'privacy_notice_confirmed',
                                    checked === true,
                                )
                            }
                        />
                        <div className="grid gap-1">
                            <Label htmlFor="privacy_notice_confirmed">
                                Notis privasi telah disampaikan
                            </Label>
                            <p className="text-xs text-muted-foreground">
                                Bacakan notis privasi yang diluluskan kepada
                                peserta sebelum menanda kotak ini.
                            </p>
                        </div>
                    </div>
                    <InputError
                        message={form.errors.privacy_notice_confirmed}
                    />
                </div>
            )}
        </>
    );

    return (
        <>
            <Head title={`Pendaftaran: ${program.name}`} />

            <div className="space-y-6 px-4 py-6">
                <div className="space-y-3">
                    <Button variant="ghost" size="sm" asChild className="-ml-3">
                        <Link href={index()}>
                            <ArrowLeft />
                            Semua program
                        </Link>
                    </Button>
                    <Heading
                        title={program.name}
                        description={`${formatDate(program.held_on)}, ${program.starts_at} - ${program.ends_at} · ${program.location}`}
                    />
                </div>

                {offline.available && (
                    <div
                        className={
                            offline.offlineMode
                                ? 'flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-500/50 bg-amber-50 p-4 text-sm dark:bg-amber-950/30'
                                : 'flex justify-end'
                        }
                        data-test="offline-banner"
                    >
                        {offline.offlineMode && (
                            <div className="flex items-start gap-3">
                                <WifiOff className="mt-0.5 size-5 shrink-0 text-amber-600" />
                                <div>
                                    <div className="font-medium">
                                        Mod luar talian
                                    </div>
                                    <div className="text-muted-foreground">
                                        Rekod tidak dapat disemak sekarang.
                                        Entri disimpan pada peranti ini dan
                                        dihantar apabila sambungan pulih.
                                        Bantuan tidak boleh direkodkan luar
                                        talian.
                                    </div>
                                </div>
                            </div>
                        )}
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() => offline.setManual(!offline.manual)}
                        >
                            {offline.manual ? <Wifi /> : <WifiOff />}
                            {offline.manual
                                ? 'Kembali dalam talian'
                                : 'Mod luar talian'}
                        </Button>
                    </div>
                )}

                {counters.length === 0 && (
                    <p className="rounded-lg border border-destructive/50 p-4 text-sm text-destructive">
                        Program ini belum mempunyai kaunter. Minta Pegawai
                        menambah kaunter pada halaman program.
                    </p>
                )}

                <div className="grid items-start gap-8 lg:grid-cols-2">
                    <section className="space-y-5">
                        <Heading
                            variant="small"
                            title="Rekod kehadiran"
                            description="Masukkan nombor IC, semak rekod, kemudian rekod kehadiran."
                        />

                        {recorded && (
                            <div
                                className="flex items-start gap-3 rounded-lg border border-green-600/40 bg-green-50 p-4 text-sm dark:bg-green-950/30"
                                role="status"
                                data-test="recorded-banner"
                            >
                                <CheckCircle2 className="mt-0.5 size-5 shrink-0 text-green-600" />
                                <div>
                                    <div className="font-medium">
                                        Kehadiran direkodkan: {recorded.name}
                                    </div>
                                    <div className="text-muted-foreground">
                                        {recorded.masked_ic} ·{' '}
                                        {recorded.counter} ·{' '}
                                        {formatTime(recorded.recorded_at)}
                                    </div>
                                </div>
                            </div>
                        )}

                        {offline.offlineMode && (
                            <OfflineEntryForm
                                bangsaOptions={bangsa_options}
                                onSave={saveOffline}
                            />
                        )}

                        {!offline.offlineMode && (
                            <>
                                <form
                                    onSubmit={check}
                                    className="space-y-4 rounded-lg border p-4"
                                    data-test="lookup-form"
                                >
                                    <div className="grid gap-2">
                                        <Label htmlFor="ic">No. IC</Label>
                                        <Input
                                            ref={icInput}
                                            id="ic"
                                            name="ic"
                                            value={form.data.ic}
                                            onChange={(event) => {
                                                form.setData(
                                                    'ic',
                                                    event.target.value,
                                                );
                                                setResult(null);
                                            }}
                                            inputMode="numeric"
                                            autoComplete="off"
                                            autoFocus
                                            required
                                            maxLength={20}
                                            placeholder="000000-00-0000"
                                        />
                                        {/* The IC error belongs to whichever step is on screen. */}
                                        {result === null && (
                                            <InputError
                                                message={form.errors.ic}
                                            />
                                        )}
                                    </div>

                                    <Button
                                        type="submit"
                                        disabled={
                                            form.processing ||
                                            form.data.ic === ''
                                        }
                                    >
                                        {form.processing && result === null ? (
                                            <Spinner />
                                        ) : (
                                            <Search />
                                        )}
                                        Semak rekod
                                    </Button>
                                </form>

                                {(result?.status === 'voter' ||
                                    result?.status === 'temporary') && (
                                    <div
                                        className="space-y-4 rounded-lg border p-4"
                                        data-test="match-panel"
                                    >
                                        <div className="flex items-start justify-between gap-3">
                                            <div>
                                                <div className="text-lg font-semibold">
                                                    {result.name}
                                                </div>
                                                <div className="text-sm text-muted-foreground">
                                                    {result.masked_ic}
                                                </div>
                                                {result.status === 'voter' && (
                                                    <div className="text-sm text-muted-foreground">
                                                        {result.dun} ·{' '}
                                                        {
                                                            result.polling_district
                                                        }
                                                    </div>
                                                )}
                                            </div>
                                            <Badge
                                                variant={
                                                    result.status === 'voter'
                                                        ? 'outline'
                                                        : 'secondary'
                                                }
                                            >
                                                {result.status === 'voter'
                                                    ? 'Pengundi P.171'
                                                    : 'Peserta sementara'}
                                            </Badge>
                                        </div>

                                        {result.already_attended ? (
                                            <p
                                                className="rounded-md bg-muted p-3 text-sm"
                                                data-test="already-attended"
                                            >
                                                Peserta ini sudah direkodkan
                                                hadir di program ini.
                                            </p>
                                        ) : (
                                            <form
                                                onSubmit={(event) =>
                                                    record(
                                                        event,
                                                        recordAttendance.url(
                                                            program.id,
                                                        ),
                                                    )
                                                }
                                                className="space-y-4"
                                            >
                                                {bangsaAndNotice}
                                                <InputError
                                                    message={
                                                        form.errors.ic ??
                                                        form.errors.counter_id
                                                    }
                                                />
                                                <div className="flex flex-wrap gap-3">
                                                    <Button
                                                        type="submit"
                                                        disabled={
                                                            form.processing
                                                        }
                                                        data-test="record-button"
                                                    >
                                                        {form.processing ? (
                                                            <Spinner />
                                                        ) : (
                                                            <CheckCircle2 />
                                                        )}
                                                        Rekod kehadiran
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        onClick={clearPerson}
                                                    >
                                                        Batal
                                                    </Button>
                                                </div>
                                            </form>
                                        )}

                                        {result.already_attended &&
                                            aid.enabled && (
                                                <CheckInAidPanel
                                                    key={result.masked_ic}
                                                    programId={program.id}
                                                    person={{
                                                        ic: form.data.ic,
                                                        name: result.name,
                                                        masked_ic:
                                                            result.masked_ic,
                                                        aid_given:
                                                            result.aid_given,
                                                    }}
                                                    types={aid.types}
                                                    onRecorded={(aidGiven) =>
                                                        setResult({
                                                            ...result,
                                                            aid_given: aidGiven,
                                                        })
                                                    }
                                                />
                                            )}

                                        {result.already_attended && (
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                onClick={clearPerson}
                                            >
                                                Semak peserta lain
                                            </Button>
                                        )}
                                    </div>
                                )}

                                {aidPerson && (
                                    <CheckInAidPanel
                                        key={aidPerson.masked_ic}
                                        programId={program.id}
                                        person={aidPerson}
                                        types={aid.types}
                                        onRecorded={(aidGiven) =>
                                            setAidPerson({
                                                ...aidPerson,
                                                aid_given: aidGiven,
                                            })
                                        }
                                        onDone={() => {
                                            setAidPerson(null);
                                            icInput.current?.focus();
                                        }}
                                    />
                                )}

                                {result?.status === 'not_found' && (
                                    <form
                                        onSubmit={(event) =>
                                            record(
                                                event,
                                                registerTemporary.url(
                                                    program.id,
                                                ),
                                            )
                                        }
                                        className="space-y-4 rounded-lg border p-4"
                                        data-test="not-found-panel"
                                    >
                                        <div>
                                            <div className="font-semibold">
                                                Tiada rekod dalam daftar pemilih
                                                P.171
                                            </div>
                                            <p className="text-sm text-muted-foreground">
                                                Peserta ini masih boleh hadir
                                                dan menerima bantuan. Daftarkan
                                                sebagai peserta sementara. Rekod
                                                akan disemak oleh Pegawai
                                                selepas program.
                                            </p>
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="name">
                                                Nama peserta
                                            </Label>
                                            <Input
                                                id="name"
                                                name="name"
                                                value={form.data.name}
                                                onChange={(event) =>
                                                    form.setData(
                                                        'name',
                                                        event.target.value,
                                                    )
                                                }
                                                required
                                                maxLength={255}
                                                autoComplete="off"
                                            />
                                            <InputError
                                                message={form.errors.name}
                                            />
                                        </div>

                                        {bangsaAndNotice}

                                        <InputError
                                            message={
                                                form.errors.ic ??
                                                form.errors.counter_id
                                            }
                                        />

                                        <div className="flex flex-wrap gap-3">
                                            <Button
                                                type="submit"
                                                disabled={form.processing}
                                                data-test="register-temporary-button"
                                            >
                                                {form.processing ? (
                                                    <Spinner />
                                                ) : (
                                                    <UserPlus />
                                                )}
                                                Daftar peserta sementara
                                            </Button>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                onClick={clearPerson}
                                            >
                                                Batal
                                            </Button>
                                        </div>
                                    </form>
                                )}
                            </>
                        )}
                    </section>

                    <section className="space-y-5">
                        <Heading
                            variant="small"
                            title="Kaunter anda"
                            description="Pilih kaunter di mana anda bertugas. Pilihan diingati pada peranti ini."
                        />

                        <div className="space-y-4 rounded-lg border p-4">
                            <div className="grid gap-2">
                                <Label htmlFor="counter">Kaunter</Label>
                                <Select
                                    value={counterId}
                                    onValueChange={chooseCounter}
                                >
                                    <SelectTrigger
                                        id="counter"
                                        className="w-full sm:w-72"
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {counters.map((counter) => (
                                            <SelectItem
                                                key={counter.id}
                                                value={String(counter.id)}
                                            >
                                                {counter.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="text-sm">
                                <span className="text-muted-foreground">
                                    Jumlah kehadiran program ini:{' '}
                                </span>
                                <span
                                    className="font-semibold"
                                    data-test="attendance-count"
                                >
                                    {count}
                                </span>
                            </div>
                        </div>

                        <OfflineQueuePanel
                            items={offline.items}
                            counters={counters}
                            syncing={offline.syncing}
                            online={offline.deviceOnline}
                            notice={offline.notice}
                            onSync={() => void offline.sync()}
                            onDiscard={(id) => void offline.discard(id)}
                        />

                        <Heading
                            variant="small"
                            title="Direkodkan oleh anda"
                            description="5 rekod terakhir anda di program ini."
                        />

                        {recent.length === 0 ? (
                            <p className="rounded-lg border p-4 text-sm text-muted-foreground">
                                Belum ada rekod.
                            </p>
                        ) : (
                            <ul className="divide-y rounded-lg border">
                                {recent.map((item) => (
                                    <li
                                        key={item.id}
                                        className="flex items-center justify-between gap-3 px-4 py-3 text-sm"
                                    >
                                        <div>
                                            <div className="font-medium">
                                                {item.name}
                                            </div>
                                            <div className="text-muted-foreground">
                                                {item.masked_ic} ·{' '}
                                                {item.counter}
                                            </div>
                                        </div>
                                        <div className="flex items-center gap-2">
                                            {item.kind === 'temporary' && (
                                                <Badge variant="secondary">
                                                    Sementara
                                                </Badge>
                                            )}
                                            <span className="text-muted-foreground">
                                                {formatTime(item.recorded_at)}
                                            </span>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                </div>
            </div>
        </>
    );
}

CheckInShow.layout = {
    breadcrumbs: [{ title: 'Pendaftaran Peserta', href: index() }],
};
