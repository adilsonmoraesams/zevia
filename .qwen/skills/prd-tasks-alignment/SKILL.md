---
name: prd-tasks-alignment
description: Procedure for analyzing a PRD against a TASKS file to find gaps, inconsistencies, and keep both documents synchronized
source: auto-skill
extracted_at: '2026-07-03T13:36:51.186Z'
---

# PRD-TASKS Alignment

## Quando usar

Sempre que o usuário pedir para verificar se o arquivo de tarefas está de acordo com o PRD, ou quando houver mudanças significativas no PRD que precisam ser refletidas nas tarefas.

## Procedimento

### 1. Ler ambos os arquivos

Leia o PRD completo e o TASKS.md completo. Use `read_file` para obter todo o conteúdo.

### 2. Mapear requisitos do PRD → tarefas

Para cada requisito funcional do PRD (identificado por IDs como TAR-01, GRU-02, DAS-01, etc.), verifique:

- **Existe uma tarefa correspondente?** Se não, é um gap.
- **A tarefa cobre todos os critérios de aceite?** Se não, a tarefa está incompleta.
- **A descrição da tarefa é fiel ao PRD?** Se não, há inconsistência.

### 3. Verificar elementos comuns

| Elemento | O que verificar |
|----------|-----------------|
| Schema do DB | Todas as tabelas/colunas do PRD estão nas tarefas? |
| Endpoints API | Todos os endpoints do PRD têm tarefa de implementação? |
| Validações | Validações específicas (máx chars, máx fixadas, etc.) estão nas tarefas? |
| UI/UX | Modais, toasts, estados visuais, ordenação, filtros estão nas tarefas? |
| Fluxos de usuário | Cada fluxo do PRD está coberto nos testes manuais? |
| Regras de negócio | Regras como confirmação dupla, cascade delete, rate limiting estão nas tarefas? |

### 4. Verificar inconsistências conceituais

- App é single-user mas tarefas mencionam auth/logout? → **Remover**
- PRD não tem sidebar mas tarefas mencionam sidebar? → **Corrigir**
- Tarefas mencionam features fora do escopo (i18n, PWA, testes e2e)? → **Remover**

### 5. Atualizar os arquivos

- **TASKS.md**: Adicionar tarefas faltantes, corrigir descrições inconsistentes, agrupar por fases do PRD
- **PRD.md**: Se durante a análise encontrar erros no PRD (wireframes desatualizados, schemas incompletos), corrigir também
- Manter ambos em **português** se o usuário preferir

### 6. Comunicar gaps encontrados

Apresente uma tabela com:
- ID do gap
- Descrição do problema
- Referência no PRD
- Severidade (Alta/Média/Baixa)
- Sugestão de correção

## Padrões observados na prática

- **Observações (TAR-09)**: Frequentemente esquecida — requer tabela nova no schema + 2 endpoints API + modal no frontend
- **Confirmação dupla na exclusão de grupo com tarefas (GRU-04)**: Detalhe de UX que precisa de tarefa explícita
- **Máximo de itens fixados (TAR-04)**: Validação server-side que deve estar na tarefa do controller
- **Ordenação composta**: Se o PRD define ordem específica (fixadas → prioridade → vencimento → created_at), deve estar na tarefa de listagem
- **Badge de filtros ativos + botão limpar**: Componente de UI que precisa de tarefa explícita
