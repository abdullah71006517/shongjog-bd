# Architecture

Plain PHP 8.1 or newer. No framework. Vanilla JavaScript. Leaflet for the map. a JSON file database (database/data.json) with file locking and atomic replace.

## Layers

Controllers in app/Controllers handle web pages and API v1. Services in app/Services hold business rules: gap calculation, allocation lifecycle, suggestions, audit, uploads and TOTP. Policies in app/Policies hold role and scope rules. Validators in app/Validators check every input. Views in app/Views render the editorial frontend. Signed out visitors see a public masthead with no sidebar. Signed in users see the operations sidebar.

## Document repository

All data access goes through the Store contract in app/Repositories/Store.php.

JsonStore is the production implementation. It wraps InMemoryStore, persists every write to database/data.json under a file lock with atomic replace, and seeds geography, items and the demo admin on first visit. Sequence values live in the counters collection.

InMemoryStore mirrors the same semantics for tests and local verification. Shipped configuration always selects JsonStore.

Filters are associative arrays with equality or operators such as $in, $gte and $or. Related names are resolved in PHP from small lookup sets, so no page scans the full union list.

## Allocation safety

Approval reserves stock through one guarded atomic update on the stock lot. The guard requires available quantity to cover the allocation. Two approvals racing for one lot cannot both reserve. Multi document work runs inside the JsonStore file lock, and a failed transaction rolls back without writing partial data to database/data.json.

## Geography

database/geography.json bundles the reference set: 8 divisions, 64 districts, 495 upazilas, 4,540 unions. Source: nuhil/bangladesh-geocode. BBS geocodes through UN OCHA COD AB under CC BY IGO. Bangla names and the union list from bangladesh.gov.bd sources. Repository licence MIT.

The seed data holds one area document per division, district, upazila and union into the areas collection, with ancestor names, BBS code and coordinates stored on each document. Area ids encode the level: division 1000000 plus source id, district 2000000 plus source id, upazila 3000000 plus source id, union 4000000 plus source id.

Forms use a cascading picker backed by geography endpoints, plus union search. The browser never receives all 4,540 unions at once. Public map coordinates are rounded to two decimal places and public incident detail is withheld.

Note on counts: the source snapshot also lists two newer upazilas without BBS codes and one added union. This bundle follows the BBS coded hierarchy counts of 495 upazilas and 4,540 unions. Unions under the newer upazilas remain under Thakurgaon Sadar in this bundle.

## Offline

The service worker caches the shell. Incident drafts queue in IndexedDB with a client_uuid and sync through the API. The server dedupes by client_uuid, so a retry never creates a second report.

## Security shape

Passwords use password_hash. Login attempts are throttled. TOTP MFA is available. Password reset tokens are stored hashed. Forms carry CSRF tokens. Evidence uploads stay in storage/private and are served only to authorized roles.
