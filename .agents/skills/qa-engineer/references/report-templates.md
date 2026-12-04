# Production QA Engineer Report Templates (`GPL Yuk!`)

---

## Template A — QA Test Plan & Requirement Traceability Matrix (RTM)

```markdown
# QA Test Plan: <Ticket / Sprint Scope>
- **Scope:** <Tickets / BRD Section>
- **Target Branch:** `<branch>`
- **Environment:** Local SQLite/MySQL + Playwright (Chrome) + Grafana k6

## Requirement Traceability Matrix (RTM)
| BRD / AGENTS Ref | Requirement Summary | Backend Symbol / Route | UI Component | Test Case IDs | Status |
| :--- | :--- | :--- | :--- | :--- | :-: |
| BRD §5.1 / GPL-XXX | ... | `GET /...` (`route.name`) | `Pages/...jsx` | `TC-01`, `E2E-01` | PASS/FAIL |
```

---

## Template B — Defect / Bug Report

```markdown
### [BUG-XXX] <Short Descriptive Title>
- **Severity:** P0 (Blocker) | P1 (High) | P2 (Medium) | P3 (Low)
- **Location:** `path/to/file.php#L10-L25`
- **Gate Failed:** Gate 1 | Gate 2 | Gate 3 | Gate 4
- **Preconditions:** <Role, DB state, URL>
- **Steps to Reproduce:**
  1. ...
  2. ...
- **Expected Result:** <Exact contract from BRD / AGENTS.md>
- **Actual Result:** <Observed status code, DB row, DOM output, or exception>
- **Evidence:** `<command output / response snippet / screenshot path>`
```

---

## Template C — Evidence-Based QA Sign-Off Report

```markdown
# QA & Security Sign-Off Report: <Ticket / Scope>
- **Audited By:** Senior QA Engineer (Fresh Context)
- **Branch / Commit:** `<branch>` (`<short-sha>`)
- **Final Verdict:** **APPROVED** | **REJECTED**

---

## 1. Cross-Layer Files Independently Audited
- **Contracts & Docs:** `AGENTS.md`, BRD v2.1
- **Routes & Middleware:** `routes/web.php`, ...
- **Models & Migrations:** ...
- **Controllers / Requests / Services:** ...
- **Seeders & Storage:** ...
- **Frontend Inertia Pages:** ...

---

## 2. What I Tried to Break (Adversarial & Edge-Case Checks)
1. **<Attack / Edge Case 1>:** <Action tried> → **Observed:** <Exact outcome> (`PASS` / `FAIL`)
2. **<Attack / Edge Case 2>:** <Action tried> → **Observed:** <Exact outcome> (`PASS` / `FAIL`)
3. **<Attack / Edge Case 3>:** <Action tried> → **Observed:** <Exact outcome> (`PASS` / `FAIL`)

---

## 3. 4-Gate Verification Results

| Gate | Scope | Command / Check Executed | Actual Result | Status |
| :-: | :--- | :--- | :--- | :-: |
| **1** | Independent Contract & Cross-File Diff | Manual diff + `AGENTS.md` check | ... | PASS/FAIL |
| **2** | PHPUnit Unit, Feature & Security Suite | `php artisan test` | `X passed (Y assertions)` in `Zs` | PASS/FAIL |
| **3** | Vite Build & Playwright E2E (POM) | `npm run build` & `npx playwright test` | `X passed` (`playwright-report/`) | PASS/FAIL |
| **4** | Symlink, Seeder & Grafana k6 SLA | `Test-Path public\storage`, `k6 run ...` | `p95 = ...ms`, `0% errors` | PASS/FAIL |

---

## 4. Open Defects & Conditions (If Any)
- <None — ready for commit / PR / Jira Done> OR <List P0–P3 Defect Reports>
```
