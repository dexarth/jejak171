import { CloudUpload, Trash2 } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import type { QueueItem } from '@/lib/offline-queue';
import type { Counter } from '@/types';

type Props = {
    items: QueueItem[];
    counters: Counter[];
    syncing: boolean;
    online: boolean;
    notice: string | null;
    onSync: () => void;
    onDiscard: (id: string) => void;
};

const STALE_AFTER_MS = 2 * 24 * 60 * 60 * 1000;

const formatDateTime = (iso: string) =>
    new Date(iso).toLocaleString('ms-MY', {
        dateStyle: 'short',
        timeStyle: 'short',
    });

/** What is saved on this device and not yet accepted by the server. */
export function OfflineQueuePanel({
    items,
    counters,
    syncing,
    online,
    notice,
    onSync,
    onDiscard,
}: Props) {
    if (items.length === 0 && !notice) {
        return null;
    }

    const pending = items.filter((item) => item.state === 'pending').length;
    const stale = items.some(
        (item) =>
            item.state === 'pending' &&
            Date.now() - new Date(item.createdAt).getTime() > STALE_AFTER_MS,
    );

    return (
        <div
            className="space-y-3 rounded-lg border p-4"
            data-test="offline-queue"
        >
            <div className="flex items-center justify-between gap-3">
                <div className="font-semibold">
                    Menunggu penghantaran ({items.length})
                </div>
                {pending > 0 && (
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        onClick={onSync}
                        disabled={syncing || !online}
                    >
                        {syncing ? <Spinner /> : <CloudUpload />}
                        Hantar sekarang
                    </Button>
                )}
            </div>

            {notice && (
                <p className="rounded-md bg-muted p-3 text-sm" role="alert">
                    {notice}
                </p>
            )}

            {stale && (
                <p className="rounded-md bg-muted p-3 text-sm">
                    Ada entri yang sudah lebih 2 hari pada peranti ini. Sambung
                    ke internet secepat mungkin supaya ia dihantar.
                </p>
            )}

            <ul className="divide-y rounded-lg border">
                {items.map((item) => (
                    <li
                        key={item.id}
                        className="flex items-start justify-between gap-3 px-4 py-3 text-sm"
                    >
                        <div>
                            <div className="font-medium">{item.maskedIc}</div>
                            <div className="text-muted-foreground">
                                {counters.find((c) => c.id === item.counterId)
                                    ?.name ?? 'Kaunter'}{' '}
                                · {formatDateTime(item.createdAt)}
                            </div>
                            {item.state === 'needs_review' && item.message && (
                                <div className="mt-1 text-destructive">
                                    {item.message}
                                </div>
                            )}
                        </div>
                        <div className="flex items-center gap-2">
                            <Badge
                                variant={
                                    item.state === 'pending'
                                        ? 'secondary'
                                        : 'destructive'
                                }
                            >
                                {item.state === 'pending'
                                    ? 'Menunggu sambungan'
                                    : 'Perlu semakan'}
                            </Badge>
                            {item.state === 'needs_review' && (
                                <Button
                                    type="button"
                                    size="icon"
                                    variant="ghost"
                                    aria-label="Buang entri"
                                    onClick={() => onDiscard(item.id)}
                                >
                                    <Trash2 />
                                </Button>
                            )}
                        </div>
                    </li>
                ))}
            </ul>
            <p className="text-xs text-muted-foreground">
                Entri &quot;Perlu semakan&quot; tidak diterima oleh pelayan.
                Daftarkan semula peserta itu apabila dalam talian, kemudian
                buang entri ini.
            </p>
        </div>
    );
}
