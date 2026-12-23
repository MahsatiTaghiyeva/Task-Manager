'use strict';

const API = 'actions/';
let csrfToken = '';
let priorities = [], statuses = [], categories = [], tags = [], tasks = [];
let editingId = null;
let charts = {};

const $ = id => document.getElementById(id);

async function api(endpoint, options = {}) {
    const headers = { ...(options.headers || {}) };
    if (options.body) {
        headers['Content-Type'] = 'application/json';
        headers['X-CSRF-Token'] = csrfToken;
    }
    const response = await fetch(API + endpoint, { ...options, headers });
    let result;
    try { result = await response.json(); }
    catch { throw new Error('The server returned an unreadable response.'); }
    if (!response.ok || !result.success) throw new Error(result.message || 'Request failed.');
    return result;
}

const esc = value => String(value ?? '').replace(/[&<>"']/g, ch => ({
    '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
}[ch]));

function message(text, error = false) {
    $('formMessage').textContent = text;
    $('formMessage').classList.toggle('error', error);
}

function fillSelect(id, items, placeholder = 'Choose') {
    const select = $(id);
    select.replaceChildren();
    if (placeholder !== null) {
        const opt = document.createElement('option');
        opt.value = ''; opt.textContent = placeholder; select.append(opt);
    }
    items.forEach(item => {
        const opt = document.createElement('option');
        opt.value = item.id; opt.textContent = item.name; select.append(opt);
    });
}

async function loadOptions() {
    const data = await api('get-options.php');
    csrfToken = data.csrf_token;
    priorities = data.priorities; statuses = data.statuses;
    categories = data.categories; tags = data.tags;
    fillSelect('priority', priorities); fillSelect('status', statuses);
    fillSelect('category', categories);
    fillSelect('statusFilter', statuses, 'All statuses');
    fillSelect('categoryFilter', categories, 'All categories');
    fillSelect('priorityFilter', priorities, 'All priorities');
    fillSelect('tags', tags, null);
}

function currentFilters() {
    return {
        status: $('statusFilter').value, category: $('categoryFilter').value,
        priority: $('priorityFilter').value, search: $('searchInput').value.trim(),
        sort: $('sortFilter').value, date_from: $('dateFrom').value,
        date_to: $('dateTo').value, archived: $('showArchived').checked ? '1' : '0'
    };
}

async function loadTasks() {
    const params = new URLSearchParams(currentFilters());
    const data = await api(`get-tasks.php?${params}`);
    tasks = data.tasks;
    renderTasks();
    updateExportLink();
}

function updateExportLink() {
    $('exportLink').href = API + 'export-csv.php?' + new URLSearchParams(currentFilters());
}

function renderTasks() {
    const body = $('taskTableBody');
    body.replaceChildren();
    $('visibleTaskCount').textContent = `${tasks.length} ${tasks.length === 1 ? 'task' : 'tasks'}`;
    if (!tasks.length) {
        const row = body.insertRow(), cell = row.insertCell();
        cell.colSpan = 6; cell.className = 'empty-cell';
        cell.textContent = 'No tasks match these filters. Try clearing some filters or create a task.';
        return;
    }

    tasks.forEach(task => {
        const row = body.insertRow();
        const taskCell = row.insertCell();
        taskCell.innerHTML = `<strong class="task-title">${esc(task.title)}</strong>
            ${task.description ? `<span class="task-description">${esc(task.description)}</span>` : ''}
            <span class="tag-list">${task.tags.map(t => `<span class="tag-badge">${esc(t.name)}</span>`).join('')}</span>`;
        const dueCell = row.insertCell();
        dueCell.textContent = task.due_date ? new Date(`${task.due_date}T00:00:00`).toLocaleDateString() : '—';
        if (task.due_date && task.due_date < new Date().toISOString().slice(0,10) && !['Completed','Cancelled'].includes(task.status) && !Number(task.is_archived)) {
            dueCell.classList.add('overdue');
        }
        row.insertCell().innerHTML = `<span class="badge priority-${esc(task.priority.toLowerCase())}">${esc(task.priority)}</span>`;
        const statusCell = row.insertCell();
        const select = document.createElement('select');
        select.className = 'action-select'; select.setAttribute('aria-label', `Status for ${task.title}`);
        statuses.forEach(s => {
            const opt = document.createElement('option'); opt.value = s.id; opt.textContent = s.name;
            opt.selected = Number(s.id) === Number(task.status_id); select.append(opt);
        });
        select.addEventListener('change', async () => {
            const old = task.status_id; select.disabled = true;
            try { await api('update-status.php', {method:'POST', body:JSON.stringify({task_id:task.id,status_id:select.value})}); await refresh(); message('Status updated.'); }
            catch(e) { select.value = old; message(e.message,true); }
            finally { select.disabled = false; }
        });
        statusCell.append(select);
        row.insertCell().innerHTML = `<span class="badge category-badge">${esc(task.category)}</span>`;
        const actions = row.insertCell(); actions.className = 'actions';
        const edit = document.createElement('button'); edit.className = 'mini-button'; edit.textContent = 'Edit';
        edit.addEventListener('click', () => beginEdit(task)); actions.append(edit);
        const archive = document.createElement('button'); archive.className = 'mini-button';
        archive.textContent = Number(task.is_archived) ? 'Restore' : 'Archive';
        archive.addEventListener('click', async () => {
            if (!confirm(`${archive.textContent} "${task.title}"?`)) return;
            try { await api('archive-task.php',{method:'POST',body:JSON.stringify({task_id:task.id,archived:!Number(task.is_archived)})}); await refresh(); }
            catch(e) { message(e.message,true); }
        }); actions.append(archive);
        const del = document.createElement('button'); del.className = 'mini-button danger'; del.textContent = 'Delete';
        del.addEventListener('click', async () => {
            if (!confirm(`Permanently delete "${task.title}"?`)) return;
            try { await api('delete-task.php',{method:'POST',body:JSON.stringify({task_id:task.id})}); await refresh(); message('Task deleted.'); }
            catch(e) { message(e.message,true); }
        }); actions.append(del);
    });
}

function beginEdit(task) {
    editingId = Number(task.id);
    $('title').value = task.title; $('description').value = task.description || '';
    $('dueDate').value = task.due_date || ''; $('priority').value = task.priority_id;
    $('status').value = task.status_id; $('category').value = task.category_id;
    [...$('tags').options].forEach(o => o.selected = task.tags.some(t => Number(t.id) === Number(o.value)));
    $('formHeading').textContent = 'Edit task'; $('submitTask').textContent = 'Save changes';
    $('cancelEdit').hidden = false; $('task-form').scrollIntoView({behavior:'smooth'});
}

function resetForm() {
    editingId = null; $('taskForm').reset(); $('formHeading').textContent = 'Create a task';
    $('submitTask').textContent = '＋ Add task'; $('cancelEdit').hidden = true;
}

async function saveTask(event) {
    event.preventDefault();
    const data = {
        title: $('title').value, description: $('description').value,
        due_date: $('dueDate').value || null, priority_id: $('priority').value,
        status_id: $('status').value, category_id: $('category').value,
        tags: [...$('tags').selectedOptions].map(o => Number(o.value))
    };
    const wasEditing = editingId !== null;
    try {
        const endpoint = wasEditing ? 'update-task.php' : 'create-task.php';
        if (wasEditing) data.task_id = editingId;
        await api(endpoint,{method:'POST',body:JSON.stringify(data)});
        resetForm(); await refresh(); message(wasEditing ? 'Task updated.' : 'Task created.');
    } catch(e) { message(e.message,true); }
}

async function loadStatistics() {
    const data = await api('get-statistics.php?' + new URLSearchParams(currentFilters()));
    const s = data.summary;
    $('totalCount').textContent = s.total; $('pendingCount').textContent = s.pending;
    $('progressCount').textContent = s.in_progress; $('completedCount').textContent = s.completed;
    $('overdueCount').textContent = s.overdue; $('upcomingCount').textContent = s.upcoming;
    $('completionRate').textContent = `${s.completion_rate}%`;
    $('completionBar').style.width = `${s.completion_rate}%`;
    drawChart('statusChart','doughnut',data.by_status);
    drawChart('priorityChart','bar',data.by_priority);
    drawChart('categoryChart','bar',data.by_category);
}

function drawChart(id, type, rows) {
    if (typeof Chart === 'undefined') return;
    if (charts[id]) charts[id].destroy();
    charts[id] = new Chart($(id), {
        type, data:{labels:rows.map(r=>r.label),datasets:[{label:'Tasks',data:rows.map(r=>Number(r.total)),borderWidth:1}]},
        options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:type==='doughnut',position:'bottom'}},
            scales:type==='bar'?{y:{beginAtZero:true,ticks:{precision:0}}}:{}}
    });
}

async function refresh() {
    await Promise.all([loadTasks(),loadStatistics()]);
}

document.addEventListener('DOMContentLoaded', async () => {
    $('todayLabel').textContent = new Date().toLocaleDateString(undefined,{weekday:'long',day:'numeric',month:'long',year:'numeric'});
    $('taskForm').addEventListener('submit',saveTask);
    $('cancelEdit').addEventListener('click',resetForm);
    ['statusFilter','categoryFilter','priorityFilter','sortFilter','dateFrom','dateTo','showArchived'].forEach(id => $(id).addEventListener('change',() => refresh().catch(e=>message(e.message,true))));
    let searchTimer;
    $('searchInput').addEventListener('input',() => { clearTimeout(searchTimer); searchTimer=setTimeout(()=>refresh().catch(e=>message(e.message,true)),250); });
    $('clearFilters').addEventListener('click',() => {
        ['statusFilter','categoryFilter','priorityFilter'].forEach(id=>$(id).value='');
        $('searchInput').value=''; $('dateFrom').value=''; $('dateTo').value='';
        $('sortFilter').value='created_desc'; $('showArchived').checked=false;
        refresh().catch(e=>message(e.message,true));
    });
    try { await loadOptions(); await refresh(); }
    catch(e) { message(e.message,true); $('taskTableBody').innerHTML='<tr><td colspan="6" class="empty-cell">Could not load data. Check your database configuration and SQL import.</td></tr>'; }
});
