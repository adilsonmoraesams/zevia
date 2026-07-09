---
name: php-vanilla-api-routing
description: Pattern for separating API routes from page rendering in a PHP vanilla app using the built-in server — prevents API requests returning HTML
source: auto-skill
extracted_at: '2026-07-03T15:20:38.829Z'
---

# PHP Vanilla API Routing Pattern

## Quando usar

Quando criar uma aplicação PHP vanilla (sem framework) que serve tanto uma página HTML quanto endpoints API via `index.php?route=...`. Aplica-se especialmente ao PHP built-in server (`php -S`).

## O problema

Se `index.php` é o entry point único, ele renderiza HTML para **todas** as requisições — inclusive as de API. O resultado é que `curl /index.php?route=api/groups` retorna a página HTML completa com `<head>`, `<body>`, etc., вместо do JSON esperado.

## Solução

### Topo do `index.php` — separar rotas API antes de renderizar HTML

```php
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
<!-- ... HTML da página ... -->
<?php require_once __DIR__ . '/includes/footer.php'; ?>
```

### Estrutura do router (`api/router.php`)

O router deve:

1. **Incluir CORS middleware** — `require_once __DIR__ . '/middleware/cors.php'` (headers JSON/CORS)
2. **Incluir CSRF middleware** — `require_once __DIR__ . '/middleware/csrf.php'` (validação em mutações)
3. **Parsear a rota** — extrair segments de `$_GET['route']`: `api/groups`, `api/tasks/5`, `api/tasks/5/toggle`, etc.
4. **Dispatchar ao controller** — instanciar e chamar método correto baseado em method + path
5. **Função helper `json_response()`** — definir no router para usar em todos os controllers:

```php
function json_response(int $code, array $data): void
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
```

### Ordem dos includes

A ordem importa — o router precisa definir `json_response()` e `get_json_body()` **antes** dos controllers:

```
router.php:
  1. require config/database.php
  2. require middleware/cors.php (headers)
  3. require middleware/csrf.php (classe)
  4. require middleware/auth.php
  5. require controllers/* (usam json_response e get_json_body)
  6. definir json_response(), get_json_body()
  7. definir router() e executar
```

⚠️ **Erro comum**: Definir `json_response()` depois dos includes dos controllers faz os controllers falhar porque a função ainda não existe quando o arquivo é carregado.

### Correct order: definir helper functions BEFORE requiring controllers

```php
// DEFINIR PRIMEIRO
function json_response(int $code, array $data): void { ... }
function get_json_body(): array { ... }
function get_path_segments(): array { ... }

// DEPOIS INCLUDES
require_once __DIR__ . '/controllers/GroupController.php';
require_once __DIR__ . '/controllers/TaskController.php';
// ...
```

## PHP Built-in Server

Iniciar com:
```bash
php -S localhost:8000 -t /home/dil/projetos/zevia
```

O `-t` flag define o document root. Sem ele, o servidor pode não encontrar os arquivos corretamente.

## Padrões observados

- **Sem separação = API retorna HTML**: Se index.php não diferencia rotas API, curl retorna página completa com status 200 — parece funcionar mas está errado.
- **exit() é obrigatório**: Sem `exit` após `router.php`, o PHP continua executando e renderiza o HTML da página abaixo do JSON.
- **CORS headers duplicados**: Se `cors.php` e `router.php` ambos enviam headers, pode causar conflito. Manter CORS headers apenas no middleware.
- **500 vazio = erro no router**: Se curl retorna corpo vazio com status 500, o PHP está crashando antes de enviar output. Verificar erros com `php -r` direct testing.
