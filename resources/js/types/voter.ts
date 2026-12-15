/** A voter on the shared roll as shown to Admin and Officer. The IC is only ever masked. */
export type VoterDetails = {
    id: number;
    name: string;
    masked_ic: string;
    gender: string | null;
    age: number | null;
    parlimen: string;
    dun: { code: string; name: string };
    polling_district: { code: string; name: string };
    roll_address: string | null;
};

/** The active workspace's own notes on the voter. */
export type VoterProfileNotes = {
    verified_address: string | null;
    remarks: string | null;
    bangsa: string;
    verified_by: string | null;
    verified_at: string | null;
};

export type BangsaOption = {
    value: string;
    label: string;
};
