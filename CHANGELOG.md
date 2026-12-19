# Build history

## Version 3.0.0

This release follows Peri's original version and Elisa's version 2.0.0.

- Click the photo at the top of the Home page to see the application version.
  Dismiss the dialog with Close, Escape, or a click outside it.
- For future releases, update `AppSettings::VERSION` in `classes/classes_app_settings.php`.

## 2026-12-09 — Confirm dashboard saves and trace live requests

- Handoff, sendback, and final-move buttons now wait for a confirmed save before
  reloading, replacing the fixed one-second delay. Failed requests display an
  error and re-enable the controls. Repeated confirmation is blocked while saving.
- The status endpoint returns JSON and verifies the saved date. Database errors
  now produce a failure response instead of an apparent successful request.
- The dashboard versions its JavaScript URL to refresh cached copies after deployment.
- Temporary `strain-status-debug` entries in the PHP error log record request
  references, acting author IDs, actions, before/after status fields, completion
  phases, HTTP statuses, and timing. No passwords, session IDs, or CSRF tokens
  are recorded. Diagnostics default on for Peri and off for Elisa.
- To turn diagnostics off after troubleshooting, add
  `'strain_status_diagnostics' => false,` to the array returned by the private
  `app_settings.php`. Normal activity logging and save confirmation remain active.
- Verified delayed/failed requests with JavaScript regression tests and all
  status actions, CSRF failures, and forced SQL failures in an isolated local database.

## 2026-12-08 — Correct handoff checkbox labels

- In both administrator and regular-user strain forms, clicking "Handed Off?"
  now targets the handoff checkbox. Previously the label targeted the Frozen
  checkbox, which is disabled for administrators and absent for regular users.
- This fixes label interaction; it does not change handoff rules or establish
  the cause of the reported missing strains.

## 2026-12-08 — Strain creation handoff logging

- Creation logs now explicitly record either "not yet handed off" or
  "handed off on YYYY-MM-DD", using the saved handoff date. This covers both
  lab-produced and externally sourced strains.

## 2026-12-07 — Peri's first build

- Supports Peri's TigerTech layout: private app data under
  `/home/ku/kurshanlabdatabase.org/appdata` when deployed to
  `/var/www/html/ku/kurshanlabdatabase.org`.
- Uses local username/password login for Peri; Elisa retains Okta and her
  existing app-data location.
- Starts sessions before HTML output on login and registration pages so
  request-token validation does not depend on PHP output buffering.
- HTTPS is required for browser sessions because session cookies are Secure.
