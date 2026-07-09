# Tasks - Zevia Implementação

## Fase 1: Infraestrutura e Banco de Dados

- [ ] **Tarefa 1**: Estrutura do projeto — criar estrutura de pastas, `config/config.php` com configurações de DB (MySQL 5.7+), `config/database.php` com classe Database (PDO singleton)
- [ ] **Tarefa 2**: Criar `database/schema.sql` — tabelas `groups` e `tasks` com FKs, índices, seeds iniciais
- [ ] **Tarefa 3**: Criar `config/database.php` — classe Database com conexão PDO MySQL (singleton)

## Fase 2: Backend API

- [ ] **Tarefa 4**: Criar `api/router.php` + middlewares (`cors.php`, `csrf.php`, placeholder `auth.php`)
- [ ] **Tarefa 5**: Implementar `GroupController` — CRUD completo (listar, criar, buscar, atualizar, excluir com opção cascade para tarefas)
  - Validação: nome obrigatório (máx 50 chars), cor opcional (default `#3B82F6`)
  - Exclusão: confirmar em modal; se grupo tiver tarefas, exigir confirmação dupla + opção "excluir só grupo" ou "excluir grupo e tarefas"
  - Tarefas ficam sem grupo quando grupo é excluído (`ON DELETE SET NULL`)
- [ ] **Tarefa 6**: Implementar `TaskController` — CRUD completo + toggle (concluída/fixada) + filtros
  - Validação: título obrigatório (máx 100 chars), descrição opcional (máx 500 chars), grupo opcional, prioridade (low/medium/high, default medium), data vencimento opcional
  - Filtros combináveis via query params: `group_id`, `status`, `priority`, `due_filter`, `search`
  - Ordenação: fixadas primeiro → prioridade (alta>média>baixa) → data vencimento → `created_at`
  - Máximo 5 tarefas fixadas por grupo (validação server-side)
  - Toggle: `PATCH /api/tasks/{id}/toggle` para alternar `is_completed` e `is_pinned`
- [ ] **Tarefa 7**: Implementar `DashboardController` — endpoint de estatísticas
  - Retornar: `total`, `pendentes`, `concluídas`, `vencidas`, `fixadas`
  - Atualização em tempo real via AJAX
- [ ] **Tarefa 8**: Implementar endpoint de Observações (TAR-09)
  - `POST /api/tasks/{id}/observations` — adicionar observação (obrigatório, máx 1000 chars)
  - `GET /api/tasks/{id}/observations` — listar observações (ordem decrescente de data)
  - Tabela `task_observations` no schema: `id`, `task_id`, `content`, `created_at`

## Fase 3: Frontend Base

- [ ] **Tarefa 9**: Criar `includes/header.php` — `<head>`, Tailwind CDN (v3), navbar/header centralizada com logo "Zevia" + dashboard stats (cards: Total, Pendentes, Concluídas, Vencidas, Fixadas)
- [ ] **Tarefa 10**: Criar `includes/footer.php` — jQuery CDN (3.7+), `app.js`, fechamento de tags
- [ ] **Tarefa 11**: Criar `assets/css/app.css` — estilos customizados + componentes:
  - Modais (overlay, backdrop, focus trap)
  - Toasts (posições, tipos: success/error/warning/info, auto-dismiss)
  - Estados visuais de tarefa:
    - Normal: texto normal
    - Fixada: fundo sutil âmbar/amber + ícone alfinete
    - Concluída: texto tachado + opacity 60% + badge verde
    - Vencida (pendente): texto vermelho + badge "Vencida" vermelho
    - Vencida (concluída): texto tachado cinza + badge "Concluída atrasada"
  - Badges coloridos por grupo e prioridade
- [ ] **Tarefa 12**: Criar `index.php` — ponto de entrada com layout centralizado:
  - Header: logo "Zevia" + dashboard stats (Total, Pendentes, Concluídas, Vencidas, Fixadas)
  - Barra de chips de grupos: nome + cor + badge contador de tarefas pendentes, com "Todos", "Sem grupo", botão "+ Novo Grupo"
    - Click no chip: filtra tarefas por grupo
    - Hover no chip: mostra botões Editar/Excluir
  - Conteúdo principal centralizado:
    - Toolbar: busca com debounce, filtros combináveis com badge "X filtros ativos" + botão "Limpar", botão "+ Nova Tarefa"
    - Lista de tarefas agrupada por grupo (header do grupo clicável para expandir/recolher), tarefas aninhadas sob cada grupo
    - Cada header de grupo: nome + cor + contagem + botões Editar/Excluir
    - Seção "Sem grupo" para tarefas sem grupo
    - Estados vazios amigáveis

## Fase 4: JavaScript

- [ ] **Tarefa 13**: Implementar `assets/js/app.js` — funcionalidades principais:
  - **Grupos**: CRUD via AJAX (criar, editar, excluir com confirmação dupla se houver tarefas), color picker, atualização de contadores em tempo real (chips + headers)
  - **Barra de chips de grupos**: renderizar chips dinamicamente, click = filtrar, hover = mostrar ações, "+ Novo Grupo" = abrir modal
  - **Tarefas**: CRUD via AJAX, toggle concluída/fixada (checkbox + ícone alfinete), validação de máx 5 fixadas por grupo
  - **Observações** (TAR-09): modal com textarea + lista das últimas observações (ordem decrescente), adicionar via AJAX POST, atualização em tempo real
  - **Modais**: grupo, tarefa, observação, confirmação de exclusão — backdrop escuro, click fora = fechar, Esc = fechar, focus trap, Enter no último campo = submeter
  - **Filtros**: dropdowns combináveis (grupo, status, prioridade, vencimento), badge "X filtros ativos" + botão "Limpar", aplicação via AJAX
  - **Busca**: input com debounce 300ms, busca em título + descrição, highlight do termo encontrado, combinável com filtros
  - **Ordenação**: fixadas primeiro → prioridade → vencimento → created_at
  - **Toasts**: success (3s), error (5s), warning (5s), info (3s), empilhados top-right, acessíveis (`role="alert"`)
  - **Navegação por teclado**: Tab order lógico, Enter para salvar, Esc para fechar modais
  - **ARIA labels**: em todos os inputs, botões, modais

## Fase 5: Testes e Polimento

- [ ] **Tarefa 14**: Testes manuais — fluxo completo:
  - CRUD de grupos (criar, editar, excluir simples, excluir com confirmação dupla quando há tarefas)
  - CRUD de tarefas (criar, editar, excluir, marcar concluída, fixar/desfixar)
  - Validação de máx 5 tarefas fixadas por grupo
  - Observações: adicionar, listar, modal funcional
  - Filtros combinados + badge "X filtros ativos" + botão "Limpar"
  - Busca com debounce + highlight do termo
  - Dashboard stats atualizando em tempo real via AJAX
  - Barra de chips de grupos: filtrar por grupo, editar/excluir via hover, adicionar novo grupo
  - Expandir/recolher grupos na lista (headers clicáveis)
  - Estados visuais de tarefa (fixada, concluída, vencida)
  - Estados vazios amigáveis
  - Loading states (spinner sutil em AJAX)
  - Responsivo (desktop ≥1024px, tablet 768-1023px)
  - Acessibilidade (teclado, ARIA, contraste WCAG AA, focus visible)
  - Toasts (não acumulam infinitamente, auto-dismiss)
  - Modais (focus trap, backdrop click, Esc fecha)
- [ ] **Tarefa 15**: Correções de bugs + polimento:
  - Ajustar estados vazios e loading states
  - Validar ordenação de tarefas
  - Verificar labels ARIA em todos os elementos interativos
  - Garantir contraste WCAG AA (4.5:1 mínimo)
  - Outline visível em elementos interativos
  - Zero erros no console (JS/PHP)
  - Sem queries N+1 na listagem

## Notas Importantes

- **Fora do escopo** (não implementar): autenticação/login (app single-user), subtarefas/checklists, colaboração/compartilhamento, mobile nativo/PWA, API pública/webhooks, internacionalização (i18n), testes automatizados (unit/e2e)
- **Stack**: PHP 7.4+ (vanilla, OOP simples), MySQL 5.7+, HTML5/CSS3/JS (ES6+), Tailwind CSS v3 (CDN), jQuery 3.7+ (CDN)
- **Padrões**: PSR-12 para PHP, ESLint + Prettier para JS, PHPDoc em classes/métodos públicos, CSRF em todas as mutações, prepared statements (PDO), `htmlspecialchars` em output
- **Rate limiting**: 60 req/min por IP em endpoints de mutação (POST/PATCH/DELETE)
