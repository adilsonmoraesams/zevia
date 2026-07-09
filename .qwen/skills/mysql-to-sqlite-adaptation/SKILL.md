---
name: mysql-to-sqlite-adaptation
description: Adapt a PHP PDO application from MySQL to SQLite — covers config, schema, controllers, and date function differences
source: auto-skill
extracted_at: '2026-07-03T13:58:16.993Z'
---

# MySQL → SQLite Adaptation for PHP PDO Apps

## Quando usar

Quando o MySQL server não está disponível na máquina de desenvolvimento e o usuário opta por usar SQLite como banco local. Aplica-se a projetos PHP vanilla com PDO.

**⚠️ Importante:** Antes de começar qualquer adaptação, verifique se o driver PDO SQLite está realmente disponível (passo 1). Se não estiver, não comece a adaptação — peça ao usuário para instalar manualmente ou escolher outra alternativa.

## Procedimento

### 1. Verificar ambiente (CRÍTICO — faça PRIMEIRO)

```bash
php -m | grep -i sqlite   # verificar driver PDO SQLite
which sqlite3              # verificar CLI sqlite3
```
Se ambos ausentes, pedir ao usuário para instalar manualmente:
```bash
sudo apt install -y php7.4-sqlite3 sqlite3
```

### 2. Adaptar config

- Remover credenciais MySQL (host, port, user, pass, charset)
- Substituir por caminho do arquivo SQLite:
```php
'db' => ['path' => __DIR__ . '/../database/zevia.sqlite'],
```

### 3. Adaptar Database class

- DSN: `'sqlite:' . $path` (sem user/pass)
- Adicionar PRAGMAS essenciais após conexão:
```php
self::$instance->exec('PRAGMA foreign_keys = ON');
self::$instance->exec('PRAGMA journal_mode = WAL');
```
- `PRAGMA foreign_keys = ON` é **obrigatório** — SQLite não enforce FKs por default

### 4. Adaptar schema.sql

| MySQL | SQLite |
|-------|--------|
| `BIGINT UNSIGNED AUTO_INCREMENT` | `INTEGER PRIMARY KEY AUTOINCREMENT` |
| `VARCHAR(n)` | `TEXT` ou `VARCHAR(n)` (SQLite aceita mas ignora length) |
| `ENUM('a','b','c')` | `TEXT CHECK(column IN ('a','b','c'))` |
| `TINYINT(1)` | `INTEGER` |
| `TIMESTAMP DEFAULT CURRENT_TIMESTAMP` | `TEXT DEFAULT (datetime('now','localtime'))` |
| `ON UPDATE CURRENT_TIMESTAMP` | **Não existe** — manual via PHP `updated_at = datetime('now','localtime')` |
| `ENGINE=InnoDB CHARSET=utf8mb4` | **Não existe** — remover |
| `SET NAMES utf8mb4` | **Não existe** — remover |
| `SET FOREIGN_KEY_CHECKS` | `PRAGMA foreign_keys = ON/OFF` |
| `INSERT ... ON DUPLICATE KEY UPDATE` | `INSERT OR IGNORE` ou `INSERT OR REPLACE` |
| `CURDATE()` | `date('now')` |
| `DATE_ADD(CURDATE(), INTERVAL n DAY)` | `date('now', '+n day')` |
| `NOW()` | `datetime('now','localtime')` |

### 5. Adaptar controllers

**Campos de data em UPDATE:**
- MySQL: `updated_at` auto-update via `ON UPDATE CURRENT_TIMESTAMP`
- SQLite: adicionar `updated_at = datetime('now', 'localtime')` em cada UPDATE

**Funções de data em queries:**
- `CURDATE()` → usar `date('Y-m-d')` em PHP e passar como binding
- `DATE_ADD(CURDATE(), INTERVAL n DAY)` → calcular em PHP: `date('Y-m-d', strtotime('+n days'))`

**Erro UNIQUE:**
- MySQL: `$e->getCode() === '23000'`
- SQLite: `strpos($e->getMessage(), 'UNIQUE constraint') !== false`

**Dashboard stats com overdue:**
- MySQL: `due_date < CURDATE()` inline
- SQLite: passar `$today = date('Y-m-d')` como binding param

### 6. Criar o banco

Usar PHP para executar schema (sqlite3 CLI pode não existir):
```php
$pdo = Database::pdo();
$schema = file_get_contents('database/schema.sql');
$pdo->exec($schema);
```

Ou usar CLI sqlite3 se disponível:
```bash
sqlite3 database/zevia.sqlite < database/schema.sql
```

### 7. Verificar funcionamento

```bash
php -r "
require 'config/database.php';
$pdo = Database::pdo();
echo $pdo->query('SELECT COUNT(*) FROM groups')->fetchColumn() . ' groups';
"
```

## Padrões observados

- **Sem ON UPDATE**: SQLite não tem trigger automático para `updated_at`. Toda query UPDATE precisa incluir `datetime('now','localtime')` explicitamente.
- **FK enforcement**: Sem `PRAGMA foreign_keys = ON`, `ON DELETE SET NULL` e `ON DELETE CASCADE` são ignorados.
- **Date comparisons**: SQLite armazena dates como TEXT. Comparações funcionam se formato é ISO 8601 (YYYY-MM-DD). Passar datas como bindings PHP é mais seguro que funções SQLite.
- **ENUM → CHECK**: CHECK constraint funciona em SQLite mas é menos robusto que MySQL ENUM. Validação server-side em PHP é essencial.
