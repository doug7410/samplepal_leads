---
name: enrich-company
description: >-
  Scrapes a company's website to find all employees across all territories and adds them as contacts.
  Use /enrich-company {id} where id is the company ID from the companies table.
user_invocable: true
---

# Enrich Company

Scrapes the company's territory websites to discover ALL employees and adds them as contacts. This is a data collection step — it captures every person with their exact job title from the website. It does NOT assign internal job categories (`job_title_category`) — that's done separately by `/categorize-contacts`.

## Arguments

- `{id}` (required) — The company ID from the `companies` table.

## Workflow

### Step 1: Load the company, territories, and offices

Use the `database-query` MCP tool:
```sql
SELECT c.id as company_id, c.name as company_name,
       t.id as territory_id, t.name as territory_name, t.website,
       o.id as office_id, o.name as office_name, o.city_or_region, o.state
FROM companies c
JOIN territories t ON t.company_id = c.id
JOIN offices o ON o.territory_id = t.id
WHERE c.id = {id}
AND t.deleted_at IS NULL
AND o.deleted_at IS NULL
ORDER BY t.name, o.name
```

If no company found, tell the user and stop.

Show the company and its territories to the user before proceeding.

### Step 2: Load existing contacts

Get all current contacts for this company so we can avoid duplicates:
```sql
SELECT ct.first_name, ct.last_name, ct.email, ct.office_id, o.name as office_name, t.name as territory_name
FROM contacts ct
JOIN offices o ON o.id = ct.office_id
JOIN territories t ON t.id = o.territory_id
WHERE t.company_id = {id}
AND ct.deleted_at IS NULL
ORDER BY t.name, o.name, ct.last_name
```

Report how many contacts already exist.

### Step 3: Scrape each territory's website for employees

For each territory that has a website, use `WebFetch` to find the staff/team page. Try these URLs in order (stop after the first one that returns employee data):
1. `{website}/company/`
2. `{website}/team/`
3. `{website}/about/`
4. `{website}/staff/`
5. `{website}/contact/`
6. `{website}/connect/`

Use a prompt like: "List every person/employee mentioned on this page. For each person, include their exact full name and their exact job title as shown on the page. Also include their phone number and email if listed."

**Important:** Capture the **exact job title** as displayed on the website. Do not normalize, simplify, or categorize it. For example:
- "Distributor/Contractor Sales Representative" — keep it exactly like that
- "Director of Quotations (Oregon), Roadway, Controls & Project Administration" — keep it exactly like that
- "Quotations Specialist – Design Build & Discretionary" — keep it exactly like that

### Step 4: Match employees to offices

The website may list employees under specific office/location headings (e.g., "Chicagoland", "Central Illinois Office"). Match each employee to the correct office based on:
1. The office/location heading they appear under on the website
2. The office's city/state in the database
3. Their phone number area code matching an office's phone

If an employee can't be matched to a specific office (e.g., principals who span the whole org), assign them to the primary/headquarters office or ask the user.

### Step 5: Identify new contacts vs existing

Compare the scraped employees against the existing contacts from Step 2. Match by:
1. First name + last name (case-insensitive)
2. Email address if available

Categorize each scraped employee as:
- **New** — not in the database, needs to be created
- **Existing (unchanged)** — already in the database with same info
- **Existing (updated)** — in the database but job title, phone, or email differs from the website

Present a summary to the user:
- List of new contacts to add (with territory, name, job title)
- List of existing contacts with changes (show old vs new values)
- List of existing contacts that are unchanged (just a count)

Ask the user to confirm before proceeding.

### Step 6: Create new contacts and update existing ones

Use the `tinker` MCP tool.

For **new contacts**, create them with:
```php
\App\Models\Contact::create([
    'office_id' => {office_id},
    'first_name' => '{first_name}',
    'last_name' => '{last_name}',
    'email' => '{email}',           // null if not found
    'email_source' => 'website',
    'cell_phone' => '{phone}',      // null if not found
    'job_title' => '{exact_title}', // EXACT title from website
    'job_title_category' => null,   // Left null — assigned by /categorize-contacts
    'deal_status' => 'none',
    'is_enrichment_unusable' => false,
]);
```

For **existing contacts with updates**, update only the changed fields:
```php
$contact = \App\Models\Contact::find({id});
$contact->update([
    'job_title' => '{new_exact_title}',  // if changed
    'cell_phone' => '{new_phone}',       // if changed
    'email' => '{new_email}',            // if changed
]);
```

### Step 7: Try to guess emails for contacts without them

If any new contacts don't have an email from the website, try to guess it based on the email pattern of other contacts in the same territory/office. Common patterns:
- `first_initial + last_name @ domain` (e.g., jborrelli@seataclighting.com)
- `first_name + last_name @ domain` (e.g., johnborrelli@seataclighting.com)
- `first_name.last_name @ domain`

Look at existing contacts' emails to determine the pattern for that territory's domain. If a pattern is clear, suggest the guessed emails to the user for confirmation. Set `email_source` to `'guessed'` for these.

### Step 8: Report

Show the final results:
- Total employees found on website
- New contacts created (list with name, territory, job title)
- Existing contacts updated (list with what changed)
- Contacts with emails vs without
Then ask: **"Want to run `/categorize-contacts {company_id}` to assign job categories to the new contacts?"**

## Important Notes

- `job_title` should contain the EXACT title from the website — never normalize it
- `job_title_category` should be set to `null` for all new contacts — the categorization skill handles this
- `email_source` should be `'website'` for emails found on the site, `'guessed'` for pattern-based guesses
- Some websites may have a downloadable PDF directory — if found, mention it to the user but don't try to parse it (PDFs often fail)
- If a territory has no website, skip it and note it in the report
- Do NOT delete contacts that are in the database but not on the website — they may have left the company but we want to keep the record
