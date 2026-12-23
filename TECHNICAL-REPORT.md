# Technical report — TaskFlow

TaskFlow is a single-user task management web application developed with PHP, MySQL, HTML5, CSS and vanilla JavaScript.
The project deliberately avoids PHP and JavaScript frameworks, as required by the assignment.
The backend connects to MySQL through PDO and uses native prepared statements for database operations.
The code is organized into interface, API actions, entity classes, configuration and shared helper files.
Object-oriented PHP classes are provided for Task, Category, Priority, Status and Tag.
The relational database contains lookup tables for categories, priorities, statuses and tags.
The `tasks` table references one category, one priority and one status through foreign keys.
The many-to-many relationship between tasks and tags is implemented with the junction table `task_tags`.
The application supports task creation, reading, editing, deletion, archiving and restoration.
Users can update task statuses directly from the task summary table.
Search, filtering by status/category/priority/date and sorting are performed by PHP and SQL, not client-side filtering.
Dashboard totals, overdue/upcoming counts, completion rate and grouped statistics are calculated in MySQL.
Chart.js displays the PHP-generated statistics for status, priority and category.
CSV exports are generated on the server and respect the selected filters.
Security measures include prepared statements, server-side validation, CSRF tokens, secure session cookies and HTML escaping.
The responsive interface uses CSS Grid and Flexbox and includes accessible labels and table captions.
The SQL installation script and README document database setup, local execution, testing and remote deployment.
