import { Form, Head, router, usePage } from '@inertiajs/react';
import { Mail, ShieldAlert, Trash2 } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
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
import { destroy, resend, store, update } from '@/routes/workspace/users';
import { index } from '@/routes/workspace/users';
import type { WorkspaceMember, WorkspaceRole } from '@/types';

type Props = {
    members: WorkspaceMember[];
    roles: WorkspaceRole[];
};

// Admin and Officer must turn on two-factor authentication before they can use the system.
const requiresTwoFactor = (role: WorkspaceRole['value']) =>
    role === 'admin' || role === 'officer';

export default function WorkspaceUsers({ members, roles }: Props) {
    const {
        workspace,
        errors,
        two_factor_required: twoFactorRequired,
    } = usePage().props;
    const [inviteRole, setInviteRole] =
        useState<WorkspaceRole['value']>('viewer');
    const [memberToRemove, setMemberToRemove] =
        useState<WorkspaceMember | null>(null);
    const [removing, setRemoving] = useState(false);

    const changeRole = (member: WorkspaceMember, role: string) => {
        router.patch(update.url(member.id), { role }, { preserveScroll: true });
    };

    const removeMember = () => {
        if (!memberToRemove) {
            return;
        }

        router.delete(destroy.url(memberToRemove.id), {
            preserveScroll: true,
            onStart: () => setRemoving(true),
            onFinish: () => {
                setRemoving(false);
                setMemberToRemove(null);
            },
        });
    };

    return (
        <>
            <Head title="Pengguna" />

            <div className="space-y-10 px-4 py-6">
                <Heading
                    title="Pengguna"
                    description={`Urus akses dengan menjemput pengguna baharu, menukar peranan, atau mengeluarkan pengguna daripada ruang kerja ${workspace?.name ?? ''}.`}
                />

                <section className="max-w-3xl space-y-4">
                    <Heading
                        variant="small"
                        title="Jemput pengguna baharu"
                        description="Pengguna menerima emel dengan pautan untuk menetapkan kata laluan sendiri. Pautan sah selama 24 jam."
                    />

                    <Form
                        {...store.form()}
                        options={{ preserveScroll: true }}
                        resetOnSuccess={['name', 'email']}
                        className="grid gap-4 md:grid-cols-[1fr_1fr_12rem_auto] md:items-start"
                    >
                        {({ processing, errors: formErrors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="invite-name">Nama</Label>
                                    <Input
                                        id="invite-name"
                                        name="name"
                                        required
                                        autoComplete="off"
                                        placeholder="Nama penuh"
                                    />
                                    <InputError message={formErrors.name} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="invite-email">
                                        Alamat emel
                                    </Label>
                                    <Input
                                        id="invite-email"
                                        type="email"
                                        name="email"
                                        required
                                        autoComplete="off"
                                        placeholder="emel@contoh.my"
                                    />
                                    <InputError message={formErrors.email} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="invite-role">Peranan</Label>
                                    <input
                                        type="hidden"
                                        name="role"
                                        value={inviteRole}
                                    />
                                    <Select
                                        value={inviteRole}
                                        onValueChange={(value) =>
                                            setInviteRole(
                                                value as WorkspaceRole['value'],
                                            )
                                        }
                                    >
                                        <SelectTrigger id="invite-role">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {roles.map((role) => (
                                                <SelectItem
                                                    key={role.value}
                                                    value={role.value}
                                                >
                                                    {role.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={formErrors.role} />
                                </div>

                                <Button
                                    type="submit"
                                    disabled={processing}
                                    className="md:mt-[1.625rem]"
                                    data-test="invite-button"
                                >
                                    {processing ? <Spinner /> : <Mail />}
                                    Hantar jemputan
                                </Button>
                            </>
                        )}
                    </Form>

                    {twoFactorRequired &&
                        inviteRole &&
                        requiresTwoFactor(inviteRole) && (
                            <p className="flex items-center gap-2 text-sm text-muted-foreground">
                                <ShieldAlert className="size-4 shrink-0" />
                                Pentadbir dan Pegawai mesti mengaktifkan
                                pengesahan dua faktor sebelum boleh menggunakan
                                sistem.
                            </p>
                        )}
                </section>

                <section className="space-y-3">
                    <Heading
                        variant="small"
                        title={`Ahli ruang kerja (${members.length})`}
                    />

                    <InputError message={errors?.member} />

                    <div className="overflow-x-auto rounded-lg border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-2 font-medium">
                                        Pengguna
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Peranan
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
                                {members.map((member) => (
                                    <tr
                                        key={member.id}
                                        data-test={`member-${member.id}`}
                                    >
                                        <td className="px-4 py-3">
                                            <div className="font-medium">
                                                {member.name}
                                                {member.is_self && (
                                                    <span className="ml-2 text-xs font-normal text-muted-foreground">
                                                        (anda)
                                                    </span>
                                                )}
                                            </div>
                                            <div className="text-muted-foreground">
                                                {member.email}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3">
                                            {member.is_self ? (
                                                <span>{member.role.label}</span>
                                            ) : (
                                                <Select
                                                    value={member.role.value}
                                                    onValueChange={(value) =>
                                                        changeRole(
                                                            member,
                                                            value,
                                                        )
                                                    }
                                                >
                                                    <SelectTrigger
                                                        className="w-44"
                                                        aria-label={`Peranan ${member.name}`}
                                                    >
                                                        <SelectValue />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        {roles.map((role) => (
                                                            <SelectItem
                                                                key={role.value}
                                                                value={
                                                                    role.value
                                                                }
                                                            >
                                                                {role.label}
                                                            </SelectItem>
                                                        ))}
                                                    </SelectContent>
                                                </Select>
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex flex-wrap gap-1.5">
                                                {member.pending ? (
                                                    <Badge variant="secondary">
                                                        Menunggu jemputan
                                                    </Badge>
                                                ) : (
                                                    <Badge variant="outline">
                                                        Aktif
                                                    </Badge>
                                                )}
                                                {twoFactorRequired &&
                                                    requiresTwoFactor(
                                                        member.role.value,
                                                    ) &&
                                                    !member.pending &&
                                                    (member.two_factor ? (
                                                        <Badge variant="outline">
                                                            Dua faktor aktif
                                                        </Badge>
                                                    ) : (
                                                        <Badge variant="destructive">
                                                            Belum aktifkan dua
                                                            faktor
                                                        </Badge>
                                                    ))}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex justify-end gap-2">
                                                {member.pending && (
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() =>
                                                            router.post(
                                                                resend.url(
                                                                    member.id,
                                                                ),
                                                                {},
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                    >
                                                        Hantar semula
                                                    </Button>
                                                )}
                                                {!member.is_self && (
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        aria-label={`Keluarkan ${member.name}`}
                                                        onClick={() =>
                                                            setMemberToRemove(
                                                                member,
                                                            )
                                                        }
                                                    >
                                                        <Trash2 />
                                                    </Button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <Dialog
                open={memberToRemove !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setMemberToRemove(null);
                    }
                }}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Keluarkan pengguna?</DialogTitle>
                        <DialogDescription>
                            {memberToRemove?.name} tidak lagi boleh mengakses
                            ruang kerja {workspace?.name}. Jika ini satu-satunya
                            ruang kerja mereka, akaun dinyahaktifkan. Akaun
                            tidak dipadam supaya jejak audit kekal.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button variant="secondary">Batal</Button>
                        </DialogClose>
                        <Button
                            variant="destructive"
                            disabled={removing}
                            onClick={removeMember}
                            data-test="confirm-remove-button"
                        >
                            {removing && <Spinner />}
                            Keluarkan
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

WorkspaceUsers.layout = {
    breadcrumbs: [
        {
            title: 'Pengguna',
            href: index(),
        },
    ],
};
