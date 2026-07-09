---
name: env-first-db-strategy
description: Always verify available PDO drivers and DB servers BEFORE choosing a database strategy — prevents wasted work adapting code for unavailable drivers
source: auto-skill
extracted_at: '2026-07-03T14:12:11.606Z'
---

# Environment-First DB Strategy

## Quando usar

Sempre que iniciar um projeto PHP que precisa de banco de dados, ou quando o DB strategy mudar (MySQL → SQLite, etc.). Aplica-se **antes** de escrever qualquer código de adaptação.

## Regra principal

**Verifique o ambiente primeiro.** Nunca assuma que um driver ou server está disponível. O custo de adaptação é alto (schema, config, controllers, queries), e descobrir que o driver não existe depois de adaptar tudo é desperdício significativo.

## Procedimento

### 1. Verificar drivers PDO disponíveis

```bash
# Método mais confiável — lista drivers PDO reais
php -r "print_r(PDO::getAvailableDrivers());"

# Alternativa — lista módulos PHP
php -m | grep -i pdo
```

O resultado mostra exatamente quais drivers estão carregados. Exemplo:
```
Array ( [0] => mysql )    # apenas MySQL disponível — SQLite não
```

### 2. Verificar DB server

```bash
# MySQL server
systemctl status mysql 2>&1 | head -3
which mysql && mysql --version

# SQLite CLI
which sqlite3 && sqlite3 --version
```

### 3. Decidir estratégia baseado nos resultados

| PDO Drivers Disponíveis | DB Server | Decisão |
|------------------------|-----------|---------|
| mysql | MySQL rodando | ✅ MySQL — seguir PRD original |
| mysql | MySQL não rodando | ⚠️ Pedir usuário instalar MySQL server (php driver já ok) |
| sqlite | SQLite CLI ok | ✅ SQLite — adaptar |
| sqlite + mysql | Ambos ok | Preferir MySQL se PRD especifica MySQL |
| nenhum driver | — | ❌ Pedir instalação de driver PHP (sudo apt install phpX.Y-sqlite3 ou phpX.Y-mysql) |

### 4. Antes de adaptar, confirmar com usuário

Se o DB desejado não está disponível, apresentar opções claras:
- **Instalar manualmente**: usuário roda `sudo apt install ...`
- **Alternativa**: usar outro DB que já tem driver
- **Configurar manualmente**: usuário instala e avisa

**Nunca** comece adaptação de código sem confirmar que o driver está funcional.

## Padrões observados na prática

- **Driver ausente após apt install**: Pacote `sqlite3` CLI pode estar instalado mas `php7.4-sqlite3` (PDO driver) não. Verificar ambos separadamente.
- **php -m ≠ PDO::getAvailableDrivers()**: `php -m` lista módulos compilados, mas `PDO::getAvailableDrivers()` é mais preciso para verificar quais drivers PDO estão realmente funcionais.
- **Sudo sem password**: Em ambientes sem acesso root, não é possível instalar pacotes. Pedir ao usuário para instalar manualmente.
- **Adaptação custosa**: Migrar MySQL → SQLite requer alterar config, schema (syntax diferente), Database class (PRAGMAs), controllers (date functions, UNIQUE errors, manual updated_at), e controllers (CURDATE bindings). Reverter depois é mais trabalho. Verificar primeiro economiza tempo.
- **MySQL server vs driver**: `php7.4-mysql` (PDO driver) pode estar instalado sem `mysql-server`. Driver funciona mas não consegue conectar sem o server rodando.
- **MySQL portas — protocolo diferente**: Porta **3306** é MySQL classic protocol (pdo_mysql/mysqli). Porta **33060** é MySQL X Protocol (mysqlx) — PDO/mysqli **não funciona** na 33060. Erro típico: `SQLSTATE[HY000] [2006] MySQL server has gone away` + `Error while reading greeting packet`. TCP connect sucede mas o protocolo é incompatível. Sempre tentar porta 3306 para PDO/mysqli.
- **"Server has gone away" na conexão inicial**: Não significa que o servidor caiu — frequentemente indica protocolo/porta errada. Verificar porta (3306 classic vs 33060 X Protocol) antes de assumir que o MySQL está offline.
