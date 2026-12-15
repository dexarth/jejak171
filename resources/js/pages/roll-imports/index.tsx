import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/roll-imports';
import type { Paginated, RollImportRow } from '@/types';

type Props = {
    voters_on_roll: number;
    imports: Paginated<RollImportRow>;
};

const formatDateTime = (iso: string) =>
    new Date(iso).toLocaleString('ms-MY', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });

export default function RollImports({ voters_on_roll, imports }: Props) {
    return (
        <>
            <Head title="Import Daftar Pemilih" />

            <div className="space-y-6 px-4 py-6">
                <Heading
                    title="Import Daftar Pemilih"
                    description="Daftar pemilih SPR dikongsi oleh semua ruang kerja dan tidak boleh diubah oleh sesiapa kecuali melalui import. Hanya super admin melihat halaman ini. Hanya nama fail dan bilangan rekod disimpan di sini."
                />

                <div className="rounded-lg border p-4">
                    <div className="text-sm text-muted-foreground">
                        Pemilih dalam daftar sekarang
                    </div>
                    <div
                        className="mt-1 text-3xl font-semibold tabular-nums"
                        data-test="voters-on-roll"
                    >
                        {voters_on_roll.toLocaleString('ms-MY')}
                    </div>
                </div>

                {imports.data.length === 0 ? (
                    <p className="rounded-lg border p-6 text-sm text-muted-foreground">
                        Belum ada import direkodkan.
                    </p>
                ) : (
                    <div className="overflow-x-auto rounded-lg border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-2 font-medium">
                                        Fail
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Status
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Ditambah
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Dikemas kini
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Dijalankan oleh
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Mula
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Tamat
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {imports.data.map((item) => (
                                    <tr key={item.id}>
                                        <td className="px-4 py-3 font-medium">
                                            {item.file_name}
                                        </td>
                                        <td className="px-4 py-3">
                                            <Badge
                                                variant={
                                                    item.status.value === 'done'
                                                        ? 'outline'
                                                        : 'secondary'
                                                }
                                            >
                                                {item.status.label}
                                            </Badge>
                                        </td>
                                        <td className="px-4 py-3 tabular-nums">
                                            {item.rows_added.toLocaleString(
                                                'ms-MY',
                                            )}
                                        </td>
                                        <td className="px-4 py-3 tabular-nums">
                                            {item.rows_updated.toLocaleString(
                                                'ms-MY',
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            {item.imported_by ?? 'Konsol'}
                                        </td>
                                        <td className="px-4 py-3">
                                            {item.started_at
                                                ? formatDateTime(
                                                      item.started_at,
                                                  )
                                                : '-'}
                                        </td>
                                        <td className="px-4 py-3">
                                            {item.finished_at
                                                ? formatDateTime(
                                                      item.finished_at,
                                                  )
                                                : '-'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {(imports.prev_page_url || imports.next_page_url) && (
                    <div className="flex justify-between">
                        {imports.prev_page_url ? (
                            <Button asChild variant="outline" size="sm">
                                <Link href={imports.prev_page_url}>
                                    Sebelumnya
                                </Link>
                            </Button>
                        ) : (
                            <span />
                        )}
                        {imports.next_page_url && (
                            <Button asChild variant="outline" size="sm">
                                <Link href={imports.next_page_url}>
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

RollImports.layout = {
    breadcrumbs: [{ title: 'Import Daftar Pemilih', href: index() }],
};
