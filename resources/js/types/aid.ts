export type AidStatusValue = 'pending' | 'confirmed';

export type AidStatusOption = {
    value: AidStatusValue;
    label: string;
};

export type AidTypeOption = {
    id: number;
    name: string;
};

/** A row on the Pentadbir's aid types page. */
export type AidTypeRow = AidTypeOption & {
    is_active: boolean;
    /** How many handoffs of this type have been recorded. */
    handoffs: number;
};

/** A row on the aid list where handoffs are confirmed. */
export type AidHandoffRow = {
    id: number;
    person: {
        name: string | null;
        masked_ic: string | null;
        kind: 'voter' | 'temporary';
        history_url: string;
    };
    program: string | null;
    aid_type: string;
    quantity: number;
    status: AidStatusOption;
    recorded_by: string;
    recorded_at: string | null;
    confirmed_by: string | null;
    confirmed_at: string | null;
    notes: string | null;
};

/** One handoff inside a person's history. */
export type HistoryAid = {
    id: number;
    aid_type: string;
    quantity: number;
    status: AidStatusOption;
    recorded_by: string;
    confirmed_by: string | null;
    confirmed_at: string | null;
};

/** One line of a person's history: a program attended, aid recorded later, or both. */
export type HistoryRow = {
    key: string;
    /** YYYY-MM-DD */
    date: string;
    program: { id: number; name: string } | null;
    attendance: { counter: string; recorded_at: string } | null;
    aid: HistoryAid[];
};

export type HistoryKpis = {
    programs_attended: number;
    aid_received: number;
    aid_pending: number;
    latest_attendance: string | null;
};

export type HistoryPerson = {
    kind: 'voter' | 'temporary';
    name: string;
    masked_ic: string;
    detail: string;
    back_url: string;
    back_label: string;
    aid_url: string;
};

/** The after-event review, for temporary participants only. */
export type HistoryReview = {
    status: { value: string; label: string };
    reviewed_by: string | null;
    reviewed_at: string | null;
    can_review: boolean;
    url: string;
};

export type AidProgramOption = {
    id: number;
    name: string;
    held_on: string;
};

/** A temporary participant on the review list. */
export type ParticipantRow = {
    id: number;
    name: string;
    masked_ic: string;
    bangsa: string;
    status: { value: string; label: string };
    attendances: number;
    registered_at: string | null;
    history_url: string;
    review_url: string;
    can_review: boolean;
};
