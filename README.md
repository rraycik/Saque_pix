# SaquePix - Plataforma de Conta Digital

Plataforma de conta digital que permite ao usuário realizar saque PIX do saldo disponível.

> 📚 **[Ver Índice Completo da Documentação](INDEX.md)** - Navegue por toda a documentação disponível

## 🛠 Tecnologias Utilizadas

- **Docker & Docker Compose** - Containerização completa da aplicação
- **PHP 8.1** - Linguagem de programação
- **Hyperf 3.1** - Framework PHP assíncrono de alta performance
- **MySQL 8.0** - Banco de dados relacional
- **Mailhog** - Servidor SMTP para testes de email
- **Swoole** - Motor de corrotinas para alta performance

## 📋 Requisitos

- Docker
- Docker Compose

## 🚀 Como Executar

### 1. Clone o repositório e entre no diretório

```bash
cd saque-pix
```

### 2. Copie o arquivo de ambiente

```bash
cp .env.example .env
```

### 3. Inicie os containers

```bash
docker-compose up -d
```

### 4. Instale as dependências

```bash
docker-compose exec hyperf composer install
```

### 5. Execute as migrations

```bash
docker-compose exec hyperf php bin/hyperf.php migrate
```

### 6. Acesse a aplicação

- **API**: http://localhost:9501
- **Mailhog (Interface de Email)**: http://localhost:8025

## 📊 Estrutura do Banco de Dados

### Tabela: account
- `id` (UUID) - Identificador único da conta
- `name` (string) - Nome do titular
- `balance` (decimal) - Saldo disponível
- `created_at`, `updated_at` - Timestamps

### Tabela: account_withdraw
- `id` (UUID) - Identificador único do saque
- `account_id` (UUID) - Referência à conta
- `method` (string) - Método de saque (PIX)
- `amount` (decimal) - Valor do saque
- `scheduled` (boolean) - Se é agendado
- `scheduled_for` (datetime) - Data/hora do agendamento
- `done` (boolean) - Se foi processado
- `error` (boolean) - Se houve erro
- `error_reason` (string) - Motivo do erro
- `created_at`, `updated_at` - Timestamps

### Tabela: account_withdraw_pix
- `account_withdraw_id` (UUID) - Referência ao saque
- `type` (string) - Tipo da chave PIX
- `key` (string) - Chave PIX
- `created_at`, `updated_at` - Timestamps

## 🔌 API Endpoints

### POST /account/{accountId}/balance/withdraw

Realiza um saque PIX da conta.

**Request Body:**
```json
{
  "method": "PIX",
  "pix": {
    "type": "email",
    "key": "fulano@email.com"
  },
  "amount": 150.75,
  "schedule": null
}
```

**Para saque agendado:**
```json
{
  "method": "PIX",
  "pix": {
    "type": "email",
    "key": "fulano@email.com"
  },
  "amount": 150.75,
  "schedule": "2026-01-01 15:00"
}
```

**Response (Sucesso):**
```json
{
  "success": true,
  "message": "Withdrawal processed successfully",
  "data": {
    "id": "uuid",
    "account_id": "uuid",
    "method": "PIX",
    "amount": 150.75,
    "scheduled": false,
    "scheduled_for": null,
    "done": true,
    "pix": {
      "type": "email",
      "key": "fulano@email.com"
    }
  }
}
```

**Response (Erro):**
```json
{
  "success": false,
  "message": "Insufficient balance",
  "code": 400
}
```

## 📧 Notificações por Email

Após cada saque processado, um email é enviado automaticamente para a chave PIX (email) informada, contendo:
- Data e hora do saque
- Valor sacado
- Dados da chave PIX

Os emails podem ser visualizados no Mailhog: http://localhost:8025

## ⏰ Processamento de Saques Agendados

Um cron job executa a cada minuto para processar saques agendados pendentes. O cron:
- Verifica saques com `scheduled=true`, `done=false` e `scheduled_for <= now()`
- Valida se há saldo suficiente no momento do processamento
- Processa o saque ou registra erro de saldo insuficiente
- Envia email de notificação

## 🏗 Arquitetura e Decisões Técnicas

### 1. Strategy Pattern para Métodos de Saque

Implementei o **Strategy Pattern** para os métodos de saque, permitindo fácil expansão:

```
WithdrawStrategyInterface
├── PixWithdrawStrategy (implementado)
├── TedWithdrawStrategy (futuro)
└── BankTransferStrategy (futuro)
```

**Vantagens:**
- Adicionar novos métodos de saque sem modificar código existente (Open/Closed Principle)
- Cada estratégia encapsula sua lógica específica
- Facilita testes unitários

### 2. Repository Pattern

Separação entre lógica de negócio (Services) e acesso a dados (Repositories):
- `AccountRepository` - Operações de conta
- `WithdrawRepository` - Operações de saque

**Vantagens:**
- Facilita testes com mocks
- Centraliza queries do banco
- Permite trocar implementação de persistência

### 3. Transações e Locks para Concorrência

**Problema:** Múltiplas requisições simultâneas podem causar race conditions no saldo.

**Solução:** Uso de `lockForUpdate()` em transações:

```php
Db::transaction(function () use ($accountId, $amount) {
    $account = Db::table('account')
        ->where('id', $accountId)
        ->lockForUpdate()
        ->first();
    
    // Validação e atualização atômica
});
```

**Vantagens:**
- Garante consistência do saldo
- Previne saldo negativo
- Compatível com escalabilidade horizontal (lock no banco)

### 4. Observabilidade

Implementado logging estruturado em todos os pontos críticos:
- Início e fim de operações
- Erros com stack trace
- Métricas de processamento

**Logs incluem:**
- `withdraw_id`, `account_id` para rastreamento
- Timestamps automáticos
- Níveis apropriados (info, warning, error)

### 5. Segurança

**Validações implementadas:**
- Verificação de existência da conta
- Validação de saldo antes do saque
- Validação de formato de email PIX
- Validação de data de agendamento (não pode ser no passado)
- Validação de valor (deve ser > 0)

**Prevenção de ataques:**
- Sem exposição de stack traces em produção
- Validação de UUID nos parâmetros
- Prepared statements (proteção contra SQL injection)

### 6. Performance

**Otimizações:**
- Uso de Swoole para processamento assíncrono
- Pool de conexões do banco (configurável)
- Índices nas colunas mais consultadas
- Cron otimizado com query única para buscar saques pendentes

**Configurações de Pool:**
```php
'pool' => [
    'min_connections' => 1,
    'max_connections' => 10,
    'connect_timeout' => 10.0,
    'wait_timeout' => 3.0,
]
```

### 7. Escalabilidade Horizontal

**Compatibilidade garantida:**
- Locks no banco (não em memória local)
- Stateless (sem sessões em memória)
- Cron pode rodar em múltiplas instâncias (lock de linha previne duplicação)
- Sem dependência de filesystem compartilhado

**Para escalar:**
```bash
docker-compose up -d --scale hyperf=3
```

### 8. Dockerização Completa

**Serviços isolados:**
- `hyperf` - Aplicação principal
- `mysql` - Banco de dados
- `mailhog` - Servidor de email
- `cron` - Processamento de agendamentos

**Vantagens:**
- Ambiente reproduzível
- Fácil deploy
- Isolamento de dependências

## 🧪 Testando a Aplicação

### 1. Criar uma conta de teste

```bash
docker-compose exec mysql mysql -uhyperf -phyperf123 saque_pix -e "
INSERT INTO account (id, name, balance, created_at, updated_at) 
VALUES (
  '550e8400-e29b-41d4-a716-446655440000',
  'João Silva',
  1000.00,
  NOW(),
  NOW()
);"
```

### 2. Realizar um saque imediato

```bash
curl -X POST http://localhost:9501/account/550e8400-e29b-41d4-a716-446655440000/balance/withdraw \
  -H "Content-Type: application/json" \
  -d '{
    "method": "PIX",
    "pix": {
      "type": "email",
      "key": "joao@email.com"
    },
    "amount": 150.75,
    "schedule": null
  }'
```

### 3. Realizar um saque agendado

```bash
curl -X POST http://localhost:9501/account/550e8400-e29b-41d4-a716-446655440000/balance/withdraw \
  -H "Content-Type: application/json" \
  -d '{
    "method": "PIX",
    "pix": {
      "type": "email",
      "key": "joao@email.com"
    },
    "amount": 100.00,
    "schedule": "2026-12-31 23:59:00"
  }'
```

### 4. Verificar emails no Mailhog

Acesse http://localhost:8025 para ver os emails enviados.

### 5. Verificar logs

```bash
docker-compose exec hyperf tail -f runtime/logs/hyperf.log
```

### 6. Verificar saldo da conta

```bash
docker-compose exec mysql mysql -uhyperf -phyperf123 saque_pix -e "
SELECT * FROM account WHERE id = '550e8400-e29b-41d4-a716-446655440000';"
```

### 7. Verificar saques realizados

```bash
docker-compose exec mysql mysql -uhyperf -phyperf123 saque_pix -e "
SELECT w.*, p.type, p.key 
FROM account_withdraw w 
LEFT JOIN account_withdraw_pix p ON w.id = p.account_withdraw_id 
WHERE w.account_id = '550e8400-e29b-41d4-a716-446655440000';"
```

## 🔄 Comandos Úteis

### Ver logs da aplicação
```bash
docker-compose logs -f hyperf
```

### Ver logs do cron
```bash
docker-compose logs -f cron
```

### Acessar o container
```bash
docker-compose exec hyperf sh
```

### Executar migrations
```bash
docker-compose exec hyperf php bin/hyperf.php migrate
```

### Resetar banco de dados
```bash
docker-compose exec hyperf php bin/hyperf.php migrate:rollback
docker-compose exec hyperf php bin/hyperf.php migrate
```

### Parar os containers
```bash
docker-compose down
```

### Parar e remover volumes
```bash
docker-compose down -v
```

## 📝 Possíveis Melhorias Futuras

1. **Autenticação e Autorização**
   - JWT tokens
   - Rate limiting
   - API keys

2. **Novos Métodos de Saque**
   - TED
   - Transferência bancária
   - Outros tipos de chave PIX (CPF, telefone, chave aleatória)

3. **Webhooks**
   - Notificar sistemas externos sobre saques
   - Callbacks de confirmação

4. **Filas Assíncronas**
   - Processar saques em background com Redis/RabbitMQ
   - Retry automático em caso de falha

5. **Métricas e Monitoramento**
   - Prometheus + Grafana
   - Health checks
   - Alertas

6. **Testes Automatizados**
   - Unit tests
   - Integration tests
   - E2E tests

7. **Cache**
   - Redis para cache de consultas frequentes
   - Cache de saldo (com invalidação)

8. **Auditoria**
   - Log de todas as operações
   - Histórico de alterações de saldo

## 📄 Licença

MIT

## 👤 Autor

Desenvolvido como projeto de demonstração de habilidades técnicas.
