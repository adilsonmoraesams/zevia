<?php
declare(strict_types=1);

$route = $_GET['route'] ?? '';

// Rotas API — processar via router e sair (sem renderizar HTML)
if (strpos($route, 'api/') === 0) {
    require_once __DIR__ . '/api/router.php';
    exit;
}

// Página principal — renderizar HTML
require_once __DIR__ . '/includes/header.php';
?>

<main class="max-w-5xl mx-auto px-4 py-6">

    <!-- Barra de chips de grupos -->
    <div class="mb-4 flex items-center gap-2 flex-wrap">
        <button id="chip-all" class="group-chip active" data-group-id="" onclick="filterByGroup('')" aria-label="Mostrar todas as tarefas">
            <span class="font-semibold">Todos</span>
        </button>
        <div id="group-chips" class="flex items-center gap-2 flex-wrap"></div>
        <button id="btn-new-group" class="group-chip bg-white text-gray-500 hover:text-blue-500" onclick="openGroupModal()" aria-label="Criar novo grupo">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            <span>Novo Grupo</span>
        </button>
    </div>

    <!-- Toolbar -->
    <div class="mb-4 flex items-center gap-3 flex-wrap">
        <!-- Busca -->
        <div class="relative flex-1 min-w-[200px]">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input id="search-input" type="text" placeholder="Buscar tarefas..." class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500" aria-label="Buscar tarefas">
        </div>

        <!-- Filtros -->
        <div class="flex items-center gap-2">
            <select id="filter-status" class="text-sm border border-gray-200 rounded-lg px-3 py-2" aria-label="Filtrar por status">
                <option value="all">Todas</option>
                <option value="pending">Pendentes</option>
                <option value="completed">Concluídas</option>
            </select>
            <select id="filter-priority" class="text-sm border border-gray-200 rounded-lg px-3 py-2" aria-label="Filtrar por prioridade">
                <option value="all">Prioridade</option>
                <option value="high">Alta</option>
                <option value="medium">Média</option>
                <option value="low">Baixa</option>
            </select>
            <select id="filter-due" class="text-sm border border-gray-200 rounded-lg px-3 py-2" aria-label="Filtrar por vencimento">
                <option value="all">Vencimento</option>
                <option value="overdue">Vencidas</option>
                <option value="today">Hoje</option>
                <option value="week">Esta semana</option>
                <option value="none">Sem data</option>
            </select>
        </div>

        <!-- Filtros ativos badge -->
        <div id="active-filters-badge" class="hidden">
            <span class="filter-badge"><span id="active-filters-count">0</span> filtros</span>
            <button onclick="clearFilters()" class="text-xs text-blue-500 hover:text-blue-700 ml-1" aria-label="Limpar filtros">Limpar</button>
        </div>

        <!-- Nova tarefa -->
        <button id="btn-new-task" onclick="openTaskModal()" class="inline-flex items-center gap-2 bg-blue-500 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-blue-600 transition" aria-label="Criar nova tarefa">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Nova Tarefa
        </button>
    </div>

    <!-- Lista de tarefas (agrupada por grupo) -->
    <div id="task-list" class="space-y-3">
        <div id="loading-spinner" class="text-center py-8">
            <span class="spinner"></span> Carregando...
        </div>
    </div>

</main>

<!-- MODAL: Novo/Editar Grupo -->
<div id="modal-group" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modal-group-title">
    <div class="modal-content">
        <h2 id="modal-group-title" class="text-lg font-bold text-gray-800 mb-4">Novo Grupo</h2>
        <form id="form-group" onsubmit="submitGroup(event)">
            <input type="hidden" id="group-id">
            <div class="mb-3">
                <label for="group-name" class="block text-sm font-medium text-gray-700 mb-1">Nome *</label>
                <input id="group-name" type="text" maxlength="50" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-blue-500" aria-required="true">
                <p id="group-name-error" class="text-xs text-red-500 mt-1 hidden"></p>
            </div>
            <div class="mb-3">
                <label for="group-color" class="block text-sm font-medium text-gray-700 mb-1">Cor</label>
                <div class="flex items-center gap-3">
                    <input id="group-color" type="color" value="#3B82F6" class="w-10 h-10 rounded cursor-pointer border-0" aria-label="Escolher cor do grupo">
                    <div id="group-color-preview" class="color-preview" style="background-color: #3B82F6;"></div>
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-4">
                <button type="button" onclick="closeModal('modal-group')" class="px-4 py-2 text-sm text-gray-600 hover:text-gray-800">Cancelar</button>
                <button type="submit" class="px-4 py-2 text-sm bg-blue-500 text-white rounded-lg hover:bg-blue-600">Criar</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: Novo/Editar Tarefa -->
<div id="modal-task" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modal-task-title">
    <div class="modal-content">
        <h2 id="modal-task-title" class="text-lg font-bold text-gray-800 mb-4">Nova Tarefa</h2>
        <form id="form-task" onsubmit="submitTask(event)">
            <input type="hidden" id="task-id">
            <div class="mb-3">
                <label for="task-title" class="block text-sm font-medium text-gray-700 mb-1">Título *</label>
                <input id="task-title" type="text" maxlength="100" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-blue-500" aria-required="true">
                <p id="task-title-error" class="text-xs text-red-500 mt-1 hidden"></p>
            </div>
            <div class="mb-3">
                <label for="task-description" class="block text-sm font-medium text-gray-700 mb-1">Descrição</label>
                <textarea id="task-description" maxlength="500" rows="3" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-blue-500"></textarea>
            </div>
            <div class="mb-3">
                <label for="task-group" class="block text-sm font-medium text-gray-700 mb-1">Grupo</label>
                <select id="task-group" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                    <option value="">Sem grupo</option>
                </select>
            </div>
            <div class="mb-3 flex gap-3">
                <div class="flex-1">
                    <label for="task-priority" class="block text-sm font-medium text-gray-700 mb-1">Prioridade</label>
                    <select id="task-priority" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                        <option value="medium">Média</option>
                        <option value="high">Alta</option>
                        <option value="low">Baixa</option>
                    </select>
                </div>
                <div class="flex-1">
                    <label for="task-due-date" class="block text-sm font-medium text-gray-700 mb-1">Vencimento</label>
                    <input id="task-due-date" type="date" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-4">
                <button type="button" onclick="closeModal('modal-task')" class="px-4 py-2 text-sm text-gray-600 hover:text-gray-800">Cancelar</button>
                <button type="submit" class="px-4 py-2 text-sm bg-blue-500 text-white rounded-lg hover:bg-blue-600">Criar</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: Observações -->
<div id="modal-observation" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modal-obs-title">
    <div class="modal-content">
        <h2 id="modal-obs-title" class="text-lg font-bold text-gray-800 mb-2">Observações</h2>
        <p id="modal-obs-task-title" class="text-sm text-gray-500 mb-4"></p>
        <!-- Lista de observações -->
        <div id="observation-list" class="space-y-2 mb-4 max-h-[200px] overflow-y-auto"></div>
        <!-- Formulário nova observação -->
        <form id="form-observation" onsubmit="submitObservation(event)">
            <input type="hidden" id="obs-task-id">
            <div class="mb-3">
                <textarea id="obs-content" maxlength="1000" rows="2" required placeholder="Adicionar observação..." class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-blue-500" aria-required="true"></textarea>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('modal-observation')" class="px-4 py-2 text-sm text-gray-600 hover:text-gray-800">Cancelar</button>
                <button type="submit" class="px-4 py-2 text-sm bg-blue-500 text-white rounded-lg hover:bg-blue-600">Adicionar</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: Confirmar exclusão -->
<div id="modal-confirm" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modal-confirm-title">
    <div class="modal-content">
        <h2 id="modal-confirm-title" class="text-lg font-bold text-gray-800 mb-2">Confirmar Exclusão</h2>
        <p id="modal-confirm-message" class="text-sm text-gray-600 mb-4"></p>
        <!-- Opções para grupo com tarefas -->
        <div id="confirm-cascade-options" class="hidden mb-4 space-y-2">
            <label class="flex items-center gap-2 text-sm">
                <input type="radio" name="cascade-option" value="keep" checked class="accent-blue-500">
                Excluir apenas o grupo (tarefas ficam sem grupo)
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input type="radio" name="cascade-option" value="delete" class="accent-red-500">
                Excluir grupo e todas as tarefas
            </label>
        </div>
        <div class="flex justify-end gap-2">
            <button type="button" onclick="closeModal('modal-confirm')" class="px-4 py-2 text-sm text-gray-600 hover:text-gray-800">Cancelar</button>
            <button id="btn-confirm-delete" onclick="confirmDelete()" class="px-4 py-2 text-sm bg-red-500 text-white rounded-lg hover:bg-red-600">Excluir</button>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
