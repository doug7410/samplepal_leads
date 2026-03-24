---
name: migrate-company
description: >-
  Migrates a company from the backup tables to the new Company → Territory → Office → Contact hierarchy.
  Use /migrate-company {name} to migrate a specific company, or /migrate-company with no args to pick one at random.
user_invocable: true
---

# Migrate Company from Backup

Migrates companies from the backup tables (`companies_backup`, `contacts_backup`) into the new `companies`, `territories`, `offices`, and `contacts` tables.

## Arguments

- `{name}` (optional) — The company name (or partial match) to migrate. If omitted, pick one unmigrated company at random.

## Workflow

### Step 1: Find the company in backup

Use the `database-query` MCP tool for all SQL queries.

If a name argument was provided, search for it:
```sql
SELECT cb.id, cb.company_name, cb.manufacturer, cb.city_or_region, cb.state, cb.website,
       COUNT(ctb.id) as contact_count
FROM companies_backup cb
LEFT JOIN contacts_backup ctb ON ctb.company_id = cb.id AND ctb.deleted_at IS NULL
WHERE cb.company_name ILIKE '%{name}%'
AND cb.deleted_at IS NULL
GROUP BY cb.id, cb.company_name, cb.manufacturer, cb.city_or_region, cb.state, cb.website
ORDER BY cb.company_name
```

If no name was provided, pick a random unmigrated company:
```sql
SELECT cb.id, cb.company_name, cb.manufacturer, cb.city_or_region, cb.state, cb.website,
       COUNT(ctb.id) as contact_count
FROM companies_backup cb
LEFT JOIN contacts_backup ctb ON ctb.company_id = cb.id AND ctb.deleted_at IS NULL
WHERE cb.deleted_at IS NULL
AND NOT EXISTS (
    SELECT 1 FROM territories t WHERE t.name = cb.company_name
)
GROUP BY cb.id, cb.company_name, cb.manufacturer, cb.city_or_region, cb.state, cb.website
ORDER BY RANDOM()
LIMIT 1
```

If multiple results are found, show them to the user and ask which one to migrate.

### Step 2: Check the company's website for territories and offices

Manufacturer's reps commonly operate under multiple brand names across geographic territories. A territory can have multiple physical offices. The best way to discover this is to check their website.

If the backup company has a `website` value, use the `WebFetch` tool to check for a territories/locations/connect page. Try these URLs in order (stop after the first one that returns useful content):
1. `{website}/connect/`
2. `{website}/territory/`
3. `{website}/locations/`
4. `{website}/about/`
5. `{website}/contact/`

When fetching, use a prompt like: "List all office locations, territories, or regional brands mentioned on this page. For each, include the name, city, and state if available."

**If the website lists multiple territories/offices/brands:**
- Present the findings to the user: "The website lists these territories/offices: {list}"
- Search the backup database for each territory name to find matches:
  ```sql
  SELECT cb.id, cb.company_name, cb.city_or_region, cb.state,
         COUNT(ctb.id) as contact_count
  FROM companies_backup cb
  LEFT JOIN contacts_backup ctb ON ctb.company_id = cb.id AND ctb.deleted_at IS NULL
  WHERE (cb.company_name ILIKE '%{territory_name}%' OR cb.company_name ILIKE '%{brand_name}%')
  AND cb.deleted_at IS NULL
  GROUP BY cb.id, cb.company_name, cb.city_or_region, cb.state
  ORDER BY cb.company_name
  ```
- Show the user which backup companies match the website territories
- Let the user confirm which ones to group together
- Determine whether backup entries represent **different territories** (different brand names) or **different offices under the same territory** (same brand, different locations)

**If the website doesn't list multiple territories, or has no website:**
Ask the user:
> "Does **{company_name}** ({city}, {state}) have other territories or brands that should be grouped under the same company?"

Give these options:
1. **No, this is the only territory** — proceed with a single-territory company
2. **Yes, let me search for related companies** — prompt the user for a search term, then query the backup and let them select matches. Repeat until done.
3. **Yes, I know which ones** — let the user list the names, search for each

Collect the full list of backup company IDs and determine how they map to territories and offices.

### Step 3: Determine Company and Territory names

#### Company name

**Single-territory company:** Use the backup company_name as the Company name.

**Multi-territory company:** Concatenate all territory names in alphabetical order, separated by ` - `. For example, if the territories are "SEA-TAC LIGHTING AND CONTROLS", "AMBIENT LIGHTING", "SOLUS INC", and "SEA-TAC LIGHTING AND CONTROLS ALASKA", the Company name would be:
`AMBIENT LIGHTING - SEA-TAC LIGHTING AND CONTROLS - SEA-TAC LIGHTING AND CONTROLS ALASKA - SOLUS INC`

Always use this pattern for multi-territory companies — do not ask the user for a custom name.

#### Territory names

Territory names should describe the **region**, not repeat the company/brand name (which is already on the Company). Ask the user what to name each territory.

Present a summary like:
> This company has **1 territory** with **2 offices**:
> - Office: Chicagoland (Itasca, IL)
> - Office: Central Illinois (Toluca, IL)
>
> What should the territory be named? (e.g., "Chicago")

For multi-territory companies, ask for each territory name. If the user doesn't have a preference, default to the primary city/region from the backup data.

### Step 4: Check if already migrated

Before creating anything, verify the company doesn't already exist:
```sql
SELECT id, name FROM companies WHERE name ILIKE '%{company_name}%'
```
Also check if any of the territories already exist:
```sql
SELECT id, name FROM territories WHERE name IN ('{territory_name_1}', '{territory_name_2}', ...)
```
If the company or territories exist, ask the user how to proceed (skip, add to existing, etc.).

### Step 5: Create the Company, Territories, and Offices

Use the `tinker` MCP tool to create records.

Create the Company:
```php
$company = \App\Models\Company::create(['name' => '{company_name}']);
```

For each backup company in the group, read all fields from the backup row:
```sql
SELECT * FROM companies_backup WHERE id = {backup_id}
```

Create a Territory (using the user-provided territory name from Step 3):
```php
$territory = \App\Models\Territory::create([
    'company_id' => $company->id,
    'name' => '{territory_name}',  // from Step 3, e.g. "Chicago" — NOT the backup company_name
    'manufacturer' => '{backup.manufacturer}' ?: '',
    'website' => '{backup.website}',
    'website_status' => '{backup.website_status}',
    'website_checked_at' => '{backup.website_checked_at}',
]);
```

Create an Office under the territory (with the location/address fields):
```php
$office = \App\Models\Office::create([
    'territory_id' => $territory->id,
    'name' => null,  // or a descriptive name if known from the website (e.g., "Chicagoland", "Central Illinois Office")
    'phone' => '{backup.company_phone}',
    'address_line_1' => '{backup.address_line_1}',
    'address_line_2' => '{backup.address_line_2}',
    'city_or_region' => '{backup.city_or_region}',
    'state' => '{backup.state}',
    'zip_code' => '{backup.zip_code}',
    'country' => '{backup.country}',
    'email' => '{backup.email}',
    'contact_name' => '{backup.contact_name}',
    'contact_phone' => '{backup.contact_phone}',
    'contact_email' => '{backup.contact_email}',
]);
```

**Note:** If the website showed that a territory has multiple offices (e.g., KSA Lighting has "Chicagoland" and "Central Illinois Office"), but the backup only has one row for that territory, still create both offices — one from the backup data and one with whatever address info was on the website. Use the office `name` field to label them (e.g., "Chicagoland", "Central Illinois Office").

### Step 6: Migrate contacts

For each office, get its contacts from the backup (using the backup company_id that corresponds to the territory):
```sql
SELECT id, first_name, last_name, email, email_source, cell_phone, office_phone,
       job_title, job_title_category, has_been_contacted, has_unsubscribed,
       unsubscribed_at, deal_status, notes, relevance_score, is_enrichment_unusable
FROM contacts_backup
WHERE company_id = {backup_company_id}
AND deleted_at IS NULL
```

Create all contacts in a single tinker call for efficiency:
```php
$officeId = {office_id};
$contacts = [ /* array of contact data from query */ ];
foreach ($contacts as $c) {
    \App\Models\Contact::create(array_merge($c, ['office_id' => $officeId]));
}
return count($contacts);
```

**Note:** If there are multiple offices under a territory but all contacts came from a single backup row, assign all contacts to the primary office (the one from the backup data). The `/enrich-company` skill can later redistribute contacts to the correct offices.

### Step 7: Verify and report

After migration, query the new tables to verify:
```sql
SELECT c.name as company, t.name as territory, o.name as office, o.city_or_region, o.state, COUNT(ct.id) as contacts
FROM companies c
JOIN territories t ON t.company_id = c.id
JOIN offices o ON o.territory_id = t.id
LEFT JOIN contacts ct ON ct.office_id = o.id
WHERE c.id = {new_company_id}
GROUP BY c.name, t.name, o.name, o.city_or_region, o.state
```

Report to the user:
- Company name created
- Number of territories created
- Number of offices created per territory
- Number of contacts migrated per office
- Total contacts migrated

Then ask: **"Want to run `/enrich-company {id}` to scrape the website for additional contacts?"**

## Important Notes

- Only migrate contacts where `deleted_at IS NULL` in the backup
- Only migrate companies where `deleted_at IS NULL` in the backup
- The `manufacturer` column on territories is NOT NULL — default to empty string if null in backup
- Map `company_name` → `name` when creating territories
- Map `company_phone` → `phone` when creating offices
- Address fields (`address_line_1`, `city_or_region`, `state`, etc.) go on the **office**, not the territory
- The `deal_status` column defaults to 'none' — preserve the original value from backup
- Contacts belong to **offices** (via `office_id`), not territories
- Each backup company row creates one territory with one office (at minimum)
- Do NOT migrate campaign associations — those will be handled separately
