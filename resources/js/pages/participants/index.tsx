import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/participants';
import type { Paginated, ParticipantRow } from '@/types';

type Props = {
    participants: Paginated<ParticipantRow>;
    filter: string | null;
    statuses: { value: string; label: string }[];
};

const formatDate = (iso: string) =>
    new Date(iso).toLocaleDateString('ms-MY', { dateStyle: 'medium' });

export default function ParticipantsIndex({
    participants,
    filter,
    statuses,
}: Props) {
    const [reviewingId, setReviewingId] = useState<number | null>(null);

    return (
        <>
            <Head title="Peserta Sementara" />

            <div className="space-y-6 px-4 py-6">
                <Heading
                    title="Peserta Sementara"
                    description="Orang yang hadir tetapi tiada dalam daftar pemilih P.171. Mereka masih menerima bantuan. Semak mereka selepas program."
                />

                <nav
                    className="flex flex-wrap gap-2"
                    aria-label="Tapis mengikut status semakan"
                >
                    {statuses.map((status) => (
                        <Button
                            key={status.value}
                            asChild
                            size="sm"
                            variant={
                                filter === status.value ? 'default' : 'outline'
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

                {participants.data.length === 0 ? (
                    <p className="rounded-lg border p-6 text-sm text-muted-foreground">
                        Tiada peserta sementara dalam paparan ini.
                    </p>
                ) : (
                    <div className="overflow-x-auto rounded-lg border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-2 font-medium">
                                        Peserta
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Bangsa
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Kehadiran
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Didaftarkan
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Semakan
                                    </th>
                                    <th className="px-4 py-2 text-right font-medium">
                                        Tindakan
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {participants.data.map((participant) => (
                                    <tr
                                        key={participant.id}
                                        data-test={`participant-${participant.id}`}
                                    >
                                        <td className="px-4 py-3">
                                            <Link
                                                href={participant.history_url}
                                                className="font-medium hover:underline"
                                            >
                                                {participant.name}
                                            </Link>
                                            <div className="text-muted-foreground">
                                                {participant.masked_ic}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3">
                                            {participant.bangsa}
                                        </td>
                                        <td className="px-4 py-3">
                                            {participant.attendances}
                                        </td>
                                        <td className="px-4 py-3">
                                            {participant.registered_at
                                                ? formatDate(
                                                      participant.registered_at,
                                                  )
                                                : '-'}
                                        </td>
                                        <td className="px-4 py-3">
                                            <Badge
                                                variant={
                                                    participant.status.value ===
                                                    'pending'
                                                        ? 'secondary'
                                                        : 'outline'
                                                }
                                            >
                                                {participant.status.label}
                                            </Badge>
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex justify-end gap-2">
                                                <Button
                                                    asChild
                                                    size="sm"
                                                    variant="outline"
                                                >
                                                    <Link
                                                        href={
                                                            participant.history_url
                                                        }
                                                    >
                                                        Sejarah
                                                    </Link>
                                                </Button>
                                                {participant.can_review && (
                                                    <Button
                                                        size="sm"
                                                        disabled={
                                                            reviewingId ===
                                                            participant.id
                                                        }
                                                        onClick={() =>
                                                            router.post(
                                                                participant.review_url,
                                                                {},
                                                                {
                                                                    preserveScroll: true,
                                                                    onStart:
                                                                        () =>
                                                                            setReviewingId(
                                                                                participant.id,
                                                                            ),
                                                                    onFinish:
                                                                        () =>
                                                                            setReviewingId(
                                                                                null,
                                                                            ),
                                                                },
                                                            )
                                                        }
                                                    >
                                                        Sahkan bukan pengundi
                                                    </Button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {(participants.prev_page_url || participants.next_page_url) && (
                    <div className="flex justify-between">
                        {participants.prev_page_url ? (
                            <Button asChild variant="outline" size="sm">
                                <Link href={participants.prev_page_url}>
                                    Sebelumnya
                                </Link>
                            </Button>
                        ) : (
                            <span />
                        )}
                        {participants.next_page_url && (
                            <Button asChild variant="outline" size="sm">
                                <Link href={participants.next_page_url}>
                                    Seterusnya
                                </Link>
                            </Button>
                        )}
                    </div>
                )}
            </div>
        </>
    );
}

ParticipantsIndex.layout = {
    breadcrumbs: [{ title: 'Peserta Sementara', href: index() }],
};
