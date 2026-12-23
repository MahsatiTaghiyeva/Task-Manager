<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'TaskFlow | Personal Task Manager';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="TaskFlow personal task manager dashboard">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script defer src="assets/js/app.js"></script>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="index.php"><span class="brand-mark">✓</span> task<span class="brand-light">flow</span></a>
        <p class="sidebar-label">WORKSPACE</p>
        <nav class="side-nav" aria-label="Main navigation">
            <a class="nav-link active" href="#overview">▦ <span>Overview</span></a>
            <a class="nav-link" href="#tasks">☷ <span>My tasks</span></a>
            <a class="nav-link" href="#task-form">＋ <span>Create task</span></a>
            <a class="nav-link" href="#reports">▥ <span>Reports</span></a>
        </nav>
        <div class="sidebar-note"><strong>One step at a time.</strong><p>Small progress each day adds up to big results.</p></div>
        <div class="sidebar-footer"><span class="avatar">T</span><span><strong>My workspace</strong><small>Personal task manager</small></span></div>
    </aside>

    <main class="main-content" id="main">
        <header class="topbar">
            <div><p class="eyebrow">PERSONAL WORKSPACE</p><p id="todayLabel">Your day, organized.</p></div>
            <a class="topbar-action" href="#task-form">＋ New task</a>
        </header>

        <section class="welcome-section" id="overview">
            <div><p class="eyebrow">YOUR TASK OVERVIEW</p><h1>Make today <span>count.</span></h1>
            <p class="welcome-copy">Keep your priorities clear and move forward with confidence.</p></div>
            <div class="welcome-decoration" aria-hidden="true"><span>✓</span></div>
        </section>

        <section class="stats-grid" aria-label="Task statistics">
            <article class="stat-card"><span class="stat-caption">ALL ACTIVE TASKS</span><strong id="totalCount">0</strong><small>In your workspace</small></article>
            <article class="stat-card"><span class="stat-caption">PENDING</span><strong id="pendingCount">0</strong><small>Waiting to get started</small></article>
            <article class="stat-card"><span class="stat-caption">IN PROGRESS</span><strong id="progressCount">0</strong><small>Currently underway</small></article>
            <article class="stat-card"><span class="stat-caption">COMPLETED</span><strong id="completedCount">0</strong><small>You made it happen</small></article>
            <article class="stat-card stat-alert"><span class="stat-caption">OVERDUE</span><strong id="overdueCount">0</strong><small>Need your attention</small></article>
        </section>

        <section class="content-grid">
            <section class="panel task-panel" id="tasks">
                <div class="section-heading"><div><p class="eyebrow">STAY ON TOP OF IT</p><h2>Your tasks</h2></div><span id="visibleTaskCount">0 tasks</span></div>
                <div class="toolbar">
                    <label class="search-box">⌕ <span class="visually-hidden">Search tasks</span><input type="search" id="searchInput" placeholder="Search title or description"></label>
                    <select id="statusFilter" aria-label="Filter by status"><option value="">All statuses</option></select>
                    <select id="categoryFilter" aria-label="Filter by category"><option value="">All categories</option></select>
                    <select id="priorityFilter" aria-label="Filter by priority"><option value="">All priorities</option></select>
                    <select id="sortFilter" aria-label="Sort tasks">
                        <option value="created_desc">Newest first</option><option value="created_asc">Oldest first</option>
                        <option value="due_asc">Due date (earliest)</option><option value="due_desc">Due date (latest)</option>
                        <option value="priority_desc">Priority (highest)</option><option value="title_asc">Title (A–Z)</option>
                    </select>
                </div>
                <div class="toolbar second-toolbar">
                    <label>Due from <input type="date" id="dateFrom"></label>
                    <label>Due to <input type="date" id="dateTo"></label>
                    <label class="check-label"><input type="checkbox" id="showArchived"> Show archived</label>
                    <button class="secondary-button" id="clearFilters" type="button">Clear filters</button>
                    <a class="secondary-button" id="exportLink" href="actions/export-csv.php">Export CSV</a>
                </div>
                <div class="table-wrap">
                    <table>
                        <caption class="visually-hidden">Tasks with due date, priority, status, category and actions</caption>
                        <thead><tr><th>Task</th><th>Due date</th><th>Priority</th><th>Status</th><th>Category</th><th>Actions</th></tr></thead>
                        <tbody id="taskTableBody"><tr><td colspan="6" class="empty-cell">Loading tasks…</td></tr></tbody>
                    </table>
                </div>
                <p class="table-hint">Update a task's status directly in the table, or edit, archive and delete it.</p>
            </section>

            <aside class="panel form-panel" id="task-form">
                <div class="section-heading"><div><p class="eyebrow">ADD SOMETHING NEW</p><h2 id="formHeading">Create a task</h2></div><span class="plus-icon">＋</span></div>
                <form id="taskForm">
                    <label class="field">Task title <span>*</span><input id="title" maxlength="100" required placeholder="e.g. Finish project report"></label>
                    <label class="field">Description<textarea id="description" rows="3" maxlength="1000" placeholder="Add a few details…"></textarea></label>
                    <div class="field-row">
                        <label class="field">Due date<input id="dueDate" type="date"></label>
                        <label class="field">Priority <span>*</span><select id="priority" required><option value="">Choose</option></select></label>
                    </div>
                    <div class="field-row">
                        <label class="field">Status <span>*</span><select id="status" required><option value="">Choose</option></select></label>
                        <label class="field">Category <span>*</span><select id="category" required><option value="">Choose</option></select></label>
                    </div>
                    <label class="field">Tags <select id="tags" multiple size="5" aria-describedby="tagsHelp"></select><small id="tagsHelp">Use Ctrl (Linux/Windows) or Command (Mac) to select multiple tags.</small></label>
                    <div class="form-actions"><button class="primary-button" id="submitTask" type="submit">＋ Add task</button><button class="text-button" id="cancelEdit" type="button" hidden>Cancel edit</button><button class="text-button" type="reset">Clear</button></div>
                    <p class="form-message" id="formMessage" role="status" aria-live="polite"></p>
                </form>
            </aside>
        </section>

        <section class="reports-grid" id="reports">
            <article class="panel report-card"><div class="section-heading"><div><p class="eyebrow">REPORTING</p><h2>Tasks by status</h2></div></div><canvas id="statusChart" aria-label="Tasks by status chart"></canvas></article>
            <article class="panel report-card"><div class="section-heading"><div><p class="eyebrow">REPORTING</p><h2>Tasks by priority</h2></div></div><canvas id="priorityChart" aria-label="Tasks by priority chart"></canvas></article>
            <article class="panel report-card"><div class="section-heading"><div><p class="eyebrow">REPORTING</p><h2>Tasks by category</h2></div></div><canvas id="categoryChart" aria-label="Tasks by category chart"></canvas></article>
            <article class="panel report-card progress-card"><p class="eyebrow">COMPLETION PROGRESS</p><strong id="completionRate">0%</strong><p>Share of active tasks marked completed.</p><div class="progress-track"><span id="completionBar"></span></div><p class="small-stat">Upcoming in the next 7 days: <strong id="upcomingCount">0</strong></p></article>
        </section>

        <footer class="page-footer"><span>TaskFlow</span><span>@2025</span><span>Personal productivity workspace</span></footer>
    </main>
</div>
</body>
</html>
