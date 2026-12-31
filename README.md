# SHONGJOG BD

National crisis coordination for Bangladesh. Verified need, available stock, approved allocation, dispatch, verified delivery and the shortage that remains.

Live demo: https://shongjogbd.ponnobicihtra.com/

## Hackathon domain

SEU CS Spark 2026, Hackathon Preliminary, Domain C: SDG 17, Partnerships for the Goals. UN target 17.17: encourage and promote effective public, public-private and civil society partnerships.

## Problem

During a flood, cyclone or other crisis, government offices, NGOs, warehouses and field teams often work from separate lists. The same area can receive duplicate aid while another area is missed, and nobody can see one trusted figure for approved need, stock, delivered aid and the remaining shortage.

## Solution

SHONGJOG BD gives every partner one shared operational picture. A report is verified before it becomes an approved need. Stock is reserved only through an approved allocation, dispatch is tracked, and only a verified receipt counts as delivered. The remaining gap is always visible, so partners can coordinate instead of duplicating each other.

## Intended users

National and district command officers, union focal persons, field responders, NGO coordinators, warehouse and logistics officers, medical focal persons, volunteers, auditors and the public reporting an incident.

## Working features

- Public incident report with a tracking reference, plus report tracking
- Command center with active events, incidents, approved needs and organizations
- Needs and shortages, inventory lots, offers and allocations
- Allocation lifecycle: approve, dispatch, receive and verify delivery
- Organizations, tasks, feedback cases, facilities and public updates
- Role based sign in for admin, command, responder, NGO, warehouse, logistics, medical, auditor, focal and volunteer
- Bangladesh geography cascade: 8 divisions, 64 districts, 495 upazilas and 4,540 unions, with Bangla names and union search
- Leaflet map with OpenStreetMap, Bangla and English interface, offline incident draft sync, audit log, notifications and reports with CSV export

## Shortage rule

Remaining gap equals approved need minus verified delivered minus qualifying incoming, floored at zero. Pledges and reserved stock never reduce the gap. Dispatch counts as incoming. Only verified receipt counts as delivered.

## Demo accounts

Demo only accounts for judging. Change every password before any real use.

| Role | Email | Password |
| --- | --- | --- |
| Admin | admin@shongjog.org.bd | Admin@2026 |
| Command | command@shongjog.org.bd | Command@2026 |
| Responder | responder@shongjog.org.bd | Responder@2026 |
| NGO | ngo@shongjog.org.bd | Ngo@2026 |
| Warehouse | warehouse@shongjog.org.bd | Warehouse@2026 |
| Logistics | logistics@shongjog.org.bd | Logistics@2026 |
| Medical | medical@shongjog.org.bd | Medical@2026 |
| Auditor | auditor@shongjog.org.bd | Auditor@2026 |
| Focal | focal@shongjog.org.bd | Focal@2026 |
| Volunteer | volunteer@shongjog.org.bd | Volunteer@2026 |

## Run locally

Requirement: PHP 8.1 or newer with the mbstring and fileinfo extensions. No Composer package, Node runtime or database server is needed.

```bash
php -S localhost:8000
```

Then open http://localhost:8000 and sign in with a demo account above.

Tests:

```bash
php tests/run.php
```

## Deploy on cPanel

1. Extract the project into the subdomain root. Files must sit in the root itself: index.php beside app, assets and database. No extra folder.
2. Keep folder permission 755 and file permission 644. Only if the host blocks writing, set the database folder to 775. Never use 777.
3. Open the site. Done. No MySQL, no MongoDB, no database user or password, no phpMyAdmin import, no installer form and no config edit.

The database is one JSON file, database/data.json, written with file locking and atomic replace. database/seed.json is the restore copy: delete data.json and reload to restore the seed data. Backup means downloading data.json.

## Stack and dependencies

- Plain PHP 8.1 or newer, no framework, vanilla JavaScript and CSS
- JSON file database: database/data.json, through the JsonStore repository layer
- Leaflet 1.9.4 with OpenStreetMap tiles
- GSAP 3.12.5 for page animation
- Google Fonts: Inter, IBM Plex Mono, Hind Siliguri and Noto Sans Bengali
- No paid API, payment service or external database is used

## Data and limitations

- Geography is real reference data: 8 divisions, 64 districts, 495 upazilas and 4,540 unions. Source: nuhil/bangladesh-geocode on GitHub. BBS geocodes come through UN OCHA COD AB under CC BY IGO. Bangla names and the union list were collected from bangladesh.gov.bd sources. The repository licence is MIT.
- Operations records in database/data.json are seed data for judging, not verified live crisis records. Photographs are documentary archive images with credits in assets/images/CREDITS.md. They are not operation records.
- The JSON file database suits shared cPanel hosting and judging scale. A national production deployment should move the same repository layer to a database server for high concurrency.
- There is no live government, SMS, email or payment integration in this build. The map needs internet access for OpenStreetMap tiles.
- This platform does not replace government warnings or hotlines. In an emergency, call 999 first.

## Docs

- docs/ARCHITECTURE.md: layers, repository design, geography, offline sync and security shape
- docs/API.md: API v1 endpoints
- docs/ERD.md: collection model

## Third-party and AI disclosure

Third-party: Leaflet 1.9.4, OpenStreetMap tiles, GSAP 3.12.5, Google Fonts, geography data credited above and documentary photographs credited in assets/images/CREDITS.md.

Generative AI tools, including Claude, Gemini and ChatGPT, were used during the hackathon round for code assistance, debugging, documentation and Bangla code comments. The team chose the problem, domain, features and data model, tested the running application, and is responsible for the submitted work.

No real secret is in this repository: no .env file, no config/config.php, no uploaded evidence files and no API key. The demo passwords above are for judging only.
