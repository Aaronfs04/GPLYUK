# The 7 Production QA Pillars & Project Gotchas (`GPL Yuk!`)

## 1. The 7 Production QA Pillars

| # | Pillar | Purpose | Required Artifacts / Checks |
| :-: | :--- | :--- | :--- |
| **1** | **Functional & RTM** | Guarantee every BRD v2.1 & `AGENTS.md` requirement is implemented end-to-end | Requirement Traceability Matrix mapping Ticket/BRD → Route → Controller → Test |
| **2** | **Contract & Cross-Layer Integration** | Prevent silent mismatches between BE props, Models, Middleware, and FE payloads | Check `$fillable`, casts, FormRequest keys (§6), Inertia props (§5), Ziggy names |
| **3** | **Regression Safety** | Ensure new features never break existing auth, RBAC, or quota logic | Full `php artisan test` + targeted unit & feature boundary specs |
| **4** | **Browser E2E & UI Wiring (Playwright)** | Catch missing buttons, unrendered flash/error banners, Inertia reload bugs, 404 assets | Page Object Model specs in `tests/qa/e2e/specs/` + HTML report |
| **5** | **Performance & Concurrency (Grafana k6)** | Verify response latency SLAs, N+1 absence, and race-condition safety | `smoke.js`, `load.js`, `concurrency_registration.js` in `tests/qa/k6/` |
| **6** | **Security & Abuse Hardening** | Enforce OWASP controls & `AGENTS.md` §7 | IDOR, stealth 404, MIME spoofing, XSS, CSV/XLSX formula injection, session kill-switch |
| **7** | **Defect Triage & Auditable Reporting** | Make every failure actionable and reproducible | P0–P3 severity rating, exact repro steps, actual vs expected, file:line trace |

---

## 2. Severity Classification (Defect Triage)

- **P0 — Critical / Release Blocker:** Security breach (IDOR, auth bypass, XSS/SQLi/formula injection), data corruption/overbooking, HTTP 500 on core flow, created user locked out of system.
- **P1 — High:** Core user flow unusable from UI (missing action button, flash/validation error never shown, corrupt `.xlsx` download, broken storage symlink causing 404 media).
- **P2 — Medium:** Contract mismatch with minor impact, seeder missing test state, filter/pagination missing UI control, k6 latency SLA warning under load.
- **P3 — Low:** Copy/label typo, minor UX friction in testing harness, non-blocking lint warning.

*(Policy: **Zero open P0/P1** issues allowed for an `APPROVED` sign-off.)*

---

## 3. Laravel + Inertia + Windows Hard-Earned Gotchas Checklist

Always inspect these specific failure modes caught during Sprint 1 forensics:

1. **Silent `$fillable` Attribute Drops:** Calling `User::create(['email_verified_at' => now()])` silently drops unfillable attributes. Verify sensitive timestamps/roles use `forceFill()->save()` or explicit assignment.
2. **PHPUnit `:memory:` & Factory Illusion:** Factories bypass `UserSeeder`/`EventSeeder` and `public/storage`. Always run `php tests/qa/prepare_test_db.php` and verify real seeded accounts & states (`pending` guests, `ongoing` full-day WIB events, `internal` events, `628...` phone format).
3. **Middleware Ordering on Stealth Routes:** Admin group MUST keep `role:admin` *before* `verified` (`['role:admin', 'verified']`) so guests/non-admins receive Stealth `404` instead of redirecting to `/verify-email` or `/login`.
4. **Nullable Division IDs:** Manager accounts & unassigned users have `division_id = null`. Helpers like `User::canManageDivision(?int|string $divisionId)` MUST guard `null` cleanly instead of throwing `TypeError`.
5. **MIME vs Real File Content on Export:** Returning CSV bytes with `.xlsx` Content-Type triggers Excel corruption warnings. Real `.xlsx` exports MUST produce valid OOXML Zip archives (`PK` signature + `xl/worksheets/sheet1.xml`).
6. **Circular Testing Trap:** When reviewing a developer-written export or API test, compare assertions *directly against `AGENTS.md`* (e.g., §7.6 10 exact column names), not against whatever string the code currently outputs.
7. **WIB Full-Day Time Boundaries (`Asia/Jakarta`):** Today's event seeders and Hari-H attendance checks operate in `Asia/Jakarta`. Use `startOfDay()` .. `endOfDay()` for full-day testing availability, and guard `completed` events from late registrations.
8. **Inertia Form Uploads & Method Spoofing:** HTML forms sending files (`banner_file`, `photo_file`, `cover_file`, `pdf_file`) via Inertia PUT/PATCH must use `POST` + `_method: 'put'` with `forceFormData: true`.
9. **Windows Sandbox & Symlinks:** Check `Test-Path public\storage` directly (do not assume exit code 0 means symlink succeeded if `Access is denied` printed). Also check `Test-Path public\hot` when debugging Vite dev vs `npm run build` assets.
