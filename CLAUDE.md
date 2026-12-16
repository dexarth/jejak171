# JEJAK171 — Sistem Pengurusan Data Pengundi Sepanggar (P.171)

Voter data management system for Parlimen P.171 Sepanggar, Sabah. It covers voter profiling, community programs, counter check-in, aid distribution tracking and coverage analytics, used by two isolated workspaces: **Pejabat YB** (MP service centre) and **Parti** (party machinery).

Framework rules (Laravel, Inertia, Pest, Pint, Wayfinder, Boost tools) live in `AGENTS.md`, which Laravel Boost generates. This file holds the project-specific context. Note: now that `CLAUDE.md` exists, `php artisan boost:update` (run on every `composer update`) appends its `<laravel-boost-guidelines>` block to the end of this file. After that happens, `AGENTS.md` is a stale copy and can be deleted. Do not hand-edit inside that block.

**Status (2026-12-15):** Phase 1 parts 1 and 2 are built. Part 1 (committed): DUNs, polling districts, workspaces, memberships with roles, audited workspace switch, `audit_logs`, workspace scoping. Part 2: locked-down login (no registration or self-delete, admin invites, mandatory 2FA for Admin and Officer (switchable, off by default for now), deactivated accounts signed out), the Pengguna page for Pentadbir, the sidebar workspace switcher, and the auth and settings screens in Bahasa Melayu. The table design is in `database/data-model.md`. Part 3: the `voters` table (the shared roll, read-only), IC handling and 100 fake voters. Part 4 (module 1, Profil Pengundi): IC search, masked profile page and the per-workspace `voter_profiles` overlay (Admin and Officer only). Part 5 (module 2, Pengurusan Program): programs list, create and edit form, and the Draf → Pendaftaran dibuka → Selesai lifecycle (Admin and Officer only). Part 6 (module 3, Pendaftaran Peserta): counters, IC check-in, temporary participants and attendance (Admin, Officer and Petugas Kaunter). Part 7 (module 4, Bantuan and Sejarah Individu): aid types, aid handoffs with Pegawai/Pentadbir confirmation, per-person history, and the Officer's review of temporary participants. Part 8 (module 5, Dashboard Liputan): coverage KPIs, the PDM ranking and the Leaflet map of P.171. Super admin role and the Import Daftar Pemilih history page are built. Part 10 (offline counter): attendance can be saved on the device with no connection and is sent when it comes back, with a service worker so the counter page reloads offline. Still to build: the roll importer itself (parked until the dump exists and its `CREATE TABLE` output is available). A user who needs a second workspace cannot be added from the UI yet, because inviting refuses an email that already has an account.

## Stack: the installed project replaces spec §3 (confirmed 2026-12-14)

The original spec describes a different architecture. The user confirmed that the installed stack is the one to build on. Do not reintroduce Sanctum, a separate SPA or the monorepo layout:

| Spec said | Actually installed / use this |
|---|---|
| Laravel 11, PHP 8.3 | Laravel 13, PHP 8.5 (CI runs 8.5) |
| Sanctum API + separate React 18 SPA | Inertia v3 + React 19 monolith, pages in `resources/js/pages` |
| Monorepo `backend/` `frontend/` `data-geospatial/` | Single standard Laravel app, no new base folders without approval |
| Auth via Sanctum tokens | Fortify session auth with 2FA and passkeys |
| MySQL 8 + Redis | MySQL 8.0 in Docker locally (`docker-compose.yml`, database only, PHP runs on the host via Herd Lite), in-memory SQLite in tests, MySQL 8 + Redis in production. CI runs on SQLite, so `.env.example` keeps SQLite as its default |
| Tailwind + shadcn/ui | Tailwind 4 + shadcn (`new-york`, `resources/js/components/ui`), lucide icons |

Not installed yet:
- Leaflet (with react-leaflet) is installed for the dashboard map.
- Dexie is installed for the offline counter queue. No PWA plugin is used: `public/sw.js` is hand-written, because a plugin may not work with this project's rolldown build.
- Still needs approval before adding: `spatie/laravel-activitylog` (audit trail).
- No roles/permissions package. Use Laravel policies and gates.

## Electoral geography

P.171 Sepanggar → 3 DUN → 26 Daerah Mengundi (PDM). PDM codes follow `171/<DUN>/<seq>`, e.g. `171/17/03 Kampung Likas`. `GeographySeeder` holds all 26 codes and names, from the list the project owner supplied on 2026-12-15. It is not yet checked against the official SPR gazette, so confirm it with the client before go-live. Polling centres (pusat mengundi) are not stored.

| DUN | PDMs |
|---|---|
| N.16 Karambunai | 7 |
| N.17 Darau | 8 |
| N.18 Inanam | 11 |

Reference figures: 119,503 SPR-registered voters (official) and ~130,000 (MP office estimate). Size tables, indexes and imports for ~130k roll rows. Boundary source: ElectionData.MY / SPR Sabah GeoJSON.

## Workspaces

- Both workspaces read the same **master SPR electoral roll**, which is shared and read-only. Nobody edits roll rows. They only change when a new SPR roll is imported.
- Everything operational is isolated by `workspace_id`: programs, attendance, aid handoffs, internal notes, temporary registrations, and **profile edits** (see Decisions §1).
- Every operational query must be workspace-scoped. Cover cross-workspace leakage with tests.
  - Put the `BelongsToWorkspace` trait (`app/Models/Concerns`) on every model with a `workspace_id`. It adds `WorkspaceScope`, which limits reads to the signed-in user's active workspace and sets `workspace_id` on create.
  - The scope **fails closed**: no signed-in user, no active workspace, a deactivated account, or a workspace the user no longer belongs to all return no rows. Seeders and imports that must see everything use `withoutGlobalScope(WorkspaceScope::class)` on purpose.
  - Use `User::currentWorkspaceId()` and `currentRole()`, never `active_workspace_id` directly. The first checks membership.
  - Switch workspace only through `App\Actions\Workspaces\SwitchWorkspace` (policy `WorkspacePolicy::switch`), which writes the audit row. Write other audit rows with `AuditLog::record()`. The table is append-only, so updates and deletes throw.
  - `tests/Feature/Workspaces/WorkspaceIsolationTest.php` shows the leakage tests to copy for each new scoped model.
- **Access rules (decision 3, built):**
  - **Mandatory 2FA is switched off by default (decision 2026-12-16, for testing and demos).** `TWO_FACTOR_REQUIRED` (`config('jejak.two_factor_required')`, default false) makes 2FA inert: `User::mustUseTwoFactor()` returns false (nobody is forced, super admin included), `RedirectIfTwoFactorRequired` (registered in `FortifyServiceProvider`) skips the login code even for an account that already set it up, and the security settings hide the setup (`canManageTwoFactor`). The Pengguna page hides its 2FA hints (shared prop `two_factor_required`). **Set it to true before the system holds real voter data.** `phpunit.xml` sets it true, so the enforcement tests still run; tests for the off state set the config to false.
  - Every page of the app goes in the route group in `routes/web.php` that carries `two-factor.required`. With the flag on, that middleware sends Admin and Officer (in any of their workspaces) to the security settings until 2FA is confirmed (`WorkspaceRole::requiresTwoFactor()`). Do not put it on the security settings or Fortify's 2FA routes, or users could never turn 2FA on. In tests, give Admin and Officer users `->withTwoFactor()`.
  - **Passkeys are switched off by default** (`PASSKEYS_ENABLED`, `config('jejak.passkeys_enabled')`). The passkey routes stay registered on purpose, because Wayfinder generates the code two pages import from them and the build breaks without it. `BlockPasskeysWhenDisabled` (web middleware) answers 404 for every passkey route while the flag is off, and the login, confirm-password and security screens hide the passkey options (shared prop `passkeys_enabled`). Registered passkeys are kept and work again when it is turned on.
  - `EnsureAccountIsActive` (web middleware) signs out a deactivated account on its next request, for every login method. Accounts are deactivated, never deleted.
  - Users are only created by an Admin on `/workspace/users` (`InviteUser`). The account gets a random password nobody knows, and the email links to the normal password-reset page, so the invitee sets their own password, which also marks the email verified. The link lives 24 hours (`auth.passwords.users.expire`), and "Hantar semula" sends a fresh one. In local dev, mail goes to `storage/logs/laravel.log`.
  - Pentadbir actions (`manageUsers` in `WorkspacePolicy`) cover only the workspace the Admin is currently working in. Role changes and removals refuse to leave a workspace without an Admin, and an Admin cannot change or remove themselves.
  - Formatter: Boost writes `AGENTS.md`, `CLAUDE.md`, `.mcp.json` and `boost.json`, so `vite.config.ts` excludes them from `npm run check`.
  - A user can have a different role in each workspace: `User::roleIn($workspace)`. The Pentadbir, Pegawai, Petugas Kaunter and Pemerhati labels come from `WorkspaceRole::label()`.
- A user can belong to both workspaces but works in one active workspace at a time. Switching is explicit and audited, and there is never a combined view.

## Modules (spec workflows)

1. **Profil Pengundi**: match by IC → check DUN/PDM → update profile. Shows Parlimen/DUN/PDM, Nama, masked No. IC, Jantina, Umur, Alamat, Bangsa (optional), Catatan. Editable: verified address, remarks and optional fields, stored in the workspace's profile overlay and never on the roll row. Age derives from the IC's YYMMDD, so compute it rather than storing it.
2. **Pengurusan Program**: choose organiser → set date and time → location. Fields: Nama program, Penganjur (Pejabat YB / Parti), Tarikh, Masa mula & tamat, Lokasi, Jenis aktiviti (`Program dan agihan bantuan` | `Program sahaja` | `Agihan bantuan sahaja`). Actions: `Simpan draf` and `Buka pendaftaran`. Lifecycle is in Decisions §8.
3. **Pendaftaran Peserta** (counter check-in, per program + counter, e.g. "Kaunter 01"): enter IC → `Semak rekod` → confirm match → record voluntary Bangsa (+ confirm privacy notice, only while `PRIVACY_NOTICE_REQUIRED` is on) → `Rekod kehadiran`. **No match in P.171** → `Daftar peserta sementara` (temporary participant). They can still attend and receive aid, and are flagged for post-event verification.
4. **Sejarah Individu**: per-participant timeline. KPI cards (programs attended, aid received, latest attendance) plus a table of Tarikh / Program / Kehadiran / Bantuan diserahkan. `Rekod serahan baharu` records a new aid handoff.
5. **Dashboard Liputan**: KPIs for unique voters reached, unique aid recipients, total attendances and total aid deliveries. A map of P.171 shows the 3 colour-coded DUNs and 26 PDMs. A ranked bar chart shows unique voters by PDM.

## Non-negotiable rules (PDPA, privacy, integrity)

- **IC numbers:** normalise (strip dashes and spaces) and then store two values:
  - `ic_encrypted` uses Laravel's encrypted cast (AES-256, tied to `APP_KEY`, so rotate via `APP_PREVIOUS_KEYS`).
  - `ic_hash` is **HMAC-SHA256 with a dedicated secret kept outside the DB and separate from `APP_KEY`**, under a unique index. All lookups go by hash. A plain or salted SHA-256 is brute-forceable because the MyKad keyspace is small.
- Never log, dump, flash or put a plaintext IC in Inertia props. Mask server-side for display: `******-**-0042` (last 4 digits only).
- **How the IC rules are built (use these, don't redo them):**
  - `App\Support\IcNumber` is the only way to handle an IC in code: `tryFrom()` normalises and validates 12 digits, `hash()` is the keyed lookup hash, `masked()` is the display form, `age()` is computed from YYMMDD. It has no `__toString` and hides its digits from `print_r`/JSON on purpose. `value()` returns the digits and is only for the encrypted column.
  - `Voter` takes the IC through its virtual `ic` attribute (any format) and fills `ic_encrypted` and `ic_hash` together. Both are `#[Hidden]`. Look people up with `Voter::findByIc($raw)`, display with `maskedIc()`. Never `where('ic_encrypted', ...)` and never query by a plain IC.
  - The hash key is `IC_HASH_KEY` in `.env` (`config('jejak.ic_hash_key')`), at least 32 characters and different from `APP_KEY`. It is not in git. **If it is lost, every IC lookup fails.** Keep a copy in the password manager, and set it before the first production import. `phpunit.xml` sets a test-only key.
  - Fake ICs have place-of-birth digits `00` (7th and 8th), a code MyKad never uses, so a fake can never be a real person. `VoterFactory::fakeIc($i)` is unique per index up to 25,000 × 5,000 voters.
  - `voters` has no `workspace_id` and no `WorkspaceScope`. It is shared on purpose. Everything a workspace adds goes in its own overlay table.
- **How Profil Pengundi is built (copy this for check-in):**
  - The IC is only ever sent in a POST body (`voters.search`), never in a URL. The profile page is addressed by voter id. `bootstrap/app.php` lists `ic` in `dontFlash`, so a failed form never keeps the IC in the session. A test covers it. Any new form that takes an IC must use the field name `ic`.
  - Access is `VoterPolicy` (Admin and Officer, via `WorkspaceRole::canManageVoterProfiles()`). Every view writes `profile.viewed`. An edit goes through `UpdateVoterProfile`, which writes only when something changed and audits the field names, never the values (the audit table is append-only, so copied personal data could never be removed).
  - The Bangsa list (`App\Enums\Bangsa`) is a placeholder until the client confirms the categories. It is stored as a string, so changing it needs no migration.
- **How programs are built:**
  - Status changes only through `ChangeProgramStatus` (allowed moves live in `ProgramStatus::next()`), which audits `program.status_changed` with from and to. Status is never taken from a request. Check-in code must use `ProgramStatus::acceptsCheckIn()`.
  - Once registration is open, `held_on` and `activity_type` are fixed (`ProgramRequest` rejects them), and Selesai and Dibatalkan programs are never edited. `ProgramPolicy` decides who may do what. Counters ("Kaunter 01") belong to the check-in part, not here.
  - Counter staff never see the program management pages. They see only programs with open registration, on the check-in screens.
- **How check-in is built:**
  - `lookup`, `attendances.store` and `temporary.store` take the IC in a JSON body and answer in JSON, never a redirect, so the IC is not in a URL, the session or history state. The page keeps it in memory between "Semak rekod" and "Rekod kehadiran" and sends it again, so attendance cannot be recorded for someone who was not looked up. Voter ids are never sent to the counter. Keep new counter endpoints the same.
  - `HasEncryptedIc` is the one place the IC rules live for `Voter` and `TemporaryParticipant`. A temporary participant is unique per workspace on `ic_hash`, and the lookup tries the roll first, then the workspace's temporary participants.
  - `Attendance` enforces its own rules in the model: exactly one subject, program registration open, and the privacy notice confirmed while `PRIVACY_NOTICE_REQUIRED` is on. The "exactly one subject" CHECK constraint exists on MySQL only (SQLite cannot add one), so the model guard is what the tests cover.
  - A declared Bangsa goes to the workspace profile (voter) or the participant row. "Tidak dinyatakan" never overwrites an earlier declaration.
  - **The privacy notice tick is switched off by default (decision 2026-12-16: it had no clear reason yet).** `PRIVACY_NOTICE_REQUIRED` (`config('jejak.privacy_notice_required')`, default false): off, the counter screens and the offline form show no tick, the requests do not ask for it, `SyncOfflineEntry` does not check it, `Attendance` accepts a null `privacy_notice_confirmed_at` (the column is nullable since 2026-12-16), and `RecordAttendance` stores null. On, everything works as before: the tick is required everywhere, entries typed offline while it was off are sent to review, and the time is stored. The counter screen has no privacy notice wording: it only asks staff to tick that the notice was read out. The client still has to supply the approved text. **Turn it on before real voter data.** `phpunit.xml` sets it true; tests for the off state set the config to false.
  - Every new program gets "Kaunter 01" automatically. Counters are chosen per session on the device, not tied to a user.
- **How aid is built:**
  - Aid types are per workspace and start empty: only a Pentadbir adds them (`AidTypePolicy`, page "Jenis Bantuan"). A type is switched off, never deleted, so old handoffs keep their meaning.
  - **Confirmation is switched off by default (decision 2026-12-15).** `AID_REQUIRES_CONFIRMATION` (`config('jejak.aid_requires_confirmation')`, default false): a handoff is recorded as Confirmed straight away, with the recorder as `confirmed_by`, and its label is "Direkodkan". A Pegawai or Pentadbir can then remove one made by mistake (`RemoveAidHandoff`, audited), since nothing else can fix it. The original flow below is still built and tested, and comes back by setting the variable to true. Handoffs recorded while it was off stay as they are.
  - With confirmation on: a handoff (`AidHandoff`) is created Pending by `RecordAidHandoff` and counts as received only after `ConfirmAidHandoff` by a Pegawai or Pentadbir, which stores who and when. A confirmed handoff is final: the model refuses to change or delete it. Only a pending one may be removed (`RemoveAidHandoff`, audited).
  - Who may do what is on `WorkspaceRole`: `canRecordAid` (Admin, Officer, CounterStaff), `canConfirmAid` (Admin, Officer), `canManageAidTypes` (Admin). Counter staff record only at the counter, for people already recorded as present, via the JSON endpoint `checkin.aid.store` (IC in the body, like the other counter endpoints). They never see the aid list or histories.
  - Aid is only at programs where `ActivityType::includesAid()` is true. The same person cannot get the same aid type twice at one program. A voter on the roll and a temporary participant are treated identically.
  - The model checks exactly one subject, quantity ≥ 1 and the pending/confirmed consistency. The matching CHECK constraints exist on MySQL only, so the model guards are what the tests cover.
  - `PersonHistory::for()` builds Sejarah Individu: KPIs count only confirmed aid (pending is shown apart). Reading a history is audited as `profile.viewed` with `section: history`. Audit rows for aid hold ids and counts only.
  - Temporary participants are reviewed on "Peserta Sementara" (`ReviewTemporaryParticipant`, pending → confirmed non-voter, audited). Linking to a roll record after an import is part of the importer, not built yet.
- **How the dashboard is built:**
  - `CoverageStats` (`app/Support`) is the only place the numbers come from. It reads the workspace-scoped attendance, aid and program models, so a workspace can only count its own work, and it returns counts only: nothing on the dashboard can carry a name or an IC.
  - "Unique" counts a person once however many programs they attend. Aid counts only confirmed handoffs. Voters are grouped by their roll district. Temporary participants have no district, so they are counted in the totals but reported on their own line and never appear in a district or on the map.
  - Filters are one program and/or a range of program dates. Aid tied to a program follows that program's date, and aid recorded with no program follows the day it was confirmed.
  - Pentadbir, Pegawai and Pemerhati see it (`WorkspaceRole::canViewDashboard`). Counter staff are redirected to the counter.
  - The map (`coverage-map.tsx`, loaded lazily) reads the committed boundary files through `dashboard.boundaries` and joins them to the counts by code. It shows the 26 districts only (no separate DUN outline), over a plain grey, label-free world map (Esri "World Light Gray Base" tiles, no key) whose tiles are the one thing the browser fetches from another server. CARTO's free tiles were tried first and now answer "API key required", so never trust a tile server just because it answers 200: look at a tile. Check Esri's terms of use for a commercial deployment before go-live. A fallback that needs no third party is drawing the land from a committed Natural Earth file.
- **How the offline counter is built:**
  - Offline is attendance only. Aid stays online-only (the aid panel says so on a network error). The roll is never copied to the device: with no connection "Semak rekod" cannot run, so staff type IC, name (required), Bangsa and the privacy tick, and the server matches the person when the entry is sent.
  - Device side: `lib/offline-queue.ts` (Dexie database `jejak171-counter`) stores each entry encrypted with AES-GCM under a non-extractable key kept in the same database. Only the masked IC is readable. Entries are per user and program, expire after 14 days, are removed once the server has dealt with them, and everything (queue, key, cached counter pages) is wiped at logout, with a warning if entries are unsent. Offline mode needs HTTPS or localhost (`crypto.subtle`). This slows down someone who copies the browser's storage, not someone with the unlocked device, so counter devices must be staff-controlled with a screen lock.
  - `hooks/use-offline-queue.ts` decides when the counter is offline (no network, a request that failed for lack of one, or the manual "Mod luar talian" switch) and sends the queue to `checkin.sync` when the connection is back (a ping to `/up` finds out). Entries go in batches of at most 50.
  - Server side: `SyncOfflineEntry` handles one entry and answers `recorded`, `already_recorded` (a retry is always safe) or `needs_review`. It matches the roll first, then the workspace's temporary participants, otherwise registers a temporary participant from the typed name. The device time is kept as `recorded_at` only within 14 days back and 5 minutes forward, and the audit row says `via: offline_sync`. A closed program is refused (403), so an Officer should not close registration before counters have synced: those entries become "Perlu semakan" and staff must register the person again online.
  - `public/sw.js` caches the built files of the counter pages and the last copy of `/check-in` and `/check-in/{program}` (network first, 4 second timeout). It runs in production builds only (`registerServiceWorker()`), and the cached pages hold the user's last check-ins (name, masked IC), so `clearCachedPages()` deletes them at logout. To test it: stop Vite (remove `public/hot`), run `npm run build`, open the counter page online, then use DevTools → Network → Offline and reload.
  - The browser behaviour was written without being run in a browser here. Test it on a real counter device before relying on it.
- **How the super admin is built:**
  - `users.is_super_admin` sits above the workspaces and exists for one job: the shared SPR roll import. It gives no access to any workspace's data unless the person is also a member of that workspace. A workspace Pentadbir can never import, because the roll is shared by both workspaces.
  - The flag is not mass assignable and has no form. Only `php artisan user:grant-superadmin {email}` and `user:revoke-superadmin {email}` change it. The account must already exist (invite it first) and be active. Each change writes an audit row with no user (`AuditLog::recordSystem()`, `audit_logs.user_id` is nullable for console actions).
  - A super admin must use two-factor (`User::mustUseTwoFactor()`). `User::isSuperAdmin()` is false for a deactivated account. `RollImportPolicy` allows only a super admin. With no workspace, the dashboard sends them to Import Daftar Pemilih.
  - Local demo account: `superadmin@jejak171.test` (no workspace, must set up 2FA on first login).
- **Bangsa** is a voluntary declaration. It defaults to `Tidak dinyatakan` and is never inferred.
- Attendance requires the privacy notice confirmation (`Notis privasi telah disampaikan`) while `PRIVACY_NOTICE_REQUIRED` is on. It is off by default for now (see "How check-in is built").
- **Voter status never gates aid eligibility.** Temporary participants get aid too.
- Aid counts only after a Pegawai or Pentadbir confirms the physical handoff, when `AID_REQUIRES_CONFIRMATION` is on. It is off by default (see "How aid is built"). Record who confirmed it and when.
- Audit trail for profile views, profile edits and aid confirmations.
- No real voter data in seeders, factories, tests, fixtures, logs or commits. Use fake records ("Peserta Contoh A").
- **Data residency is onshore in Malaysia.** Production runs on an Exabytes or Shinjiru KVM VPS (Ubuntu 24.04, Nginx, PHP-FPM 8.5, MySQL 8, Redis, Supervisor) behind Cloudflare, with encrypted nightly dumps off-site to R2 or AWS S3 Singapore. Do not propose Laravel Cloud or other offshore hosting, even though Boost ships a `deploying-to-cloud` skill.

## Hosted demo (Railway)

A demo with fake data only runs on Railway from the `Dockerfile` and `railway.json`. This is not production: production is the Malaysian VPS above, and the real roll must never go to Railway or any other offshore host.

- Demo mode is `JEJAK_DEMO=true` (`config('jejak.demo')`). It lets `db:seed` create the demo users and fake voters with `APP_ENV=production`, all with the password in `DEMO_PASSWORD` (at least 12 characters, no default). The seeder refuses to run if the database holds any voter that is not named "Pengundi Contoh ...", so it can never be switched on over real data by mistake. Never set it on a deployment that will hold the SPR roll.
- The container runs `migrate --force` and `db:seed --force` on every start (both safe to repeat), then `php artisan serve` on `$PORT`. Without `JEJAK_DEMO` the seed only adds the 2 workspaces and 26 districts.
- Railway ends HTTPS, so set `TRUSTED_PROXIES=*` (`config/trustedproxy.php`), or asset links come out as `http://`. Also set `SESSION_SECURE_COOKIE=true`.
- Variables to set on the app service: `APP_KEY` (`php artisan key:generate --show`), `IC_HASH_KEY` (a new one for the demo, never the real one), `APP_URL` (the Railway https domain), `JEJAK_DEMO`, `DEMO_PASSWORD`, `TRUSTED_PROXIES`, `SESSION_SECURE_COOKIE`, `DB_CONNECTION=mysql` and `DB_URL=${{MySQL.MYSQL_URL}}` (from the Railway MySQL service). Logs go to stderr (`LOG_CHANNEL`), so they show in Railway's log view.
- `fakerphp/faker` is in `require`, not `require-dev`, because the demo seeders use the factories in production.
- Invite emails go to the log on the demo (`MAIL_MAILER=log`): share the demo accounts instead. Admin and Officer accounts must still set up two-factor on first login.

## Conventions

- UI copy is in Bahasa Melayu and uses the spec's own terms (above). Code identifiers are in English.
- App locale is `ms` (fallback `en`), faker locale `ms_MY`, timezone `Asia/Kuala_Lumpur`, app name `JEJAK171`. Backend messages live in `lang/ms/` (auth, passwords, pagination, validation). When adding a validation field, add its BM label to `attributes` in `lang/ms/validation.php`. The React pages from the starter kit still have English text and need translating as each screen is built.
- Glossary: pengundi = voter · peserta = participant · peserta sementara = temporary participant · kehadiran = attendance · bantuan = aid · serahan = handoff · penganjur = organiser · kaunter = counter · daerah mengundi (PDM) = polling district · DUN = state seat · bangsa = ethnicity · catatan = remarks.
- Wayfinder output in `resources/js/actions` and `resources/js/routes` is generated, so never hand-edit it.

## Getting started (new programmer)

1. Clone the repo, then `cp .env.example .env`. In `.env`, set `DB_CONNECTION=mysql`, uncomment the `DB_*` lines and choose `DB_PASSWORD` and `DB_ROOT_PASSWORD`. Never commit `.env`.
   Also set `IC_HASH_KEY` (see `.env.example` for the one-line generator). Without it, anything that touches an IC fails with a clear error.
2. `docker compose up -d --wait` starts the local MySQL (needs Docker Desktop).
3. `composer setup` installs dependencies, generates the app key, migrates and builds assets.
4. `php artisan boost:update` regenerates the Claude skills in `.claude/` (not committed) from `boost.json`. `.mcp.json` gives Claude the Boost tools (database schema and queries, docs search, logs).
5. `composer run dev`, then open the app.

The PHP in use is 8.5 with the `intl` extension missing from Herd Lite. Install a PHP build that has `intl` before building number and date formatting.

## Commands

- `FAKE_VOTER_COUNT=130000 php artisan db:seed --class=FakeVoterSeeder`: fake voters for a scale test (default 100, safe to rerun, tops up only, refuses production). Voters are spread over the 26 real districts. Old "Daerah Contoh" placeholders (sequence 91 or 92) are removed on the next run, unless a program still uses one: move that program to a real district and run it again
- `php artisan db:seed`: workspaces, the 3 DUNs and the 26 PDMs. In the `local` environment it also creates 100 fake voters and demo users `admin`, `pegawai`, `kaunter`, `pemerhati`, `superadmin` and `dua-ruang` (`@jejak171.test`, password `password`)
- `docker compose up -d --wait`: start the local MySQL (container `jejak17-mysql`) first. Its credentials are set in `docker-compose.yml`, and the `DB_*` values in `.env` must match them. `docker compose down -v` deletes all local data
- `composer run dev`: runs all dev processes (`php artisan dev`)
- `php artisan test --compact [path|--filter=name]`: run the narrowest tests that cover a change
- `vendor/bin/pint --dirty --format agent`: after any PHP change
- `npm run types:check` and `npm run check`: TypeScript and lint/format (vite-plus)
- `composer ci:check`: everything CI runs

## Decisions (agreed with the user 2026-12-14)

1. **Profile edits use a per-workspace overlay.**
   - The roll row stays exactly as SPR supplied it.
   - Each workspace has its own profile record per voter (unique on `workspace_id` + voter): verified address, remarks, declared Bangsa, who verified it and when.
   - Display the workspace's overlay value where one exists, otherwise the roll value.
   - Re-importing the roll must never touch overlays.
2. **Roles are assigned per workspace membership** (pivot of user + workspace + role). Use a `WorkspaceRole` enum with BM labels in the UI:
   - `Admin` (Pentadbir): everything in the workspace, plus managing users and viewing the audit log.
   - `Officer` (Pegawai): programs, voter profiles, history, aid handoff confirmation, dashboard.
   - `CounterStaff` (Petugas Kaunter): check-in only, for programs in `RegistrationOpen`: IC lookup, attendance, temporary participants. No browsing the roll and no history.
   - `Viewer` (Pemerhati): dashboard aggregates only.
   - A PDM-scoped coordinator role may come later for campaign mode. Only Officer and Admin confirm aid, unless the user later extends that to counter staff.
3. **No self-service accounts.**
   - Remove Fortify `registration()`. Admins create users and send an invite email, and the invitee sets their own password.
   - 2FA is mandatory for Admin and Officer, behind `TWO_FACTOR_REQUIRED` (off by default for now).
   - Remove the starter kit's self-delete (`profile.destroy`). Admins deactivate accounts instead, so audit references stay intact.
4. **Offline counter comes after online (built, part 10).**
   - Build online check-in first.
   - The later offline phase queues only what staff type in (IC, name, Bangsa, privacy confirmation) and clears it from the device after sync. Matching happens server-side on sync. The roll is never stored on devices.
5. **Map:** no spatial columns. The boundaries are two static GeoJSON files committed under `database/data/`: `p171_duns.geojson` (3 shapes) and `p171_pdms.geojson` (26 shapes), each carrying only a `code` (`N.16` or `171/16/01`) that the map joins to counts and names from our own tables. They come from ElectionData.MY's public Sabah 2019 boundary files (no API key) via `database/data/build_p171_boundaries.py`, which is only needed to rebuild them. The app never calls ElectionData.MY. Rendered with Leaflet.
6. **Production PHP is 8.5**, matching dev and CI. PHP 8.5 features are allowed.
7. **SPR roll import:**
   - The roll (Daftar Pemilih, the official SPR list of registered voters) arrives as a **`.sql` database dump**.
   - The user has seen it. It includes every field, address and race among them. Updates are infrequent, so the import is a manual Artisan command and needs no scheduling.
   - An Artisan command imports from a file path.
   - The roll file is never committed to git, never seeded, and never placed in `public/` or `storage/app/public`.
   - The project was moved out of OneDrive on 2026-12-14. Keep it, the dump, and any database holding real roll data out of OneDrive and every other cloud-synced folder.
   - The importer design waits on the dump's table structure (`CREATE TABLE` statements only, no rows).
8. **Lifecycles:**
   - Programs use a `ProgramStatus` enum: `Draft` (Draf) → `RegistrationOpen` (Pendaftaran dibuka) → `Completed` (Selesai), with `Cancelled` (Dibatalkan) possible from any earlier state. Check-in is allowed only in `RegistrationOpen`.
   - An Officer reviews temporary participants after the event. If a later roll import contains their `ic_hash`, link them automatically. Otherwise they remain valid non-voter participants.

**Still waiting on:** the `.sql` dump's table structure (decision 7), and whether the roll's race field is imported or ignored. The spec treats Bangsa as voluntary, defaulting to `Tidak dinyatakan`.
