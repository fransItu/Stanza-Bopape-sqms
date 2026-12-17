# Stanza Bopape CHC Smart Queue Management System — Phase 1

Phase 1 provides:
- Patient registration/login
- Reception check-in and ticket generation
- Service/department/room management
- Staff queue: call next, recall, start service, complete, skip/no-show
- Patient live queue tracking
- Public queue board (ticket numbers only)
- Admin dashboard
- RBAC, CSRF, audit log, login activity
- PWA manifest + service worker

## Local setup (XAMPP)
1. Copy the extracted folder to `C:\xampp\htdocs\stanza-bopape-sqms`
2. Create a MySQL database named `stanza_bopape_sqms`
3. Import `database/schema.sql`
4. Import `database/seed.sql`
5. Copy `.env.example` to `.env` and adjust DB settings if needed.
6. Open `http://localhost/stanza-bopape-sqms/`

Default development users:
- Admin: admin / Admin@12345
- Reception: reception / Reception@12345
- Staff: staff / Staff@12345
- Manager: manager / Manager@12345

Change all default passwords before any real deployment.

## Scope warning
This is a Phase 1 queue-management starter system, not an electronic medical record.
Do not store diagnoses or detailed clinical notes in it. Before production use, complete
privacy/security review, POPIA governance, infrastructure hardening, backups, HTTPS,
penetration testing, accessibility testing, and CHC workflow validation.


## Phase 2
Phase 2 adds appointment capacity/booking, reception appointment check-in, patient visits,
staff triage/routing, internal referrals, notification queue foundation, and patient-flow analytics.

For an existing Phase 1 database, import:
`database/phase2_migration.sql`

For a fresh install import, in order:
1. `database/schema.sql`
2. `database/seed.sql`
3. `database/phase2_migration.sql`

Clinical priority/routing must be performed by authorised CHC staff. Before real patient use,
complete POPIA/privacy governance, HTTPS, backup/restore testing, security testing, access review,
retention rules, accessibility validation and approval of the facility's operational workflows.


## UI/UX enhancement
This build adds a locally bundled Gauteng Province Health wordmark-style header asset, role-based
clickable dashboard cards, service-level queue cards, operational quick actions and an Advanced
Operations page. The branding reference is based on Gauteng Department of Health publications.
For an official production deployment, replace the bundled wordmark-style asset with the department's
approved brand asset and obtain the required branding approval.


## Login/Home/Dark Mode enhancement
- Redesigned patient-facing home page with clear clickable actions.
- Redesigned login page with branded presentation, emergency guidance and accessibility-friendly form labels.
- Persistent light/dark theme toggle using localStorage and OS preference.
- Theme applies globally, including cards, tables, forms, navigation and dashboards.
- PWA cache version updated for the new theme assets.
