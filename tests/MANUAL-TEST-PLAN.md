# Manual functional test plan

| ID | Test | Expected result |
|---|---|---|
| T01 | Open dashboard after importing SQL | Lookup options load; empty state is shown |
| T02 | Submit an empty task title | Server rejects request with validation message |
| T03 | Create task with title, category, priority and status | Task is saved and appears in table |
| T04 | Create task with two tags | Both tags are shown; `task_tags` has two links |
| T05 | Edit title, due date and tags | Task is updated; old tag links are replaced |
| T06 | Change status in table | Database status changes and counts/charts refresh |
| T07 | Search for a word in title | Only matching tasks appear |
| T08 | Search for a word in description | Matching tasks appear |
| T09 | Filter by status/category/priority | SQL returns matching records |
| T10 | Set due date range | Only tasks in range appear |
| T11 | Sort by due date/priority/title | Rows follow selected sort order |
| T12 | Archive a task | It disappears from active list |
| T13 | Show archived and restore task | Archived task appears and can be restored |
| T14 | Delete a task | Task is removed; linked `task_tags` rows cascade |
| T15 | Review dashboard charts | Counts match grouped database queries |
| T16 | Export CSV with filters | Download contains only matching rows |
| T17 | Submit a POST without CSRF header | Server rejects request with HTTP 419 |
| T18 | Resize browser to mobile width | Navigation, forms, table and charts remain usable |
