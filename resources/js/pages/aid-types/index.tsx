import { Form, Head, router } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { index, store, update } from '@/routes/aid-types';
import type { AidTypeRow } from '@/types';

type Props = {
    aid_types: AidTypeRow[];
};

export default function AidTypes({ aid_types }: Props) {
    return (
        <>
            <Head title="Jenis Bantuan" />

            <div className="space-y-6 px-4 py-6">
                <Heading
                    title="Jenis Bantuan"
                    description="Senarai jenis bantuan yang diagihkan oleh ruang kerja ini. Jenis bantuan dinyahaktifkan, tidak dipadam, supaya rekod lama kekal."
                />

                <div className="grid items-start gap-8 lg:grid-cols-2">
                    <section className="space-y-4">
                        <Heading variant="small" title="Jenis bantuan" />

                        {aid_types.length === 0 ? (
                            <p className="rounded-lg border p-4 text-sm text-muted-foreground">
                                Belum ada jenis bantuan. Tambah yang pertama di
                                sebelah.
                            </p>
                        ) : (
                            <ul className="divide-y rounded-lg border">
                                {aid_types.map((type) => (
                                    <li
                                        key={type.id}
                                        className="flex flex-wrap items-start justify-between gap-3 px-4 py-3"
                                        data-test={`aid-type-${type.id}`}
                                    >
                                        <Form
                                            {...update.form(type.id)}
                                            options={{ preserveScroll: true }}
                                            className="flex flex-1 flex-wrap items-start gap-2"
                                        >
                                            {({ processing, errors }) => (
                                                <>
                                                    <div className="grid min-w-48 flex-1 gap-1">
                                                        <Label
                                                            htmlFor={`name-${type.id}`}
                                                            className="sr-only"
                                                        >
                                                            Nama jenis bantuan
                                                        </Label>
                                                        <Input
                                                            id={`name-${type.id}`}
                                                            name="name"
                                                            defaultValue={
                                                                type.name
                                                            }
                                                            required
                                                            maxLength={100}
                                                            autoComplete="off"
                                                        />
                                                        <InputError
                                                            message={
                                                                errors.name
                                                            }
                                                        />
                                                    </div>
                                                    <Button
                                                        type="submit"
                                                        variant="outline"
                                                        size="sm"
                                                        disabled={processing}
                                                    >
                                                        {processing && (
                                                            <Spinner />
                                                        )}
                                                        Simpan nama
                                                    </Button>
                                                </>
                                            )}
                                        </Form>

                                        <div className="flex items-center gap-3">
                                            <span className="text-xs text-muted-foreground">
                                                {type.handoffs} serahan
                                            </span>
                                            {type.is_active ? (
                                                <Badge variant="outline">
                                                    Aktif
                                                </Badge>
                                            ) : (
                                                <Badge variant="secondary">
                                                    Tidak aktif
                                                </Badge>
                                            )}
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                onClick={() =>
                                                    router.patch(
                                                        update.url(type.id),
                                                        {
                                                            is_active:
                                                                !type.is_active,
                                                        },
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                {type.is_active
                                                    ? 'Nyahaktifkan'
                                                    : 'Aktifkan'}
                                            </Button>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>

                    <section className="space-y-4">
                        <Heading variant="small" title="Tambah jenis bantuan" />

                        <Form
                            {...store.form()}
                            options={{ preserveScroll: true }}
                            resetOnSuccess={['name']}
                            className="space-y-4 rounded-lg border p-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="new-name">Nama</Label>
                                        <Input
                                            id="new-name"
                                            name="name"
                                            required
                                            maxLength={100}
                                            autoComplete="off"
                                            placeholder="Contoh: Bakul makanan"
                                        />
                                        <InputError message={errors.name} />
                                    </div>
                                    <Button type="submit" disabled={processing}>
                                        {processing ? <Spinner /> : <Plus />}
                                        Tambah
                                    </Button>
                                </>
                            )}
                        </Form>
                    </section>
                </div>
            </div>
        </>
    );
}

AidTypes.layout = {
    breadcrumbs: [{ title: 'Jenis Bantuan', href: index() }],
};
