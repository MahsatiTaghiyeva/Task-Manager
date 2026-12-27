# TaskFlow — PHP & MySQL Task Manager

A single-user task management application built manually with PHP 8+, MySQL 8+, PDO, HTML5, CSS, vanilla JavaScript and Chart.js. No PHP or JavaScript framework is used.
[AlwaysData Link](https://maviemahsati.alwaysdata.net/)

## Features
- Create, read, update, delete and archive/restore tasks.
- Task fields: title, description, due date, priority, status and category.
- Many-to-many task/tag relationship.
- Dashboard totals, status counts, overdue and upcoming tasks, completion rate.
- SQL-backed search, status/category/priority/date filters and sorting.
- Direct status updates from the task table.
- Chart.js charts for status, priority and category.
- CSV export with the current filters.
- OOP entity/repository classes, server-side validation, PDO prepared statements, CSRF token and secure session cookie settings.
- Responsive layout and accessible labels/table caption.

## Requirements
- PHP 8.1+ (8.2+ recommended), extensions `pdo_mysql`, `mbstring`.
- MySQL 8.0+ or compatible MariaDB.
- Apache/Nginx or PHP development server.
- Internet access for Google Fonts and Chart.js CDN (or download and self-host these assets).

## Installation (Ubuntu)
1. Install PHP and MySQL if they are not installed:
   ```bash
   sudo apt update
   sudo apt install php php-mysql php-mbstring mysql-server
   ```
2. Create the database and tables:
   ```bash
   cd Task-Manager-Complete
   mysql -u root -p < database/todo-list.sql
   ```
   The SQL script creates `task_manager`, all lookup tables, `tasks` and `task_tags`. **Warning:** it drops and recreates these tables. Back up any existing data first.
3. Configure database credentials. Defaults are `127.0.0.1`, database `task_manager`, user `root`, empty password. Prefer environment variables:
   ```bash
   export DB_HOST=127.0.0.1
   export DB_PORT=3306
   export DB_NAME=task_manager
   export DB_USER=your_mysql_user
   export DB_PASS='your_password'
   ```
   For a persistent server, configure these in the hosting environment, not in a public file.
4. Start the local PHP server:
   ```bash
   php -S localhost:8000
   ```
5. Open `http://localhost:8000`.

## Database model
- `tasks` references one category, priority and status (many-to-one from tasks to each lookup table).
- `tasks` and `tags` are many-to-many through `task_tags`.
- Foreign keys maintain referential integrity; deleting a task cascades to its task-tag links.

## Security notes
- All changing API routes require POST and a session CSRF token.
- PDO uses native prepared statements; dynamic sort columns are selected from a strict allow-list.
- Server-side validation checks required values, lengths, dates and lookup IDs.
- The frontend escapes untrusted values before rendering HTML.
- PHP errors are logged; generic messages are returned to the browser.
- On production, disable `display_errors`, enable HTTPS, set strong DB credentials and restrict database privileges.

## Deployment (Alwaysdata or similar)
1. Create a PHP site and a MySQL database on the hosting provider.
2. Upload the project contents to the site's document root.
3. Import `database/todo-list.sql` into the remote database.
4. Set `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, and `DB_PORT` using the provider's environment/configuration interface.
5. Ensure the web root points to this project folder and PHP can read the files.
6. Open the public URL and test create/edit/status/filter/export on the remote database.
7. Keep a backup of the SQL database and do not upload local credentials.

## Testing checklist
- [ ] Import SQL without errors.
- [ ] Create task with and without due date.
- [ ] Add multiple tags to one task.
- [ ] Edit task and change its tags.
- [ ] Update status directly from the table.
- [ ] Search title and description.
- [ ] Filter by each lookup and date range.
- [ ] Test each sorting mode.
- [ ] Archive and restore tasks.
- [ ] Delete a task and verify its task-tag links are removed.
- [ ] Verify all charts and summary counts.
- [ ] Export filtered tasks to CSV.
- [ ] Test on narrow/mobile screen.
- [ ] Test on remote HTTPS hosting.

## Project structure
```
actions/       JSON endpoints and CSV export
assets/css/    responsive stylesheet
assets/js/     frontend behavior and Chart.js
classes/       Task, Category, Priority, Status, Tag
config/        PDO database connection
database/      full MySQL schema and seed data
includes/      bootstrap, session and validation helpers
tests/         manual test plan
index.php      dashboard
```
