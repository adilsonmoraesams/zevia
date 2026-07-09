/* Zevia - app.js */

(function () {
    'use strict';

    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content || '';
    let currentGroupId = '';
    let deleteContext = null;
    let searchDebounceTimer = null;
    let groupsCache = [];

    // --- API Helper ---
    function api(method, route, data) {
        const opts = {
            method,
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': CSRF_TOKEN,
            },
        };
        if (data && method !== 'GET') {
            opts.body = JSON.stringify(data);
        }
        const url = `/index.php?route=api/${route}`;
        return fetch(url, opts).then(r => r.json());
    }

    // --- Toast ---
    function showToast(message, type = 'success') {
        const container = document.getElementById('toast-container');
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.setAttribute('role', 'alert');
        toast.textContent = message;
        container.appendChild(toast);
        const ms = (type === 'error' || type === 'warning') ? 5000 : 3000;
        setTimeout(() => {
            toast.style.animation = 'toast-out 0.3s ease forwards';
            setTimeout(() => toast.remove(), 300);
        }, ms);
    }

    // --- Modais ---
    window.openModal = function (id) {
        const modal = document.getElementById(id);
        modal.classList.add('active');
        const firstInput = modal.querySelector('input, textarea, select');
        if (firstInput) firstInput.focus();
    };

    window.closeModal = function (id) {
        const modal = document.getElementById(id);
        modal.classList.remove('active');
    };

    // Close modal on backdrop click
    document.addEventListener('click', function (e) {
        if (e.target.classList.contains('modal-overlay') && e.target.classList.contains('active')) {
            e.target.classList.remove('active');
        }
    });

    // Close modal on Esc
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-overlay.active').forEach(m => m.classList.remove('active'));
        }
    });

    // --- Dashboard Stats ---
    function loadStats() {
        api('GET', 'dashboard/stats').then(res => {
            if (res.success) {
                const d = res.data;
                document.getElementById('stat-total').textContent = d.total || 0;
                document.getElementById('stat-pending').textContent = d.pending || 0;
                document.getElementById('stat-completed').textContent = d.completed || 0;
                document.getElementById('stat-overdue').textContent = d.overdue || 0;
                document.getElementById('stat-pinned').textContent = d.pinned || 0;
            }
        });
    }

    // --- Groups (Chips) ---
    function loadGroups() {
        api('GET', 'groups').then(res => {
            if (res.success) {
                groupsCache = res.data;
                renderGroupChips(res.data);
                populateTaskGroupSelect(res.data);
            }
        });
    }

    function renderGroupChips(groups) {
        const container = document.getElementById('group-chips');
        container.innerHTML = '';
        groups.forEach(g => {
            const chip = document.createElement('button');
            chip.className = 'group-chip';
            chip.dataset.groupId = g.id;
            chip.setAttribute('aria-label', `Grupo ${g.name}`);
            chip.onclick = () => filterByGroup(g.id);

            if (currentGroupId == g.id) chip.classList.add('active');

            chip.innerHTML = `
                <span class="w-3 h-3 rounded-full inline-block" style="background-color:${g.color}"></span>
                <span>${escapeHtml(g.name)}</span>
                <span class="text-xs text-gray-400">(${g.pending_count || 0})</span>
                <span class="chip-actions">
                    <button onclick="editGroup(${g.id})" class="text-gray-400 hover:text-blue-500" aria-label="Editar grupo"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg></button>
                    <button onclick="confirmDeleteGroup(${g.id})" class="text-gray-400 hover:text-red-500" aria-label="Excluir grupo"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></button>
                </span>
            `;
            container.appendChild(chip);
        });

        // "Sem grupo" chip
        if (groups.length > 0) {
            const noGroupChip = document.createElement('button');
            noGroupChip.className = 'group-chip';
            noGroupChip.dataset.groupId = 'null';
            noGroupChip.setAttribute('aria-label', 'Tarefas sem grupo');
            noGroupChip.onclick = () => filterByGroup('null');
            if (currentGroupId === 'null') noGroupChip.classList.add('active');
            noGroupChip.innerHTML = `<span class="text-gray-500">Sem grupo</span>`;
            container.appendChild(noGroupChip);
        }
    }

    function populateTaskGroupSelect(groups) {
        const select = document.getElementById('task-group');
        select.innerHTML = '<option value="">Sem grupo</option>';
        groups.forEach(g => {
            const opt = document.createElement('option');
            opt.value = g.id;
            opt.textContent = g.name;
            select.appendChild(opt);
        });
    }

    window.filterByGroup = function (groupId) {
        currentGroupId = groupId;
        // Update chip active states
        document.querySelectorAll('.group-chip').forEach(chip => {
            chip.classList.toggle('active', chip.dataset.groupId == groupId);
        });
        // "Todos" chip
        document.getElementById('chip-all').classList.toggle('active', groupId === '');
        loadTasks();
    };

    // --- Group CRUD ---
    window.openGroupModal = function () {
        document.getElementById('group-id').value = '';
        document.getElementById('group-name').value = '';
        document.getElementById('group-color').value = '#3B82F6';
        document.getElementById('group-color-preview').style.backgroundColor = '#3B82F6';
        document.getElementById('modal-group-title').textContent = 'Novo Grupo';
        document.querySelector('#form-group button[type=submit]').textContent = 'Criar';
        hideError('group-name-error');
        openModal('modal-group');
    };

    window.editGroup = function (id) {
        const g = groupsCache.find(x => x.id == id);
        if (!g) return;
        document.getElementById('group-id').value = g.id;
        document.getElementById('group-name').value = g.name;
        document.getElementById('group-color').value = g.color;
        document.getElementById('group-color-preview').style.backgroundColor = g.color;
        document.getElementById('modal-group-title').textContent = 'Editar Grupo';
        document.querySelector('#form-group button[type=submit]').textContent = 'Salvar';
        hideError('group-name-error');
        openModal('modal-group');
    };

    window.submitGroup = function (e) {
        e.preventDefault();
        const id = document.getElementById('group-id').value;
        const name = document.getElementById('group-name').value.trim();
        const color = document.getElementById('group-color').value;

        if (!name || name.length > 50) {
            showError('group-name-error', 'Nome obrigatório (máx 50 chars).');
            return;
        }

        const method = id ? 'PATCH' : 'POST';
        const route = id ? `groups/${id}` : 'groups';
        const data = { name, color };

        api(method, route, data).then(res => {
            if (res.success) {
                showToast(res.message, 'success');
                closeModal('modal-group');
                loadGroups();
                loadStats();
                loadTasks();
            } else {
                if (res.errors?.name) showError('group-name-error', res.errors.name);
                showToast(res.message || 'Erro', 'error');
            }
        });
    };

    window.confirmDeleteGroup = function (id) {
        const g = groupsCache.find(x => x.id == id);
        if (!g) return;

        deleteContext = { type: 'group', id };
        document.getElementById('modal-confirm-title').textContent = 'Excluir Grupo';
        document.getElementById('modal-confirm-message').textContent = `Excluir o grupo "${g.name}"?`;

        const cascadeOpts = document.getElementById('confirm-cascade-options');
        if (g.task_count > 0) {
            cascadeOpts.classList.remove('hidden');
            cascadeOpts.querySelector('input[value=keep]').checked = true;
        } else {
            cascadeOpts.classList.add('hidden');
        }

        openModal('modal-confirm');
    };

    window.confirmDelete = function () {
        if (!deleteContext) return;

        if (deleteContext.type === 'group') {
            const cascadeOpt = document.querySelector('input[name=cascade-option]:checked')?.value;
            const cascade = cascadeOpt === 'delete';
            api('DELETE', `groups/${deleteContext.id}`, { cascade }).then(res => {
                if (res.success) {
                    showToast(res.message, 'success');
                    closeModal('modal-confirm');
                    currentGroupId = '';
                    document.getElementById('chip-all').classList.add('active');
                    loadGroups();
                    loadStats();
                    loadTasks();
                } else {
                    showToast(res.message || 'Erro', 'error');
                }
            });
        } else if (deleteContext.type === 'task') {
            api('DELETE', `tasks/${deleteContext.id}`).then(res => {
                if (res.success) {
                    showToast(res.message, 'success');
                    closeModal('modal-confirm');
                    loadGroups();
                    loadStats();
                    loadTasks();
                } else {
                    showToast(res.message || 'Erro', 'error');
                }
            });
        }

        deleteContext = null;
    };

    // --- Tasks ---
    function loadTasks() {
        const params = new URLSearchParams();
        if (currentGroupId === 'null') {
            params.set('group_id', 'null');
        } else if (currentGroupId) {
            params.set('group_id', currentGroupId);
        }

        const status = document.getElementById('filter-status').value;
        const priority = document.getElementById('filter-priority').value;
        const due = document.getElementById('filter-due').value;
        const search = document.getElementById('search-input').value.trim();

        if (status !== 'all') params.set('status', status);
        if (priority !== 'all') params.set('priority', priority);
        if (due !== 'all') params.set('due_filter', due);
        if (search) params.set('search', search);

        // Update active filters badge
        updateFilterBadge(status, priority, due, search);

        const route = `tasks${params.toString() ? '&' + params.toString() : ''}`;
        api('GET', route).then(res => {
            if (res.success) {
                renderTasks(res.data, search);
            }
        });
    }

    function updateFilterBadge(status, priority, due, search) {
        let count = 0;
        if (status !== 'all') count++;
        if (priority !== 'all') count++;
        if (due !== 'all') count++;
        if (search) count++;

        const badge = document.getElementById('active-filters-badge');
        if (count > 0) {
            badge.classList.remove('hidden');
            document.getElementById('active-filters-count').textContent = count;
        } else {
            badge.classList.add('hidden');
        }
    }

    window.clearFilters = function () {
        document.getElementById('filter-status').value = 'all';
        document.getElementById('filter-priority').value = 'all';
        document.getElementById('filter-due').value = 'all';
        document.getElementById('search-input').value = '';
        loadTasks();
    };

    function renderTasks(tasks, searchTerm) {
        const container = document.getElementById('task-list');
        const spinner = document.getElementById('loading-spinner');
        if (spinner) spinner.remove();

        if (tasks.length === 0) {
            container.innerHTML = `
                <div class="text-center py-12 text-gray-400">
                    <svg class="w-12 h-12 mx-auto mb-3 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    <p class="text-sm">Nenhuma tarefa encontrada.</p>
                    <button onclick="openTaskModal()" class="mt-2 text-sm text-blue-500 hover:text-blue-700">Criar primeira tarefa</button>
                </div>
            `;
            return;
        }

        // Group tasks by group
        const grouped = {};
        const noGroup = [];

        tasks.forEach(t => {
            if (t.group_id && t.group_name) {
                const key = t.group_id;
                if (!grouped[key]) {
                    grouped[key] = { name: t.group_name, color: t.group_color, tasks: [] };
                }
                grouped[key].tasks.push(t);
            } else {
                noGroup.push(t);
            }
        });

        container.innerHTML = '';

        // Render grouped tasks
        for (const gid in grouped) {
            const g = grouped[gid];
            const section = document.createElement('div');
            section.className = 'bg-white rounded-lg border border-gray-200';

            const groupHeader = document.createElement('div');
            groupHeader.className = 'group-header flex items-center gap-2 px-4 py-3 rounded-t-lg';
            groupHeader.innerHTML = `
                <span class="w-3 h-3 rounded-full inline-block" style="background-color:${g.color}"></span>
                <span class="font-semibold text-gray-700">${escapeHtml(g.name)}</span>
                <span class="text-xs text-gray-400">(${g.tasks.length})</span>
                <svg class="w-4 h-4 text-gray-400 chevron-icon transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                <div class="ml-auto flex gap-1">
                    <button onclick="editGroup(${gid})" class="text-gray-400 hover:text-blue-500 p-1" aria-label="Editar grupo"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg></button>
                    <button onclick="confirmDeleteGroup(${gid})" class="text-gray-400 hover:text-red-500 p-1" aria-label="Excluir grupo"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></button>
                </div>
            `;

            const taskList = document.createElement('div');
            taskList.className = 'task-group-list';

            g.tasks.forEach(t => {
                taskList.appendChild(createTaskRow(t, searchTerm));
            });

            // Toggle expand/collapse
            groupHeader.onclick = function (e) {
                if (e.target.closest('button')) return; // don't toggle on action buttons
                const chevron = groupHeader.querySelector('.chevron-icon');
                const isExpanded = taskList.style.display !== 'none';
                taskList.style.display = isExpanded ? 'none' : '';
                chevron.style.transform = isExpanded ? '' : 'rotate(180deg)';
            };

            section.appendChild(groupHeader);
            section.appendChild(taskList);
            container.appendChild(section);
        }

        // Render "Sem grupo"
        if (noGroup.length > 0) {
            const section = document.createElement('div');
            section.className = 'bg-white rounded-lg border border-gray-200';

            const header = document.createElement('div');
            header.className = 'group-header flex items-center gap-2 px-4 py-3 rounded-t-lg';
            header.innerHTML = `
                <span class="font-semibold text-gray-500">Sem grupo</span>
                <span class="text-xs text-gray-400">(${noGroup.length})</span>
                <svg class="w-4 h-4 text-gray-400 chevron-icon transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            `;

            const taskList = document.createElement('div');
            taskList.className = 'task-group-list';
            noGroup.forEach(t => taskList.appendChild(createTaskRow(t, searchTerm)));

            header.onclick = function (e) {
                if (e.target.closest('button')) return;
                const chevron = header.querySelector('.chevron-icon');
                const isExpanded = taskList.style.display !== 'none';
                taskList.style.display = isExpanded ? 'none' : '';
                chevron.style.transform = isExpanded ? '' : 'rotate(180deg)';
            };

            section.appendChild(header);
            section.appendChild(taskList);
            container.appendChild(section);
        }
    }

    function createTaskRow(task, searchTerm) {
        const row = document.createElement('div');
        row.className = 'task-row flex items-center gap-3 px-4 py-2 border-b border-gray-100 last:border-0';

        // Visual state classes
        if (task.is_pinned == 1) row.classList.add('task-pinned');
        if (task.is_completed == 1) row.classList.add('task-completed');

        const isOverdue = task.due_date && !task.is_completed && new Date(task.due_date) < new Date(new Date().toDateString());
        const isOverdueCompleted = task.due_date && task.is_completed && new Date(task.due_date) < new Date(task.completed_at?.split(' ')[0]);

        if (isOverdue) row.classList.add('task-overdue');
        if (isOverdueCompleted) row.classList.add('task-overdue-completed');

        const titleHtml = searchTerm
            ? highlightText(escapeHtml(task.title), searchTerm)
            : escapeHtml(task.title);

        const priorityBadge = `<span class="px-2 py-0.5 rounded text-xs font-medium badge-${task.priority}">${priorityLabel(task.priority)}</span>`;

        const dueDateStr = task.due_date ? formatDate(task.due_date) : '—';
        const dueBadge = isOverdue ? `<span class="text-xs text-red-500 font-medium">Vencida</span>` : '';

        row.innerHTML = `
            <button onclick="togglePinned(${task.id}, ${task.is_pinned})" class="p-1 ${task.is_pinned == 1 ? 'text-amber-500' : 'text-gray-300 hover:text-amber-400'}" aria-label="${task.is_pinned == 1 ? 'Desfixar' : 'Fixar'} tarefa">
                <svg class="w-4 h-4" fill="${task.is_pinned == 1 ? 'currentColor' : 'none'}" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"/></svg>
            </button>
            <input type="checkbox" ${task.is_completed == 1 ? 'checked' : ''} onchange="toggleCompleted(${task.id}, ${task.is_completed})" class="w-4 h-4 accent-green-500 rounded" aria-label="Marcar como concluída">
            <span class="task-title flex-1 text-sm text-gray-700 truncate">${titleHtml}</span>
            ${task.group_name ? `<span class="px-2 py-0.5 rounded text-xs font-medium" style="background-color:${task.group_color}20;color:${task.group_color}">${escapeHtml(task.group_name)}</span>` : ''}
            <span class="text-xs text-gray-400">${dueDateStr}</span>
            ${dueBadge}
            ${priorityBadge}
            <div class="flex gap-1">
                <button onclick="openObservationModal(${task.id}, '${escapeHtml(task.title)}')" class="text-gray-400 hover:text-blue-500 p-1" aria-label="Observações">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4 4V5a2 2 0 012-2h8a2 2 0 012 2v12l-4 4z"/></svg>
                </button>
                <button onclick="editTask(${task.id})" class="text-gray-400 hover:text-blue-500 p-1" aria-label="Editar tarefa">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                </button>
                <button onclick="confirmDeleteTask(${task.id})" class="text-gray-400 hover:text-red-500 p-1" aria-label="Excluir tarefa">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </button>
            </div>
        `;
        return row;
    }

    // --- Task CRUD ---
    window.openTaskModal = function () {
        document.getElementById('task-id').value = '';
        document.getElementById('task-title').value = '';
        document.getElementById('task-description').value = '';
        document.getElementById('task-group').value = currentGroupId || '';
        document.getElementById('task-priority').value = 'medium';
        document.getElementById('task-due-date').value = '';
        document.getElementById('modal-task-title').textContent = 'Nova Tarefa';
        document.querySelector('#form-task button[type=submit]').textContent = 'Criar';
        hideError('task-title-error');
        openModal('modal-task');
    };

    window.editTask = function (id) {
        api('GET', `tasks/${id}`).then(res => {
            if (res.success) {
                const t = res.data;
                document.getElementById('task-id').value = t.id;
                document.getElementById('task-title').value = t.title;
                document.getElementById('task-description').value = t.description || '';
                document.getElementById('task-group').value = t.group_id || '';
                document.getElementById('task-priority').value = t.priority;
                document.getElementById('task-due-date').value = t.due_date || '';
                document.getElementById('modal-task-title').textContent = 'Editar Tarefa';
                document.querySelector('#form-task button[type=submit]').textContent = 'Salvar';
                hideError('task-title-error');
                openModal('modal-task');
            }
        });
    };

    window.submitTask = function (e) {
        e.preventDefault();
        const id = document.getElementById('task-id').value;
        const title = document.getElementById('task-title').value.trim();
        const description = document.getElementById('task-description').value.trim();
        const groupId = document.getElementById('task-group').value;
        const priority = document.getElementById('task-priority').value;
        const dueDate = document.getElementById('task-due-date').value;

        if (!title || title.length > 100) {
            showError('task-title-error', 'Título obrigatório (máx 100 chars).');
            return;
        }

        const method = id ? 'PATCH' : 'POST';
        const route = id ? `tasks/${id}` : 'tasks';
        const data = {
            title,
            description,
            group_id: groupId || null,
            priority,
            due_date: dueDate || null,
        };

        api(method, route, data).then(res => {
            if (res.success) {
                showToast(res.message, 'success');
                closeModal('modal-task');
                loadGroups();
                loadStats();
                loadTasks();
            } else {
                if (res.errors?.title) showError('task-title-error', res.errors.title);
                showToast(res.message || 'Erro', 'error');
            }
        });
    };

    window.toggleCompleted = function (id, current) {
        api('PATCH', `tasks/${id}/toggle`, { completed: !current }).then(res => {
            if (res.success) {
                loadGroups();
                loadStats();
                loadTasks();
            } else {
                showToast(res.message || 'Erro', 'error');
            }
        });
    };

    window.togglePinned = function (id, current) {
        api('PATCH', `tasks/${id}/toggle`, { pinned: !current }).then(res => {
            if (res.success) {
                loadGroups();
                loadStats();
                loadTasks();
            } else {
                showToast(res.message || 'Máximo de 5 tarefas fixadas por grupo.', 'error');
            }
        });
    };

    window.confirmDeleteTask = function (id) {
        deleteContext = { type: 'task', id };
        document.getElementById('modal-confirm-title').textContent = 'Excluir Tarefa';
        document.getElementById('modal-confirm-message').textContent = 'Excluir esta tarefa?';
        document.getElementById('confirm-cascade-options').classList.add('hidden');
        openModal('modal-confirm');
    };

    // --- Observations ---
    window.openObservationModal = function (taskId, taskTitle) {
        document.getElementById('obs-task-id').value = taskId;
        document.getElementById('modal-obs-task-title').textContent = taskTitle;
        document.getElementById('obs-content').value = '';
        loadObservations(taskId);
        openModal('modal-observation');
    };

    function loadObservations(taskId) {
        api('GET', `tasks/${taskId}/observations`).then(res => {
            if (res.success) {
                const list = document.getElementById('observation-list');
                if (res.data.length === 0) {
                    list.innerHTML = '<p class="text-sm text-gray-400">Nenhuma observação.</p>';
                } else {
                    list.innerHTML = res.data.map(o => `
                        <div class="bg-gray-50 rounded p-2 text-sm">
                            <p class="text-gray-700">${escapeHtml(o.content)}</p>
                            <span class="text-xs text-gray-400 mt-1">Você — ${formatDateTime(o.created_at)}</span>
                        </div>
                    `).join('');
                }
            }
        });
    }

    window.submitObservation = function (e) {
        e.preventDefault();
        const taskId = document.getElementById('obs-task-id').value;
        const content = document.getElementById('obs-content').value.trim();

        if (!content || content.length > 1000) {
            showToast('Observação obrigatória (máx 1000 chars).', 'error');
            return;
        }

        api('POST', `tasks/${taskId}/observations`, { content }).then(res => {
            if (res.success) {
                showToast(res.message, 'success');
                document.getElementById('obs-content').value = '';
                loadObservations(taskId);
            } else {
                showToast(res.message || 'Erro', 'error');
            }
        });
    };

    // --- Search debounce ---
    document.getElementById('search-input')?.addEventListener('input', function () {
        clearTimeout(searchDebounceTimer);
        searchDebounceTimer = setTimeout(loadTasks, 300);
    });

    // --- Filter listeners ---
    document.getElementById('filter-status')?.addEventListener('change', loadTasks);
    document.getElementById('filter-priority')?.addEventListener('change', loadTasks);
    document.getElementById('filter-due')?.addEventListener('change', loadTasks);

    // --- Color picker preview ---
    document.getElementById('group-color')?.addEventListener('input', function () {
        document.getElementById('group-color-preview').style.backgroundColor = this.value;
    });

    // --- Helpers ---
    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function highlightText(html, term) {
        if (!term) return html;
        const regex = new RegExp(`(${term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi');
        return html.replace(regex, '<span class="search-highlight">$1</span>');
    }

    function priorityLabel(p) {
        return { high: 'Alta', medium: 'Média', low: 'Baixa' }[p] || p;
    }

    function formatDate(dateStr) {
        if (!dateStr) return '—';
        const d = new Date(dateStr + 'T00:00:00');
        return d.toLocaleDateString('pt-BR');
    }

    function formatDateTime(dt) {
        if (!dt) return '';
        const d = new Date(dt);
        return d.toLocaleDateString('pt-BR') + ' ' + d.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
    }

    function showError(id, msg) {
        const el = document.getElementById(id);
        el.textContent = msg;
        el.classList.remove('hidden');
    }

    function hideError(id) {
        const el = document.getElementById(id);
        el.textContent = '';
        el.classList.add('hidden');
    }

    // --- Init ---
    loadGroups();
    loadStats();
    loadTasks();

})();
