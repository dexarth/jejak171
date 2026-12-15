/** A program that is taking attendance, as the counter sees it. */
export type CheckInProgram = {
    id: number;
    name: string;
    /** YYYY-MM-DD */
    held_on: string;
    /** HH:MM */
    starts_at: string;
    ends_at: string;
    location: string;
};

export type CheckInProgramRow = CheckInProgram & {
    counters: number;
};

export type Counter = {
    id: number;
    name: string;
};

/** A counter on the program page, with how many people it has recorded. */
export type ProgramCounter = Counter & {
    attendances: number;
};

/** One of the last check-ins the signed-in user recorded at this program. */
export type RecentCheckIn = {
    id: number;
    name: string | null;
    masked_ic: string | null;
    kind: 'voter' | 'temporary';
    counter: string;
    recorded_at: string;
};

/** Aid already recorded for a person at this program, as the counter sees it. */
export type AidGiven = {
    aid_type: string;
    quantity: number;
    /** The label: "Menunggu pengesahan", "Disahkan", or "Direkodkan" when aid confirmation is off. */
    status: string;
};

/** The answer to "Semak rekod". The IC itself is never sent back, only its masked form. */
export type LookupResult =
    | {
          status: 'voter';
          name: string;
          masked_ic: string;
          dun: string;
          polling_district: string;
          already_attended: boolean;
          aid_given: AidGiven[];
      }
    | {
          status: 'temporary';
          name: string;
          masked_ic: string;
          already_attended: boolean;
          aid_given: AidGiven[];
      }
    | { status: 'not_found' };

export type AidRecordedResult = {
    status: 'aid_recorded';
    aid_type: string;
    quantity: number;
    handoff_status: string;
    aid_given: AidGiven[];
};

/** The aid settings of a check-in program. Off when the program hands out no aid or the user may not record it. */
export type CheckInAid = {
    enabled: boolean;
    types: { id: number; name: string }[];
};

export type RecordedResult = {
    status: 'recorded';
    kind: 'voter' | 'temporary';
    name: string;
    masked_ic: string;
    counter: string;
    recorded_at: string;
    attendance_count: number;
};
