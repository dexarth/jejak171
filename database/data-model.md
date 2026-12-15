# JEJAK171 data model

Approved 2026-12-14 (decisions in section 5). Reference for the migrations. Rules come from `CLAUDE.md` (Non-negotiable rules and Decisions). Diagrams are Mermaid, which GitHub and VS Code (Markdown preview) render.

## Reading guide

- **Shared** tables have no `workspace_id`. Both workspaces read them: geography, the SPR roll, users.
- **Workspace-owned** tables have `workspace_id` on every row. Every query on them must be workspace-scoped (a global scope on the model, plus tests for cross-workspace leakage).
- `voters` is the SPR roll. Nobody edits it. Only the import command writes to it.
- An IC number is never stored in plain text. Each IC has `ic_encrypted` (Laravel encrypted cast) and `ic_hash` (HMAC-SHA256 with a dedicated secret, unique). All lookups go by `ic_hash`.
- Age is never stored. It is computed from the IC's YYMMDD.

## 1. Shared: geography, roll, users, access

```mermaid
erDiagram
    DUNS ||--o{ POLLING_DISTRICTS : "has"
    POLLING_DISTRICTS ||--o{ VOTERS : "registered in"
    ROLL_IMPORTS ||--o{ VOTERS : "last touched by"
    USERS ||--o{ WORKSPACE_USER : "member of"
    WORKSPACES ||--o{ WORKSPACE_USER : "has members"
    WORKSPACES ||--o{ USERS : "active workspace"

    DUNS {
        bigint id PK
        string code UK "N.16, N.17, N.18"
        string name "Karambunai, Darau, Inanam"
        string map_color "colour on the dashboard map"
    }

    POLLING_DISTRICTS {
        bigint id PK
        bigint dun_id FK
        string code UK "171/17/03"
        string name "Kampung Likas"
    }

    ROLL_IMPORTS {
        bigint id PK
        string file_name "name only, never the path or contents"
        string file_sha256
        bigint imported_by FK "users.id"
        string status "running, done, failed"
        int rows_added
        int rows_updated
        timestamp started_at
        timestamp finished_at
    }

    VOTERS {
        bigint id PK
        bigint polling_district_id FK
        text ic_encrypted "encrypted cast"
        char ic_hash UK "HMAC-SHA256, 64 hex"
        string name
        string gender "from the roll"
        string address "as SPR supplied it"
        string spr_race "NULLABLE, only if race is imported (open)"
        bigint last_import_id FK
        timestamp created_at
        timestamp updated_at
    }

    WORKSPACES {
        bigint id PK
        string key UK "pejabat_yb, parti"
        string name "Pejabat YB, Parti"
    }

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        bigint active_workspace_id FK "NULLABLE"
        timestamp deactivated_at "NULLABLE, replaces delete"
        timestamp two_factor_confirmed_at
    }

    WORKSPACE_USER {
        bigint id PK
        bigint workspace_id FK
        bigint user_id FK
        string role "admin, officer, counter_staff, viewer"
        bigint invited_by FK "NULLABLE, users.id"
        timestamp created_at
    }
```

Notes:

- `workspace_user` has a unique key on (`workspace_id`, `user_id`). One user can belong to both workspaces with a different role in each.
- `users.active_workspace_id` is the workspace the user is working in. Changing it is an explicit action and is written to `audit_logs`.
- `users` is never deleted (decision 3). Admins set `deactivated_at`, so audit references stay valid.
- `spr_race` exists only if you decide to import the roll's race field. If not, drop the column. Bangsa for display comes from the workspace overlay (below), never from this column.
- `rows_added` and `rows_updated` are counts only. Import logs never contain voter data.

## 2. Per workspace: operations

Every table below carries `workspace_id`.

```mermaid
erDiagram
    WORKSPACES ||--o{ VOTER_PROFILES : "owns"
    VOTERS ||--o{ VOTER_PROFILES : "one per workspace"
    WORKSPACES ||--o{ PROGRAMS : "owns"
    PROGRAMS ||--o{ COUNTERS : "has"
    PROGRAMS ||--o{ ATTENDANCES : "records"
    COUNTERS ||--o{ ATTENDANCES : "checked in at"
    VOTERS ||--o{ ATTENDANCES : "attends"
    TEMPORARY_PARTICIPANTS ||--o{ ATTENDANCES : "attends"
    VOTERS |o--o{ TEMPORARY_PARTICIPANTS : "linked after roll import"
    ATTENDANCES ||--o{ AID_HANDOFFS : "receives"
    AID_TYPES ||--o{ AID_HANDOFFS : "kind of aid"
    USERS ||--o{ AUDIT_LOGS : "performed"
    POLLING_DISTRICTS |o--o{ PROGRAMS : "held in"

    VOTER_PROFILES {
        bigint id PK
        bigint workspace_id FK
        bigint voter_id FK
        string verified_address "NULLABLE, overrides roll address"
        text remarks "Catatan"
        string bangsa "default tidak_dinyatakan, never inferred"
        bigint verified_by FK "users.id"
        timestamp verified_at
    }

    PROGRAMS {
        bigint id PK
        bigint workspace_id FK
        string name
        date held_on
        time starts_at
        time ends_at
        string location
        bigint polling_district_id FK "NULLABLE, for DUN/PDM filters"
        string activity_type "program_and_aid, program_only, aid_only"
        string status "draft, registration_open, completed, cancelled"
        bigint created_by FK "users.id"
    }

    COUNTERS {
        bigint id PK
        bigint workspace_id FK
        bigint program_id FK
        string name "Kaunter 01"
    }

    TEMPORARY_PARTICIPANTS {
        bigint id PK
        bigint workspace_id FK
        text ic_encrypted
        char ic_hash "unique per workspace"
        string name
        string bangsa "default tidak_dinyatakan"
        string review_status "pending, confirmed_non_voter, linked"
        bigint linked_voter_id FK "NULLABLE, set by roll import or officer"
        bigint reviewed_by FK "NULLABLE"
        timestamp reviewed_at "NULLABLE"
        bigint created_by FK "users.id"
    }

    ATTENDANCES {
        bigint id PK
        bigint workspace_id FK
        bigint program_id FK
        bigint counter_id FK
        bigint voter_id FK "NULLABLE"
        bigint temporary_participant_id FK "NULLABLE"
        timestamp privacy_notice_confirmed_at "NOT NULL, required"
        bigint recorded_by FK "users.id"
        timestamp recorded_at
    }

    AID_TYPES {
        bigint id PK
        bigint workspace_id FK
        string name "Bakul makanan, Kit persekolahan"
        boolean is_active
    }

    AID_HANDOFFS {
        bigint id PK
        bigint workspace_id FK
        bigint attendance_id FK "NULLABLE, a handoff recorded later has none"
        bigint program_id FK "NULLABLE"
        bigint voter_id FK "NULLABLE"
        bigint temporary_participant_id FK "NULLABLE"
        bigint aid_type_id FK
        int quantity
        string status "pending, confirmed"
        bigint recorded_by FK "users.id"
        bigint confirmed_by FK "NULLABLE, admin or officer only"
        timestamp confirmed_at "NULLABLE"
        string notes "NULLABLE"
    }

    AUDIT_LOGS {
        bigint id PK
        bigint workspace_id FK "NULLABLE"
        bigint user_id FK
        string action "profile.viewed, profile.updated, aid.confirmed, workspace.switched"
        string subject_type
        bigint subject_id
        json changes "field names and values, never a plain IC"
        string ip_address
        timestamp created_at "no updated_at, rows are never edited"
    }
```

Rules the database or model must enforce:

- **Overlay:** `voter_profiles` is unique on (`workspace_id`, `voter_id`). Display the overlay value if present, otherwise the roll value. A roll import never touches this table.
- **Attendance subject:** exactly one of `voter_id` or `temporary_participant_id` is set (check constraint plus model validation). A person attends a program once: unique on (`program_id`, `voter_id`) and on (`program_id`, `temporary_participant_id`).
- **Check-in:** allowed only when `programs.status = registration_open`, and only with `privacy_notice_confirmed_at` filled.
- **Aid never depends on voter status:** `aid_handoffs` accepts either subject type.
- **Aid counts only when `status = confirmed`**, which requires `confirmed_by` (admin or officer) and `confirmed_at`. Counter staff can record `pending` only.
- **Temporary participants:** unique on (`workspace_id`, `ic_hash`). When a roll import contains a matching `ic_hash`, the import sets `linked_voter_id` and `review_status = linked`, and moves that person's `attendances` and `aid_handoffs` to the voter (`voter_id` set). The temporary row stays for traceability.
- **`audit_logs` is append-only.** No update or delete in application code.

## 3. Dashboard and history have no tables

Both are queries over `attendances` and `aid_handoffs`:

- Unique voters reached: distinct subject in `attendances`, grouped by `voters.polling_district_id` and its DUN.
- Aid recipients and deliveries: `aid_handoffs` where `status = confirmed`.
- Map: counts joined by PDM code to a static GeoJSON file (decision 5), no spatial columns.

## 4. Indexes for ~130k roll rows

| Table          | Index                                                          | For                                 |
| -------------- | -------------------------------------------------------------- | ----------------------------------- |
| `voters`       | unique `ic_hash`                                               | IC lookup at the counter            |
| `voters`       | `polling_district_id`                                          | dashboard grouping, PDM filters     |
| `voters`       | `name` (prefix or fulltext)                                    | name search in Profil Pengundi      |
| `attendances`  | (`workspace_id`, `program_id`)                                 | attendance per program              |
| `attendances`  | (`workspace_id`, `voter_id`)                                   | Sejarah Individu                    |
| `aid_handoffs` | (`workspace_id`, `status`, `voter_id`)                         | dashboard and history               |
| `programs`     | (`workspace_id`, `status`, `held_on`)                          | program lists and open registration |
| `audit_logs`   | (`workspace_id`, `created_at`), (`subject_type`, `subject_id`) | audit log views                     |

## 5. Decisions (agreed 2026-12-14)

1. **DUN is a filter only.** Users are not limited to one DUN. If that changes later, `workspace_user` gets a nullable `dun_id` (or `polling_district_id`) and every list and report adds a rule.
2. **Own `audit_logs` table**, not `spatie/laravel-activitylog`. It records views as well as edits, and we control the format.
3. **Race:** `voters.spr_race` stays a nullable placeholder until the roll is imported. Drop it if race is not imported. Bangsa shown in the app always comes from the workspace overlay.
4. **No `organiser` column on programs.** A program belongs to one workspace, so the workspace is the Penganjur (Pejabat YB or Parti) and the UI shows its name. A separate column could disagree with it.

Still open:

- **The roll's real columns are unknown.** `voters` lists what the spec implies. The importer design waits for the dump's `CREATE TABLE` statements.
- **Invites** reuse Laravel's password-reset token flow, so there is no invitations table.
- **Aid types** are a per-workspace list, because the client has not given the real list yet.
