# API v1

Base path: /api/v1 on the site root. Success shape: success true, message, data. Failure shape: success false, message, error_code, fields.

State changing requests need the session cookie plus the X-CSRF-Token header. The token is rendered into every page as window.SHONGJOG.csrf. Rate limits apply per address per minute and are stored in database/data.json.

| Method | Endpoint | Access | Purpose |
|---|---|---|---|
| GET | /api/v1/health | Public | Service health, database ping and geography counts |
| GET | /api/v1/events | Public | Crisis events |
| GET | /api/v1/map-summary | Public summary, fuller detail when signed in | Areas, incidents and facilities for the map |
| GET | /api/v1/shortages | Public | Approved, delivered, incoming and gap per approved need |
| GET | /api/v1/ledger | Public | Home aid ledger figures: approvedNeed, verifiedDelivered, qualifyingIncoming, pledged, gap, unit, approvedNeeds, item, area, updatedAt, source. Honest zero when no approved need exists |
| GET | /api/v1/recommendations | Signed in | Rules based suggestions with reasons. Human approval required |
| GET | /api/v1/geography/counts | Public | Division, district, upazila and union counts with source credit |
| GET | /api/v1/geography/children | Public | Picker children. No parent_id returns divisions. A parent_id returns its districts, upazilas or unions |
| GET | /api/v1/geography/search | Public | Union search by English name, Bangla name or BBS code. Query parameter q, at most 20 results |
| POST | /api/v1/incidents | Public with CSRF, rate limited | Submit an unverified incident. Returns reference and tracking code |
| POST | /api/v1/sync | CSRF | Offline queue sync, deduped by client_uuid |
| POST | /api/v1/allocations | Command, NGO or warehouse role | Create an allocation request. Send idempotency_key to make retries safe |

Area payloads carry id, level, name, name_bn, bbs_code, path, lat and lng. Public map coordinates are rounded to two decimal places.

Errors never include stack traces, file paths or credentials. List endpoints cap results in this release. Add cursor pagination before national scale volumes.

The home aid ledger renders server figures first, caches them in localStorage under shongjog.ledger.v1, then fetches /api/v1/ledger, replaces the figures and recaches them. A failed fetch keeps the cached figures on screen with a status line.
