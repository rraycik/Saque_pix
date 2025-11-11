# Arquitetura do Sistema SaquePix

## Visão Geral

O SaquePix é uma plataforma de conta digital construída com foco em **performance**, **observabilidade**, **escalabilidade horizontal** e **segurança**.

## Diagrama de Componentes

```
┌─────────────────────────────────────────────────────────────┐
│                         Cliente                              │
└────────────────────────┬────────────────────────────────────┘
                         │ HTTP/JSON
                         ▼
┌─────────────────────────────────────────────────────────────┐
│                    Load Balancer                             │
│                   (Nginx/HAProxy)                            │
└────────────────────────┬────────────────────────────────────┘
                         │
        ┌────────────────┼────────────────┐
        ▼                ▼                ▼
┌──────────────┐  ┌──────────────┐  ┌──────────────┐
│   Hyperf     │  │   Hyperf     │  │   Hyperf     │
│  Instance 1  │  │  Instance 2  │  │  Instance N  │
└──────┬───────┘  └──────┬───────┘  └──────┬───────┘
       │                 │                 │
       └─────────────────┼─────────────────┘
                         │
        ┌────────────────┼────────────────┐
        ▼                ▼                ▼
┌──────────────┐  ┌──────────────┐  ┌──────────────┐
│    MySQL     │  │   Mailhog    │  │    Redis     │
│   (Master)   │  │   (SMTP)     │  │   (Cache)    │
└──────────────┘  └──────────────┘  └──────────────┘
```

## Camadas da Aplicação

### 1. Controller Layer
**Responsabilidade:** Receber requisições HTTP, validar entrada básica, chamar serviços

```
app/Controller/
├── AbstractController.php
├── IndexController.php
└── WithdrawController.php
```

**Características:**
- Thin controllers (lógica mínima)
- Validação de entrada
- Formatação de resposta
- Logging de requisições

### 2. Service Layer
**Responsabilidade:** Lógica de negócio, orquestração de operações

```
app/Service/
├── WithdrawService.php
├── EmailService.php
└── Withdraw/
    ├── WithdrawStrategyInterface.php
    ├── PixWithdrawStrategy.php
    └── WithdrawStrategyFactory.php
```

**Características:**
- Validações de negócio
- Transações
- Coordenação entre repositories
- Aplicação de regras

### 3. Repository Layer
**Responsabilidade:** Acesso a dados, queries, persistência

```
app/Repository/
├── AccountRepository.php
└── WithdrawRepository.php
```

**Características:**
- Abstração do banco de dados
- Queries otimizadas
- Locks e transações
- Sem lógica de negócio

### 4. Model Layer
**Responsabilidade:** Representação de entidades, relacionamentos

```
app/Model/
├── Model.php
├── Account.php
├── AccountWithdraw.php
└── AccountWithdrawPix.php
```

## Padrões de Design Implementados

### 1. Strategy Pattern

**Problema:** Diferentes métodos de saque (PIX, TED, transferência) com lógicas distintas

**Solução:** Interface `WithdrawStrategyInterface` com implementações específicas

```php
interface WithdrawStrategyInterface {
    public function process(AccountWithdraw $withdraw): bool;
    public function getMethod(): string;
    public function validate(array $data): array;
}
```

**Vantagens:**
- Open/Closed Principle
- Fácil adição de novos métodos
- Testabilidade

### 2. Repository Pattern

**Problema:** Acoplamento entre lógica de negócio e acesso a dados

**Solução:** Repositories como camada de abstração

**Vantagens:**
- Facilita testes (mocks)
- Centraliza queries
- Permite trocar implementação

### 3. Dependency Injection

**Implementação:** Hyperf DI Container com atributos PHP 8

```php
class WithdrawService {
    #[Inject]
    protected AccountRepository $accountRepository;
    
    #[Inject]
    protected LoggerInterface $logger;
}
```

**Vantagens:**
- Baixo acoplamento
- Testabilidade
- Configuração centralizada

## Garantias de Consistência

### 1. Transações de Banco de Dados

Todas as operações críticas usam transações:

```php
Db::transaction(function () {
    // 1. Lock da linha
    $account = Db::table('account')
        ->where('id', $accountId)
        ->lockForUpdate()
        ->first();
    
    // 2. Validação
    if ($account->balance < $amount) {
        throw new BusinessException('Insufficient balance');
    }
    
    // 3. Atualização atômica
    Db::table('account')
        ->where('id', $accountId)
        ->update(['balance' => $account->balance - $amount]);
});
```

### 2. Pessimistic Locking

**Problema:** Race conditions em operações concorrentes

**Solução:** `lockForUpdate()` para bloquear linha durante transação

**Cenário:**
```
T1: BEGIN TRANSACTION
T1: SELECT * FROM account WHERE id=X FOR UPDATE  -- Lock
T2: BEGIN TRANSACTION
T2: SELECT * FROM account WHERE id=X FOR UPDATE  -- Aguarda T1
T1: UPDATE account SET balance=... WHERE id=X
T1: COMMIT                                        -- Release lock
T2: -- Agora pode prosseguir com dados atualizados
```

### 3. Validações em Múltiplas Camadas

1. **Controller:** Validação de formato
2. **Service:** Validação de regras de negócio
3. **Repository:** Validação de constraints do banco

## Escalabilidade Horizontal

### Características Stateless

✅ **Sem sessões em memória**
- Cada requisição é independente
- Autenticação via tokens (JWT - futuro)

✅ **Sem cache local**
- Cache em Redis (compartilhado)
- Invalidação coordenada

✅ **Locks no banco**
- Não usa locks em memória
- Funciona com múltiplas instâncias

### Pool de Conexões

```php
'pool' => [
    'min_connections' => 1,
    'max_connections' => 10,
    'connect_timeout' => 10.0,
    'wait_timeout' => 3.0,
]
```

**Benefícios:**
- Reutilização de conexões
- Controle de recursos
- Performance

### Cron Distribuído

O cron pode rodar em múltiplas instâncias:

```yaml
cron:
  replicas: 3
```

**Proteção contra duplicação:**
- Locks de linha no banco
- Apenas uma instância processa cada saque
- Idempotência

## Observabilidade

### 1. Logging Estruturado

Todos os eventos importantes são logados:

```php
$this->logger->info('Processing withdrawal', [
    'withdraw_id' => $withdraw->id,
    'account_id' => $account->id,
    'amount' => $amount,
    'method' => $method,
]);
```

**Campos padrão:**
- Timestamp
- Level (info, warning, error)
- Context (IDs, valores)
- Stack trace (erros)

### 2. Métricas Potenciais

Pontos onde métricas podem ser adicionadas:

- **Latência:** Tempo de processamento de saques
- **Taxa de sucesso:** % de saques bem-sucedidos
- **Volume:** Quantidade de saques por período
- **Erros:** Taxa de erros por tipo

### 3. Health Checks

Endpoints para monitoramento:

```
GET /health        - Status geral
GET /health/db     - Status do banco
GET /health/mail   - Status do email
```

## Segurança

### 1. Validações

**Entrada:**
- Validação de UUID
- Validação de email
- Validação de valores numéricos
- Validação de datas

**Negócio:**
- Saldo suficiente
- Conta existente
- Data não no passado
- Método suportado

### 2. Prevenção de Ataques

**SQL Injection:**
- Query Builder do Hyperf
- Prepared statements
- Validação de tipos

**Race Conditions:**
- Locks pessimistas
- Transações

**Overflow:**
- Validação de valores máximos
- Tipo DECIMAL para dinheiro

### 3. Princípio do Menor Privilégio

**Banco de dados:**
- Usuário específico para aplicação
- Sem acesso root
- Apenas permissões necessárias

## Performance

### 1. Swoole + Corrotinas

**Vantagens:**
- Processamento assíncrono
- Milhares de conexões simultâneas
- Baixo uso de memória
- Sem overhead de CGI

### 2. Índices de Banco

```sql
-- Busca por conta
INDEX (id)

-- Busca de saques agendados
INDEX (scheduled, done, scheduled_for)

-- Busca por conta
INDEX (account_id)
```

### 3. Pool de Conexões

- Reutilização de conexões
- Reduz overhead de handshake
- Controla recursos

### 4. Otimizações Futuras

- **Cache de saldo:** Redis com TTL curto
- **Queue para emails:** Processar assincronamente
- **Read replicas:** Separar leitura e escrita
- **CDN:** Para assets estáticos

## Testes

### Estratégia de Testes

```
test/
├── Unit/
│   ├── Service/
│   ├── Repository/
│   └── Strategy/
├── Integration/
│   └── Controller/
└── E2E/
    └── Withdraw/
```

### Tipos de Testes

1. **Unit Tests**
   - Lógica de negócio isolada
   - Mocks de dependências
   - Rápidos

2. **Integration Tests**
   - Interação entre camadas
   - Banco de dados de teste
   - Médios

3. **E2E Tests**
   - Fluxo completo
   - Ambiente similar a produção
   - Lentos

## Monitoramento em Produção

### Métricas Recomendadas

1. **Aplicação**
   - Request rate
   - Response time (p50, p95, p99)
   - Error rate
   - Active connections

2. **Banco de Dados**
   - Query time
   - Connection pool usage
   - Lock wait time
   - Deadlocks

3. **Sistema**
   - CPU usage
   - Memory usage
   - Disk I/O
   - Network I/O

### Alertas Sugeridos

- Error rate > 1%
- Response time p95 > 1s
- Database connection pool > 80%
- Disk usage > 85%

## Conclusão

A arquitetura do SaquePix foi projetada para ser:

✅ **Escalável** - Suporta crescimento horizontal
✅ **Resiliente** - Tolera falhas parciais
✅ **Observável** - Facilita debugging e monitoramento
✅ **Segura** - Múltiplas camadas de validação
✅ **Performática** - Otimizada para alta carga
✅ **Manutenível** - Código limpo e bem estruturado
