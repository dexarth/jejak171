/** Dashboard Liputan: counts only. Nothing here identifies a person. */
export type DashboardKpis = {
    voters_reached: number;
    temporary_reached: number;
    attendances: number;
    aid_recipients: number;
    aid_recipients_voters: number;
    aid_recipients_temporary: number;
    aid_deliveries: number;
    aid_quantity: number;
};

export type DashboardDistrict = {
    /** 171/17/03 */
    code: string;
    name: string;
    dun_code: string;
    dun_name: string;
    color: string;
    reached: number;
    aid_recipients: number;
};

export type DashboardDun = {
    /** N.17 */
    code: string;
    name: string;
    color: string;
    reached: number;
    aid_recipients: number;
};

export type DashboardFilters = {
    program_id: number | null;
    from: string | null;
    to: string | null;
};

export type DashboardProgram = {
    id: number;
    name: string;
    held_on: string;
};
