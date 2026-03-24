---
name: categorize-contacts
description: >-
  Assigns internal job_title_category to contacts based on their raw job_title.
  Use /categorize-contacts {company_id} to categorize all uncategorized contacts for a company,
  or /categorize-contacts with no args to process all uncategorized contacts.
user_invocable: true
---

# Categorize Contacts

Analyzes each contact's raw `job_title` (the exact title from the company website) and assigns an internal `job_title_category` used for campaign targeting. This is the second step after `/enrich-company` populates contacts with raw titles.

## Arguments

- `{company_id}` (optional) — A company ID to scope the categorization. If omitted, processes all uncategorized contacts.

## Categories

The valid `job_title_category` values are:

| Category | Description | Example Job Titles |
|---|---|---|
| `Principal` | Owners, presidents, partners, VPs, directors, general managers — decision makers | Owner, Principal, President, VP of Sales, General Manager, Co-Owner, Director of Sales |
| `Sales` | Sales reps, account managers, specification sales, business development | Specification Sales, Distributor/Contractor Sales, Account Manager, Sales Representative, Sales Engineer, Business Development Manager |
| `Operations` | Operations, customer service, warehouse, quotations, controllers, admin, finance | Operations Manager, Controller, Customer Service Manager, Warehouse Manager, Quotations Specialist, Office Manager, Administrative Assistant |
| `Project Manager` | Project managers, project coordinators, project support | Project Manager, Project Coordinator, Project Management Manager, Project Support Coordinator |
| `Other` | Anything that doesn't fit the above — marketing, IT, design, controls, technical | Marketing Director, Controls Manager, Controls Specialist, Applications Specialist, Video Content Coordinator, Technical Support |

## Classification Rules

Apply these rules in order:

1. **Principal** — title contains any of: `owner`, `principal`, `president`, `partner`, `vp`, `vice president`, `director` (when paired with sales/operations/business), `general manager`, `ceo`, `coo`, `cfo`
   - Exception: "Marketing Director", "Director of Quotations" → categorize by their domain (Other, Operations respectively)
   - "Director of Sales" → Principal (they direct the sales org)
   - "Sales Director" → Principal

2. **Sales** — title contains any of: `sales`, `account manager`, `account executive`, `business development`, `bdr`, `sdr`
   - Exception: if already matched as Principal (e.g., "VP of Sales" → Principal, not Sales)

3. **Project Manager** — title contains any of: `project manager`, `project coordinator`, `project support`, `project management`

4. **Operations** — title contains any of: `operations`, `customer service`, `warehouse`, `quotation`, `controller`, `office manager`, `admin`, `accounting`, `finance`, `ar/`, `accounts receivable`, `commission`, `logistics`

5. **Other** — everything else: marketing, controls, applications, technical, design, IT, video, content, engineering

## Workflow

### Step 1: Load uncategorized contacts

Use the `database-query` MCP tool:

If `{company_id}` is provided:
```sql
SELECT ct.id, ct.first_name, ct.last_name, ct.job_title, ct.job_title_category,
       t.name as territory_name
FROM contacts ct
JOIN territories t ON t.id = ct.territory_id
WHERE t.company_id = {company_id}
AND ct.deleted_at IS NULL
AND ct.job_title IS NOT NULL
AND ct.job_title != ''
AND ct.job_title_category IS NULL
ORDER BY t.name, ct.last_name
```

If no `{company_id}`:
```sql
SELECT ct.id, ct.first_name, ct.last_name, ct.job_title, ct.job_title_category,
       t.name as territory_name, c.name as company_name
FROM contacts ct
JOIN territories t ON t.id = ct.territory_id
JOIN companies c ON c.id = t.company_id
WHERE ct.deleted_at IS NULL
AND ct.job_title IS NOT NULL
AND ct.job_title != ''
AND ct.job_title_category IS NULL
ORDER BY c.name, t.name, ct.last_name
```

If no uncategorized contacts are found, tell the user and stop.

### Step 2: Classify each contact

Apply the classification rules to each contact's `job_title`. Build a table showing the proposed categorization:

| Contact | Territory | Job Title | Proposed Category |
|---|---|---|---|
| John Borrelli | SEA-TAC LIGHTING | Principal | Principal |
| Evan Frobe | AMBIENT LIGHTING | Distributor/Contractor Sales | Sales |
| Jaden Sawyer | SEA-TAC LIGHTING | Controls Manager | Other |

### Step 3: Present to user for review

Show the full categorization table to the user. Group by category so they can easily review:

**Principal (N contacts):**
- list...

**Sales (N contacts):**
- list...

**Operations (N contacts):**
- list...

**Project Manager (N contacts):**
- list...

**Other (N contacts):**
- list...

Ask the user to confirm or request changes. If they want to change any categorizations, update accordingly.

### Step 4: Apply categories

After user confirmation, use the `tinker` MCP tool to update all contacts in a single call:

```php
$updates = [
    // [contact_id, category, reasoning]
    [1, 'Principal', 'Title "Owner" matches Principal rule: contains "owner"'],
    [2, 'Sales', 'Title "Specification Sales" matches Sales rule: contains "sales"'],
    // ...
];

$count = 0;
foreach ($updates as [$id, $category, $reasoning]) {
    $contact = \App\Models\Contact::find($id);
    $oldCategory = $contact->job_title_category;
    $contact->update(['job_title_category' => $category]);
    \App\Models\ContactCategorization::create([
        'contact_id' => $id,
        'source' => 'ai',
        'old_category' => $oldCategory,
        'new_category' => $category,
        'reasoning' => $reasoning,
    ]);
    $count++;
}
return $count;
```

The reasoning should explain which classification rule matched. For example:
- `Title "Principal" directly matches Principal category`
- `Title contains "Sales" — Specification Sales is a sales role`
- `Title contains "Project Management" — Customer Experience / Project Management`
- `Title "Controls Assistant" — controls/technical role, categorized as Other`

### Step 5: Report

Show summary:
- Total contacts categorized
- Breakdown by category
- Note any contacts that were skipped (no job title, already categorized, etc.)

## Important Notes

- Never overwrite an existing `job_title_category` unless the user explicitly asks to re-categorize
- The `job_title` field should NOT be modified by this skill — it stays as the exact title from the website
- The valid enum values for `job_title_category` are: `Principal`, `Sales`, `Operations`, `Project Manager`, `Other`
- When in doubt about a classification, show it to the user and ask
- Some contacts may have ambiguous titles (e.g., "Sales & Operations Manager") — default to the higher-priority category from the rules, but flag it for the user
