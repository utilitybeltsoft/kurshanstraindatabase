# Build history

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
