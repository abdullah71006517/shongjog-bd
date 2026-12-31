# Collection model

The JSON database file database/data.json holds the collections below. Definitions live in app/Core/Collections.php and are mirrored in database/collections.json. First visit seeds every collection.

Documents carry an integer id, mirrored in _id. References store the integer id of the related document. Timestamps are UTC strings in Y-m-d H:i:s form and display in Asia/Dhaka. Quantities are numbers with a unit on every need, lot and offer. Status values are controlled in code.

## Collections

| Collection | Holds | Key indexes |
|---|---|---|
| organizations | Registered organizations and verification status | status with created_at |
| areas | Divisions, districts, upazilas and unions with ancestors, BBS code and coordinates | level with parent_id and name_en; bbs_code sparse |
| users | Accounts, role, organization link, MFA state | email unique; role with status |
| events | Crisis events | status with created_at; area_id |
| incidents | Public reports, verification state, private evidence name | reference unique; client_uuid unique sparse; event and area lookups |
| items | Relief item taxonomy | code unique; sector with name_en |
| needs | Assessed needs with quantity, priority and deadline | event, area and item with status |
| need_versions | Need revision history | need_id with version |
| warehouses | Organization warehouses | org_id with name |
| inventory_lots | Stock lots with available and reserved quantity, expiry and condition | item_id with org_id; quantity_available |
| offers | Pledges. Never counted in the gap | item_id with status |
| allocations | Allocation lifecycle from requested to verified delivered | need_id with status; idempotency_key unique sparse |
| delivery_receipts | Receipts, partial quantities and verification | allocation_id with status; idempotency_key unique sparse |
| tasks | Assigned field work with safety notes | assignee_id with status |
| notifications | Messages by user or role | user_id and role with id |
| feedback_cases | Feedback, complaints and safeguarding cases | reference unique; status with created_at |
| audit_events | Permanent record of critical actions | created_at; target type and id |
| facilities | Shelters and assistance points | status with area_id |
| public_updates | Approved public updates with issuer | status with created_at |
| login_attempts | Login throttling record | email with success and created_at |
| password_resets | Hashed reset tokens with expiry | token_hash; user_id |
| sync_records | Offline sync dedupe record | client_uuid unique |
| source_records | External source register | status |
| config_settings | Small settings such as freshness hours | setting_key unique |
| rate_limits | Per minute API counters | bucket with window_start unique |
| counters | Integer id sequences | one document per collection name |

## Relationships

Organizations hold users, warehouses, inventory lots and offers. Areas form the division to union hierarchy and link events, incidents, needs, facilities and tasks. Events hold incidents and needs. Items link needs, lots and offers. Needs hold versions and allocations. Lots feed allocations. Allocations hold delivery receipts. Users receive notifications and tasks, and act in audit events.

Operational collections start empty at install. Only areas, items, one freshness setting, the administrator account and one audit entry are created.
