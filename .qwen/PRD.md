# PRD - Zevia: Aplicação de Lista de Tarefas com Grupos

---

## 1. Visão Geral do Produto

### 1.1 Nome do Produto
**Zevia** - Aplicação Web de Lista de Tarefas com Grupos

### 1.2 Visão Geral
Uma aplicação web simples e intuitiva para gerenciamento de tarefas pessoais, permitindo organizar tarefas em grupos/categorias. Focada em simplicidade, velocidade e usabilidade desktop-first.

### 1.3 Problema a Resolver
Usuários precisam de uma forma simples de organizar tarefas pessoais por categorias (trabalho, pessoal, estudos, etc.) sem a complexidade de ferramentas enterprise como Jira, Notion ou Todoist.

### 1.4 Público-Alvo
- Usuários individuais (pessoas físicas)
- Uso pessoal/profissional leve
- Desktop-first (desktop-first, mobile como secundário)
- Usuários técnicos ou semi-técnicos (PHP/jQuery stack)

### 1.4 Fora do Escopo (Out of Scope)
- Autenticação/autenticação de usuários (single-user app)
- Subtarefas / checklists dentro de tarefas
- Colaboração / compartilhamento
- Mobile app nativo / PWA
- API pública / webhooks
- Internacionalização (i18n)
- Testes automatizados (unit/e2e)

---

## 2. Requisitos Funcionais

### 2.1 Gestão de Grupos (Categorias de Tarefas)

| ID | User Story | Critérios de Aceite |
|----|------------|---------------------|
| **GRU-01** | Como usuário, quero criar um grupo de tarefas | - Campo "nome" obrigatório (máx 50 chars)<br>- Campo "cor" opcional (color picker, default: #3B82F6)<br>- Botão "Criar" habilitado apenas com nome válido<br>- Feedback visual de sucesso/erro via toast |
| **GRU-02** | Como usuário, quero listar todos os grupos | - Exibir cards/grid com nome, cor, contagem de tarefas<br>- Ordenação: mais recentes primeiro (created_at DESC)<br>- Estado vazio amigável ("Nenhum grupo ainda") |
| **GRU-03** | Como usuário, quero editar um grupo | - Editar nome e cor via modal/inline<br>- Validação igual à criação<br>- Atualização via AJAX sem reload |
| **GRU-04** | Como usuário, quero excluir um grupo | - Confirmação via modal (não nativo `confirm()`)<br>- Opção: "Excluir apenas grupo" (tarefas ficam sem grupo) OU "Excluir grupo e tarefas"<br>- Confirmação dupla para exclusão com tarefas |
| **GRU-05** | Como usuário, quero ver contagem de tarefas por grupo | - Badge com contagem total de tarefas<br>- Badge com contagem de tarefas pendentes<br>- Atualização em tempo real via AJAX |

### 2.2 Gestão de Tarefas

| ID | User Story | Critérios de Aceite |
|----|------------|---------------------|
| **TAR-01** | Como usuário, quero criar uma tarefa | - Título obrigatório (máx 100 chars)<br>- Descrição opcional (textarea, máx 500 chars)<br>- Grupo opcional (dropdown com grupos existentes + "Sem grupo")<br>- Data de vencimento opcional (date picker)<br>- Prioridade: Baixa/Média/Alta (default: Média)<br>- Enter no título = salvar (com validação) |
| **TAR-02** | Como usuário, quero listar tarefas | - Lista agrupada por grupo (com header do grupo)<br>- Tarefas sem grupo em seção "Sem grupo"<br>- Ordenação: fixadas primeiro, depois por prioridade (Alta>Média>Baixa), depois por data vencimento, depois created_at<br>- Colunas: [⭐ fixar] [✓ concluir] [Título] [Grupo] [Vencimento] [Prioridade] [Ações]<br>- Estado vazio amigável |
| **TAR-03** | Como usuário, quero marcar tarefa como concluída/pendente | - Checkbox na linha da tarefa<br>- Toggle via AJAX (PATCH)<br>- Visual: tachado + opacity reduzida + badge "Concluída"<br>- Contadores atualizam em tempo real |
| **TAR-04** | Como usuário, quero fixar/desfixar tarefa | - Ícone de alfinete na linha<br>- Fixadas aparecem no topo da sua seção/grupo<br>- Máximo 5 tarefas fixadas por grupo (validação) |
| **TAR-05** | Como usuário, quero editar uma tarefa | - Modal com todos os campos preenchidos<br>- Validações idênticas à criação<br>- Atualização via AJAX |
| **TAR-06** | Como usuário, quero excluir uma tarefa | - Botão lixeira na linha<br>- Confirmação via modal<br>- Exclusão via AJAX (DELETE) |
| **TAR-07** | Como usuário, quero filtrar tarefas | - Filtros combináveis:<br>  - Por grupo (dropdown)<br>  - Por status: Todas / Pendentes / Concluídas<br>  - Por prioridade: Todas / Alta / Média / Baixa<br>  - Por vencimento: Todas / Vencidas / Hoje / Esta semana / Sem data<br>- Filtros aplicados via AJAX (sem reload)<br>- Badge "X filtros ativos" com botão "Limpar" |
| **TAR-08** | Como usuário, quero buscar tarefas por texto | - Input de busca com debounce (300ms)<br>- Busca em título + descrição<br>- Highlight do termo encontrado<br>- Funciona combinado com filtros |
| **TAR-09** | Como usuário, quero adicionar observações a uma tarefa | - Ícone de nota/observação na linha da tarefa (coluna Ações)<br>- Click abre modal com textarea para nova observação + lista das últimas observações<br>- Lista de observações em ordem decrescente de data (mais recente primeiro)<br>- Campo observação: obrigatório, máx 1000 chars<br>- Exibição: autor (single-user = "Você"), data/hora formatada (ex: "15/01/2024 14:30")<br>- Botão "Adicionar" salva via AJAX (POST)<br>- Atualização da lista em tempo real via AJAX |

### 2.3 Dashboard / Visão Geral

| ID | User Story | Critérios de Aceite |
|----|------------|---------------------|
| **DAS-01** | Como usuário, quero ver resumo no topo | - Cards: Total tarefas / Pendentes / Concluídas / Vencidas / Fixadas<br>- Atualização em tempo real via AJAX<br>- Cores: verde (concluídas), vermelho (vencidas), azul (fixadas) |

---

## 3. Requisitos Não-Funcionais

### 3.1 Performance
- **Tempo de resposta AJAX**: < 300ms (p95) para CRUD simples
- **First Contentful Paint**: < 1.5s em desktop (3G rápido)
- **Bundle JS/CSS**: < 100KB gzipped (excluindo jQuery/Tailwind CDN)
- **Queries DB**: < 50ms p95 para queries simples

### 3.2 Usabilidade & Acessibilidade
- **Navegação por teclado**: Tab order lógico, Enter para salvar, Esc para fechar modais
- **ARIA labels**: Em todos os inputs, botões, modais
- **Contraste**: WCAG AA mínimo (4.5:1)
- **Focus visible**: Outline visível em todos os elementos interativos
- **Toast notifications**: Não bloqueantes, auto-dismiss 3s, acessíveis (role="alert")

### 3.3 Segurança
- **CSRF**: Token CSRF em todas as mutações (POST/PATCH/DELETE)
- **XSS**: Escape de output (htmlspecialchars), CSP header
- **SQL Injection**: Prepared statements (PDO) obrigatórios
- **Validação**: Server-side SEMPRE (client-side apenas UX)
- **Rate limiting**: 60 req/min por IP em endpoints de mutação

### 3.4 Compatibilidade
- **Navegadores**: Chrome/Edge/Firefox/Safari (últimas 2 versões)
- **PHP**: 7.4+ (compatível 8.x)
- **MySQL**: 5.7+ (compatível 8.0)
- **Resolução mínima**: 1024x768

### 3.5 Manutenibilidade
- **PSR-12** para código PHP
- **ESLint + Prettier** para JS (config padrão)
- **Comentários PHPDoc** em classes/métodos públicos
- **Sem framework PHP** - vanilla PDO + classes simples

---

## 4. Arquitetura Técnica

### 4.1 Stack Tecnológica
| Camada | Tecnologia | Versão |
|--------|------------|--------|
| Backend | PHP (vanilla, OOP simples) | 7.4+ |
| Database | MySQL | 5.7+ |
| Frontend | HTML5, CSS3, JS (ES6+) | - |
| CSS Framework | Tailwind CSS | via CDN (v3) |
| JS Library | jQuery | 3.7+ via CDN |
| AJAX | Fetch API / jQuery.ajax | Native JSON |
| Icons | Heroicons / Heroicons Outline | Via CDN ou inline SVG |

### 4.2 Estrutura de Diretórios
```
zevia/
├── config/
│   ├── config.php          # Configurações gerais (APP_URL, DB creds, CSRF secret)
│   └── database.php        # Classe Database (PDO singleton)
├── api/
│   ├── router.php          # Roteador único (index.php?route=...)
│   ├── middleware/
│   │   ├── cors.php        # Headers CORS + JSON
│   │   ├── csrf.php        # Validação CSRF token
│   │   └── auth.php        # (futuro) placeholder auth
│   └── controllers/
│       ├── GroupController.php
│       ├── TaskController.php
│       └── DashboardController.php
├── includes/
│   ├── header.php          # <head>, Tailwind CDN, navbar
│   └── footer.php          # jQuery CDN, app.js, </body></html>
├── assets/
│   ├── css/
│   │   └── app.css         # Estilos customizados + componentes
│   └── js/
│       └── app.js          # App principal (jQuery + vanilla JS)
├── database/
│   └── schema.sql          # Schema completo + seeds
├── index.php               # Entry point (inclui header, router, footer)
└── AGENT.md                # Instruções para o agente IA
```

### 4.3 Arquitetura de Requisição
```
index.php?route=api/groups
    → api/router.php
        → middleware/cors.php
        → middleware/csrf.php (exceto GET)
        → controllers/GroupController.php::method()
            → Database::pdo()
            → JSON response
```

### 4.4 Padrões de Código
- **Controllers**: Classes com métodos `index()`, `store()`, `show()`, `update()`, `destroy()`
- **Responses**: JSON padrão `{ success: bool, data: mixed, message?: string, errors?: object }`
- **Erros HTTP**: 200/201/400/404/422/500 com JSON consistente
- **CSRF**: Token em meta tag + header `X-CSRF-Token` em AJAX

---

## 5. Especificação do Banco de Dados

### 5.1 Schema (MySQL 5.7+)

```sql
-- database/schema.sql

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Grupos de tarefas
CREATE TABLE `groups` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(50) NOT NULL,
    `color` VARCHAR(7) NOT NULL DEFAULT '#3B82F6', -- Hex color #RRGGBB
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_groups_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tarefas
CREATE TABLE `tasks` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `group_id` BIGINT UNSIGNED NULL,
    `title` VARCHAR(100) NOT NULL,
    `description` TEXT NULL,
    `is_completed` TINYINT(1) NOT NULL DEFAULT 0,
    `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
    `priority` ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
    `due_date` DATE NULL,
    `completed_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_tasks_group_id` (`group_id`),
    INDEX `idx_tasks_completed` (`is_completed`),
    INDEX `idx_tasks_pinned` (`is_pinned`),
    INDEX `idx_tasks_due_date` (`due_date`),
    INDEX `idx_tasks_priority` (`priority`),
    CONSTRAINT `fk_tasks_group` FOREIGN KEY (`group_id`) REFERENCES `groups` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seeds iniciais
INSERT INTO `groups` (`name`, `color`) VALUES 
    ('Trabalho', '#EF4444'),
    ('Pessoal', '#10B981'),
    ('Estudos', '#3B82F6')
ON DUPLICATE KEY UPDATE name=name;

INSERT INTO `tasks` (`group_id`, `title`, `description`, `priority`, `due_date`) VALUES
    (1, 'Revisar PR #242', 'Revisar PR do João sobre auth', 'high', DATE_ADD(CURDATE(), INTERVAL 1 DAY)),
    (1, 'Deploy em staging', 'Deploy da branch develop', 'medium', DATE_ADD(CURDATE(), INTERVAL 2 DAY)),
    (2, 'Comprar presente aniversário mãe', 'Ela gosta de livros de mistério', 'high', DATE_ADD(CURDATE(), INTERVAL 5 DAY)),
    (3, 'Estudar PHP 8.3 features', 'Named arguments, readonly props', 'medium', NULL),
    (NULL, 'Tarefa sem grupo', 'Exemplo de tarefa sem grupo', 'low', NULL);

-- Observações de tarefas
CREATE TABLE `task_observations` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `task_id` BIGINT UNSIGNED NOT NULL,
    `content` VARCHAR(1000) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_observations_task_id` (`task_id`),
    CONSTRAINT `fk_observations_task` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 5.2 Índices e Performance
- **FK**: `tasks.group_id` → `groups.id` (ON DELETE SET NULL)
- **Índices compostos sugeridos** (se volume > 10k):
  - `(group_id, is_completed, is_pinned, priority, due_date)`
  - `(is_completed, due_date)` para queries de vencidas

---

## 6. Especificação da API (REST-like via POST)

### 6.1 Convenções
- **Base URL**: `/index.php?route=api/`
- **Método**: POST para tudo (simula REST via `action` param) OU router com `$_SERVER['REQUEST_METHOD']`
- **Content-Type**: `application/json`
- **CSRF**: Header `X-CSRF-Token` obrigatório em POST/PATCH/DELETE
- **Response**: `{ success: bool, data: any, message?: string, errors?: object }`

### 6.2 Endpoints

#### Groups
| Método | Rota | Ação | Body | Response |
|--------|------|------|------|----------|
| GET | `/api/groups` | Listar todos | - | `{ success: true, data: Group[] }` |
| POST | `/api/groups` | Criar | `{ name, color? }` | `{ success: true, data: Group }` |
| GET | `/api/groups/{id}` | Buscar um | - | `{ success: true, data: Group }` |
| PATCH | `/api/groups/{id}` | Atualizar | `{ name?, color? }` | `{ success: true, data: Group }` |
| DELETE | `/api/groups/{id}` | Excluir | `{ cascade?: boolean }` | `{ success: true }` |

#### Tasks
| Método | Rota | Ação | Body | Response |
|--------|------|------|------|----------|
| GET | `/api/tasks` | Listar (com filtros) | Query params | `{ success: true, data: Task[] }` |
| POST | `/api/tasks` | Criar | `{ title, description?, group_id?, priority?, due_date? }` | `{ success: true, data: Task }` |
| GET | `/api/tasks/{id}` | Buscar uma | - | `{ success: true, data: Task }` |
| PATCH | `/api/tasks/{id}` | Atualizar | Campos parciais | `{ success: true, data: Task }` |
| PATCH | `/api/tasks/{id}/toggle` | Toggle completo | `{ completed?: bool, pinned?: bool }` | `{ success: true, data: Task }` |
| DELETE | `/api/tasks/{id}` | Excluir | - | `{ success: true }` |

#### Dashboard
| Método | Rota | Ação | Response |
|--------|------|------|----------|
| GET | `/api/dashboard/stats` | Estatísticas | `{ success: true, data: { total, pending, completed, overdue, pinned } }` |

#### Observações
| Método | Rota | Ação | Body | Response |
|--------|------|------|------|----------|
| GET | `/api/tasks/{id}/observations` | Listar observações | - | `{ success: true, data: Observation[] }` |
| POST | `/api/tasks/{id}/observations` | Adicionar observação | `{ content }` | `{ success: true, data: Observation }` |

### 6.3 Query Params para `/api/tasks` (GET)
| Param | Tipo | Descrição |
|-------|------|-----------|
| `group_id` | int\|"null"\|"" | Filtrar por grupo (null = sem grupo, vazio = todos) |
| `status` | "all"\|"pending"\|"completed" | Default: "pending" |
| `priority` | "all"\|"low"\|"medium"\|"high" | Default: "all" |
| `due_filter` | "all"\|"overdue"\|"today"\|"week"\|"none" | Default: "all" |
| `search` | string | Busca textual (title + description) |
| `sort` | "priority"\|"due_date"\|"created_at" | Default: "priority" |
| `order` | "asc"\|"desc" | Default: "desc" |

---

## 7. Especificação de UI/UX
A interface precisa passar uma sensação de segurança e alta conversão.
- **Padrão de Design:** Use estritamente as definições de paleta de cores neutras e microinterações da skill `tailwind-premium-design`.
- **Modo de Saída:** Aplique a skill `token-saver-strict` ao gerar o código para não estourar o contexto durante a criação do componente do carrinho.


### 7.1 Layout Geral (Desktop-first)
```
┌─────────────────────────────────────────────────────────────┐
│ [ícone] Header: Logo "Zevia" | Dashboard Stats (4 cards)           │
├──────────────────┬──────────────────────────────────────────┤
│  Main Content (flex-1)                                      │
│            │ ┌──────────────────────────────────────┐       │
│            │ │ [+ Novo Grupo]        [+ Nova]      │        │
│            │ ├──────────────────────────────────────┤       │
│            │ │   📁 Trabalho (3)          [x]       │      │
│            │ │    |- Desenhar projeto     [x]       │       │
│            │ │    |- Corrigir Tela        [x]       │       │
│            │ │    |- Fazer Proposta         [x]     |       │
│            │ │   📁 Pessoal (2)           [x]       │       │
│            │ │   📁 Estudos (1)           [x]       │       │
│            │ │   📁 Sem Grupo (1)         [x]       │       │
│            │ └──────────────────────────────────────┘       │
│            └────────────────────────────────────────────────┘
```
> **Nota**: App single-user — sem autenticação, sem menu de Logout/Perfil na sidebar.


### 7.2 Componentes Principais

#### Sidebar - Grupos
- **Card do grupo**: Círculo colorido (12px) + Nome + Badge contador
- **Hover**: Mostra botões Editar/Excluir
- **Click**: Filtra tarefas por esse grupo
- **Botão "+ Novo Grupo"**: Abre modal

#### Toolbar Principal
- **Busca**: Input com ícone lupa, debounce 300ms
- **Filtros**: Dropdown com checkboxes múltiplos + badge contador
- **Botão "+ Nova Tarefa"**: Primário (azul), abre modal

#### Lista de Tarefas (Table Desktop / Cards Mobile)
| Coluna | Desktop | Mobile (card) |
|--------|---------|---------------|
| Fixar | Ícone alfinete (toggle) | Badge "📌" no topo |
| Concluir | Checkbox | Checkbox grande |
| Título | Texto (truncate 2 linhas) | Título proeminente |
| Grupo | Badge colorido | Badge colorido |
| Vencimento | Data formatada + badge "vencido" | Ícone calendário + data |
| Prioridade | Badge colorido (vermelho/amarelo/verde) | Badge colorido |
| Ações | Editar / Excluir (icons) | Menu dropdown (3 pontos) |

#### Estados Visuais de Tarefa
- **Normal**: Texto normal
- **Fixada**: Fundo sutil amarelo/âmbar + ícone alfinete
- **Concluída**: Texto tachado + opacity 60% + badge verde
- **Vencida (pendente)**: Texto vermelho + badge "Vencida" vermelho
- **Vencida (concluída)**: Texto tachado cinza + badge "Concluída atrasada"

#### Modais
- **Backend**: Renderizado no HTML (hidden) + JS show/hide
- **Overlay**: Backdrop escuro, click fora = fechar
- **Focus trap**: Tab cycle dentro do modal
- **Esc**: Fecha modal
- **Enter no último campo**: Submete (se válido)

#### Toasts
- **Posição**: Top-right
- **Tipos**: Success (verde), Error (vermelho), Warning (âmbar), Info (azul)
- **Auto-dismiss**: 3s (success/info), 5s (error/warning)
- **Stack**: Múltiplos empilhados

### 7.3 Cores (Tailwind palette)
| Uso | Cor | Hex |
|-----|-----|-----|
| Primary / Grupo default | Blue-500 | #3B82F6 |
| Success / Concluído | Green-500 | #22C55E |
| Warning / Fixado | Amber-500 | #F59E0B |
| Danger / Vencido / Excluir | Red-500 | #EF4444 |
| Prioridade Alta | Red-500 | #EF4444 |
| Prioridade Média | Amber-500 | #F59E0B |
| Prioridade Baixa | Green-500 | #22C55E |
| Grupo Pessoal | Emerald-500 | #10B981 |
| Grupo Estudos | Blue-500 | #3B82F6 |
| Grupo Trabalho | Red-500 | #EF4444 |

---

## 8. Fluxos de Usuário (User Flows)

### 8.1 Fluxo: Primeira vez (Empty State)
1. Usuário acessa `index.php`
2. Sidebar mostra 3 grupos seed + "Sem grupo"
3. Lista de tarefas mostra 5 seeds
4. Dashboard stats mostram contadores
5. Usuário clica "+ Nova Tarefa" → Modal abre
6. Preenche título → Enter → Toast "Tarefa criada" → Lista atualiza

### 8.2 Fluxo: Criar Grupo + Tarefas
1. Sidebar → "+ Novo Grupo"
2. Modal: Nome "Freelance", Cor roxa → "Criar"
3. Toast sucesso → Sidebar atualiza com novo grupo
4. Clica no grupo "Freelance" → Lista filtra (vazia)
5. "+ Nova Tarefa" → Cria 3 tarefas no grupo
6. Contadores atualizam em tempo real

### 8.3 Fluxo: Gestão de Tarefa Completa
1. Lista → Clica checkbox → Tarefa concluída (tachado, verde)
2. Clica alfinete → Tarefa fixada (sobe pro topo, fundo âmbar)
3. Clica editar → Modal abre preenchido → Muda prioridade → Salva
4. Clica excluir → Modal confirma → Exclui → Toast

### 8.4 Fluxo: Filtros Combinados
1. Toolbar → Filtros → Marca "Alta" + "Vencidas" + Grupo "Trabalho"
2. Badge "3 filtros ativos" aparece
3. Lista atualiza via AJAX (spinner sutil)
4. Clica "Limpar" → Todos filtros resetam → Lista completa

---

## 9. Critérios de Aceite Gerais (Definition of Done)

### Por Feature
- [ ] Funciona via AJAX (sem reload completo)
- [ ] Validação client-side + server-side
- [ ] Feedback visual (loading, toast, estados vazios)
- [ ] Acessibilidade: teclado, ARIA, contraste
- [ ] Responsivo: desktop ≥1024px, tablet 768-1023px, mobile <768px
- [ ] Sem erros no console (JS/PHP)
- [ ] SQL sem N+1 queries
- [ ] CSRF token validado em mutações

### Por Página/Componente
- [ ] `index.php` carrega < 1.5s (FCP)
- [ ] Sidebar: grupos carregam via AJAX no load
- [ ] Lista tarefas: carrega via AJAX com filtros default
- [ ] Dashboard stats: carrega via AJAX paralelo
- [ ] Modais: abrem/fecham sem bugs de foco/backdrop
- [ ] Toasts: não acumulam infinitamente, acessíveis

---

## 10. Riscos e Mitigações

| Risco | Probabilidade | Impacto | Mitigação |
|-------|---------------|---------|-----------|
| PHP 7.4 EOL (nov/2022) | Alta | Médio | Código compatível 8.x, evitar features deprecated |
| MySQL 5.7 EOL (out/2023) | Alta | Médio | Queries compatíveis 8.0, evitar features deprecated |
| jQuery/Tailwind CDN indisponível | Baixa | Alto | Fallback local opcional, CSP allowlist |
| CSRF token expiration | Média | Alto | Token em meta tag, refresh via AJAX se 419 |
| N+1 queries em listagem | Média | Médio | JOINs otimizados, índices compostos |
| XSS via description/title | Baixa | Crítico | `htmlspecialchars` em output, CSP |

---

## 11. Métricas de Sucesso (KPIs)

| Métrica | Meta |
|---------|------|
| Tempo para criar 1ª tarefa | < 30s |
| Tempo médio resposta AJAX | < 200ms |
| Taxa de erro JS (console) | 0% |
| Taxa de erro PHP (5xx) | < 0.1% |
| Lighthouse Performance | > 90 |
| Lighthouse Accessibility | > 95 |
| Lighthouse Best Practices | > 90 |

---

## 12. Roadmap / Fases

### Fase 1 - MVP (Esta implementação)
- [x] PRD aprovado
- [ ] Setup projeto + DB + API router
- [ ] CRUD Grupos (API + UI)
- [ ] CRUD Tarefas (API + UI)
- [ ] Dashboard stats
- [ ] Filtros + Busca
- [ ] Modais + Toasts + Validações
- [ ] Empty states + Loading states
- [ ] Responsivo + Acessibilidade básica
- [ ] Testes manuais + Bug fixes

### Fase 2 - Pós-MVP (Futuro)
- [ ] Autenticação simples (login único, session)
- [ ] Drag & drop para reordenar tarefas/grupos
- [ ] Tema escuro/claro
- [ ] Atalhos de teclado globais
- [ ] Export/Import JSON
- [ ] PWA (manifest + service worker)

---

## 13. Apêndices

### A. Convenções de Código
- **PHP**: PSR-12, strict_types=1, tipagem estrita onde possível
- **JS**: ES6+, const/let, arrow functions, async/await
- **CSS**: Tailwind utility-first, custom CSS apenas para componentes complexos
- **DB**: snake_case tabelas/colunas, PK `id` BIGINT UNSIGNED
- **API**: snake_case JSON, timestamps ISO 8601

### B. Configuração de Ambiente (config/config.php)
```php
<?php
return [
    'app' => [
        'name' => 'Zevia',
        'url' => 'http://localhost:8000',
        'debug' => true,
        'csrf_secret' => 'generate-random-32-chars',
    ],
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'zevia',
        'user' => 'zevia_user',
        'pass' => 'secure_password',
        'charset' => 'utf8mb4',
    ],
];
```

### C. Headers de Segurança Recomendados (nginx/Apache/PHP)
```php
// No index.php ou bootstrap
header('Content-Security-Policy: default-src \'self\'; script-src \'self\' \'unsafe-inline\' https://cdn.tailwindcss.com https://code.jquery.com; style-src \'self\' \'unsafe-inline\' https://cdn.tailwindcss.com; font-src https://cdn.tailwindcss.com; connect-src \'self\';');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
```