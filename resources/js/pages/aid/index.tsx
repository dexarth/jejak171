import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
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
import { Spinner } from '@/components/ui/spinner';
import { confirm, destroy, index } from '@/routes/aid';
import type { AidHandoffRow, AidStatusOption, Paginated } from '@/types';

type Props = {
    handoffs: Paginated<AidHandoffRow>;
    filter: string | null;
    statuses: AidStatusOption[];
};

type Action = { kind: 'confirm' | 'remove'; handoff: AidHandoffRow };

const formatDateTime = (iso: string) =>
    new Date(iso).toLocaleString('ms-MY', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });

export default function AidIndex({ handoffs, filter, statuses }: Props) {
    const [action, setAction] = useState<Action | null>(null);
    const [working, setWorking] = useState(false);
    // Off by default: aid then counts when recorded, and this page only lists handoffs and removes mistakes.
    const { aid_requires_confirmation: needsConfirmation } = usePage().props;

    const run = () => {
        if (!action) {
            return;
        }

        const options = {
            preserveScroll: true,
            onStart: () => setWorking(true),
            onFinish: () => {
                setWorking(false);
                setAction(null);
            },
        };

        if (action.kind === 'confirm') {
            router.post(confirm.url(action.handoff.id), {}, options);
        } else {
            router.delete(destroy.url(action.handoff.id), options);
        }
    };

    return (
        <>
            <Head title="Serahan Bantuan" />

            <div className="space-y-6 px-4 py-6">
                <Heading
                    title="Serahan Bantuan"
                    description={
                        needsConfirmation
                            ? 'Bantuan hanya dikira diterima selepas Pegawai atau Pentadbir mengesahkan bahawa ia telah diserahkan secara fizikal.'
                            : 'Semua serahan bantuan yang direkodkan. Bantuan dikira sebaik sahaja ia direkodkan. Buang rekod yang tersilap.'
                    }
                />

                {needsConfirmation && (
                    <nav
                        className="flex flex-wrap gap-2"
                        aria-label="Tapis mengikut status"
                    >
                        {statuses.map((status) => (
                            <Button
                                key={status.value}
                                asChild
                                size="sm"
                                variant={
                                    filter === status.value
                                        ? 'default'
                                        : 'outline'
                                }
                            >
                                <Link
                                    href={index({
                                        query: { status: status.value },
                                    })}
                                >
                                    {status.label}
                                </Link>
                            </Button>
                        ))}
                        <Button
                            asChild
                            size="sm"
                            variant={filter === null ? 'default' : 'outline'}
                        >
                            <Link href={index({ query: { status: 'all' } })}>
                                Semua
                            </Link>
                        </Button>
                    </nav>
                )}

                {handoffs.data.length === 0 ? (
                    <p className="rounded-lg border p-6 text-sm text-muted-foreground">
                        Tiada serahan bantuan{' '}
                        {filter === 'pending'
                            ? 'yang menunggu pengesahan'
                            : 'dalam paparan ini'}
                        .
                    </p>
                ) : (
                    <div className="overflow-x-auto rounded-lg border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-2 font-medium">
                                        Penerima
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Bantuan
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Program
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Direkod oleh
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Status
                                    </th>
                                    <th className="px-4 py-2 text-right font-medium">
                                        Tindakan
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {handoffs.data.map((handoff) => (
                                    <tr
                                        key={handoff.id}
                                        data-test={`handoff-${handoff.id}`}
                                    >
                                        <td className="px-4 py-3">
                                            <Link
                                                href={
                                                    handoff.person.history_url
                                                }
                                                className="font-medium hover:underline"
                                            >
                                                {handoff.person.name}
                                            </Link>
                                            <div className="text-muted-foreground">
                                                {handoff.person.masked_ic}
                                                {handoff.person.kind ===
                                                    'temporary' && (
                                                    <Badge
                                                        variant="secondary"
                                                        className="ml-2"
                                                    >
                                                        Sementara
                                                    </Badge>
                                                )}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3">
                                            {handoff.aid_type} ×{' '}
                                            {handoff.quantity}
                                            {handoff.notes && (
                                                <div className="text-muted-foreground">
                                                    {handoff.notes}
                                                </div>
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            {handoff.program ?? '-'}
                                        </td>
                                        <td className="px-4 py-3">
                                            <div>{handoff.recorded_by}</div>
                                            {handoff.recorded_at && (
                                                <div className="text-muted-foreground">
                                                    {formatDateTime(
                                                        handoff.recorded_at,
                                                    )}
                                                </div>
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            <Badge
                                                variant={
                                                    handoff.status.value ===
                                                    'confirmed'
                                                        ? 'outline'
                                                        : 'secondary'
                                                }
                                            >
                                                {handoff.status.label}
                                            </Badge>
                                            {needsConfirmation &&
                                                handoff.confirmed_by &&
                                                handoff.confirmed_at && (
                                                    <div className="mt-1 text-muted-foreground">
                                                        {handoff.confirmed_by},{' '}
                                                        {formatDateTime(
                                                            handoff.confirmed_at,
                                                        )}
                                                    </div>
                                                )}
                                        </td>
                                        <td className="px-4 py-3">
                                            {(handoff.status.value ===
                                                'pending' ||
                                                !needsConfirmation) && (
                                                <div className="flex justify-end gap-2">
                                                    {handoff.status.value ===
                                                        'pending' && (
                                                        <Button
                                                            size="sm"
                                                            onClick={() =>
                                                                setAction({
                                                                    kind: 'confirm',
                                                                    handoff,
                                                                })
                                                            }
                                                            data-test="confirm-button"
                                                        >
                                                            Sahkan serahan
                                                        </Button>
                                                    )}
                                                    <Button
                                                        size="sm"
                                                        variant="ghost"
                                                        onClick={() =>
                                                            setAction({
                                                                kind: 'remove',
                                                                handoff,
                                                            })
                                                        }
                                                    >
                                                        Buang
                                                    </Button>
                                                </div>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {(handoffs.prev_page_url || handoffs.next_page_url) && (
                    <div className="flex justify-between">
                        {handoffs.prev_page_url ? (
                            <Button asChild variant="outline" size="sm">
                                <Link href={handoffs.prev_page_url}>
                                    Sebelumnya
                                </Link>
                            </Button>
                        ) : (
                            <span />
                        )}
                        {handoffs.next_page_url && (
                            <Button asChild variant="outline" size="sm">
                                <Link href={handoffs.next_page_url}>
                                    Seterusnya
                                </Link>
                            </Button>
                        )}
                    </div>
                )}
            </div>

            <Dialog
                open={action !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setAction(null);
                    }
                }}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {action?.kind === 'confirm'
                                ? 'Sahkan serahan bantuan?'
                                : 'Buang serahan ini?'}
                        </DialogTitle>
                        <DialogDescription>
                            {action?.kind === 'confirm'
                                ? `Sahkan bahawa ${action.handoff.aid_type} × ${action.handoff.quantity} telah diserahkan secara fizikal kepada ${action.handoff.person.name}. Selepas disahkan, ia dikira sebagai bantuan diterima dan tidak boleh diubah atau dibuang.`
                                : action
                                  ? `Serahan ${action.handoff.aid_type} × ${action.handoff.quantity} kepada ${action.handoff.person.name} akan dibuang. Gunakan ini hanya untuk rekod yang tersilap.`
                                  : ''}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button variant="secondary">Kembali</Button>
                        </DialogClose>
                        <Button
                            variant={
                                action?.kind === 'remove'
                                    ? 'destructive'
                                    : 'default'
                            }
                            disabled={working}
                            onClick={run}
                            data-test="confirm-action-button"
                        >
                            {working && <Spinner />}
                            {action?.kind === 'confirm'
                                ? 'Sahkan serahan'
                                : 'Buang'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

AidIndex.layout = {
    breadcrumbs: [{ title: 'Serahan Bantuan', href: index() }],
};
