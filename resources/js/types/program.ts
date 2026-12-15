export type ProgramStatusValue =
    | 'draft'
    | 'registration_open'
    | 'completed'
    | 'cancelled';

export type ProgramStatusOption = {
    value: ProgramStatusValue;
    label: string;
};

export type Program = {
    id: number;
    name: string;
    /** YYYY-MM-DD */
    held_on: string;
    /** HH:MM */
    starts_at: string;
    ends_at: string;
    location: string;
    polling_district: { id: number; code: string; name: string } | null;
    activity_type: { value: string; label: string };
    status: ProgramStatusOption;
    created_by: string;
    can_edit: boolean;
    /** True once registration has opened: the date and activity type can no longer change. */
    fixed_date_and_type: boolean;
    /** The stages this program may move to next. */
    transitions: ProgramStatusOption[];
};

export type ActivityTypeOption = {
    value: string;
    label: string;
};

export type PollingDistrictOption = {
    id: number;
    label: string;
};

export type Paginated<T> = {
    data: T[];
    prev_page_url: string | null;
    next_page_url: string | null;
};
