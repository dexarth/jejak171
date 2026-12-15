/** One run of the SPR roll import. Counts and a file name only: never roll data. */
export type RollImportRow = {
    id: number;
    file_name: string;
    status: { value: string; label: string };
    rows_added: number;
    rows_updated: number;
    imported_by: string | null;
    started_at: string | null;
    finished_at: string | null;
};
