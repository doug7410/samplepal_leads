# Application Overview
## Data Quality block
- The top right says 76.1% - What does this mean? Maybe needs an explanation underneath
- Samples missing images
	- She ask, Can I run a report on this?
### Key Ratios block
- Delete it
### Active Users block
- Shows 37.5% activity rate
	- She ask "How is this determined?"
### Export CSV Button
	- Useless for this report
### Locations & Customer Metrics block
- Total Locations should say Total Offices
### Total Customers block
- Remove

# Sample Status Dashboard
- Should be called "Checked Out Samples"
- need to remove column "durration_text". I think this is only on the CSV
# Sample Activity
- delete useage_category
- last_checked_out_in_range should just be date. Also all dates should just be the day, no hour , minute , second or timezone on the report. This applies to all reports
# User Activity
- last_login should be "date"
- activity_level - I see High Activity, Inactive, etc -  what are the parameters. This might need a tool tip or something. 
# Sample Inventory
- remove active_percentage
# Customer Management
- the report seems to be showing all customers. I want it to filter to only customers that have had engagement within the last 30 days
- move sales_rep after unique_samples
- delete unique_manufacturers and favorite_sample
- last_activity needs to show only date, no H:I:s
- delete engagement_status and customer_lifetime_days
# New report - does not exist yet
We need a report that shows which customers have been shows samples from a given manufacturer. The ides is if a manufacturer is in town, the agency can easily tell the manufacturer what has been going on with their samples. I'm not sure what to name this one yet