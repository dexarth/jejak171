import { Form, Head } from '@inertiajs/react';
import { Search } from 'lucide-react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { index, search } from '@/routes/voters';

export default function VoterSearch() {
    return (
        <>
            <Head title="Profil Pengundi" />

            <div className="space-y-6 px-4 py-6">
                <Heading
                    title="Profil Pengundi"
                    description="Cari pengundi dalam daftar pemilih P.171 Sepanggar dengan nombor IC."
                />

                <Form
                    {...search.form()}
                    className="max-w-md space-y-4"
                    data-test="voter-search-form"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="ic">No. IC</Label>
                                <Input
                                    id="ic"
                                    name="ic"
                                    inputMode="numeric"
                                    autoComplete="off"
                                    autoFocus
                                    required
                                    maxLength={20}
                                    placeholder="000000-00-0000"
                                />
                                <InputError message={errors.ic} />
                            </div>

                            <Button type="submit" disabled={processing}>
                                {processing ? <Spinner /> : <Search />}
                                Semak rekod
                            </Button>
                        </>
                    )}
                </Form>

                <p className="max-w-md text-sm text-muted-foreground">
                    Setiap paparan dan perubahan profil direkodkan dalam jejak
                    audit. Nombor IC tidak disimpan dalam sejarah carian dan
                    hanya dipaparkan dalam bentuk bertopeng.
                </p>
            </div>
        </>
    );
}

VoterSearch.layout = {
    breadcrumbs: [
        {
            title: 'Profil Pengundi',
            href: index(),
        },
    ],
};
