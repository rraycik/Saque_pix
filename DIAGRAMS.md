# 📊 Diagramas e Fluxos - SaquePix

Este documento contém diagramas visuais para facilitar o entendimento do sistema.

## 🏗️ Arquitetura Geral

```
┌─────────────────────────────────────────────────────────────────┐
│                          CLIENTE                                 │
│                    (Browser / Mobile / API)                      │
└────────────────────────┬────────────────────────────────────────┘
                         │ HTTP/JSON
                         ▼
┌─────────────────────────────────────────────────────────────────┐
│                      LOAD BALANCER                               │
│                    (Nginx / HAProxy)                             │
│                                                                   │
│  ┌──────────────────────────────────────────────────────────┐  │
│  │  Rate Limiting │ SSL/TLS │ Compression │ Caching         │  │
│  └──────────────────────────────────────────────────────────┘  │
└────────────────────────┬────────────────────────────────────────┘
                         │
        ┌────────────────┼────────────────┐
        ▼                ▼                ▼
┌──────────────┐  ┌──────────────┐  ┌──────────────┐
│   Hyperf     │  │   Hyperf     │  │   Hyperf     │
│ Instance 1   │  │ Instance 2   │  │ Instance N   │
│              │  │              │  │              │
│ ┌──────────┐ │  │ ┌──────────┐ │  │ ┌──────────┐ │
│ │Controller│ │  │ │Controller│ │  │ │Controller│ │
│ └────┬─────┘ │  │ └────┬─────┘ │  │ └────┬─────┘ │
│      ▼       │  │      ▼       │  │      ▼       │
│ ┌──────────┐ │  │ ┌──────────┐ │  │ ┌──────────┐ │
│ │ Service  │ │  │ │ Service  │ │  │ │ Service  │ │
│ └────┬─────┘ │  │ └────┬─────┘ │  │ └────┬─────┘ │
│      ▼       │  │      ▼       │  │      ▼       │
│ ┌──────────┐ │  │ ┌──────────┐ │  │ ┌──────────┐ │
│ │Repository│ │  │ │Repository│ │  │ │Repository│ │
│ └──────────┘ │  │ └──────────┘ │  │ └──────────┘ │
└──────┬───────┘  └──────┬───────┘  └──────┬───────┘
       │                 │                 │
       └─────────────────┼─────────────────┘
                         │
        ┌────────────────┼────────────────┬────────────────┐
        ▼                ▼                ▼                ▼
┌──────────────┐  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐
│    MySQL     │  │   Mailhog    │  │    Redis     │  │     Cron     │
│   (Master)   │  │   (SMTP)     │  │   (Cache)    │  │  (Scheduler) │
│              │  │              │  │              │  │              │
│ ┌──────────┐ │  │ ┌──────────┐ │  │ ┌──────────┐ │  │ ┌──────────┐ │
│ │  Tables  │ │  │ │  Queue   │ │  │ │  Cache   │ │  │ │  Jobs    │ │
│ └──────────┘ │  │ └──────────┘ │  │ └──────────┘ │  │ └──────────┘ │
└──────────────┘  └──────────────┘  └──────────────┘  └──────────────┘
```

## 🔄 Fluxo de Saque Imediato

```
┌─────────┐
│ Cliente │
└────┬────┘
     │
     │ POST /account/{id}/balance/withdraw
     │ { method: "PIX", amount: 100, schedule: null }
     ▼
┌──────────────┐
│  Controller  │
└──────┬───────┘
       │ 1. Validar formato JSON
       │ 2. Validar tipos de dados
       ▼
┌──────────────┐
│   Service    │
└──────┬───────┘
       │ 3. Buscar conta
       │ 4. Validar saldo
       │ 5. Validar regras de negócio
       ▼
┌──────────────┐
│  Repository  │
└──────┬───────┘
       │ 6. BEGIN TRANSACTION
       │ 7. LOCK account FOR UPDATE
       │ 8. Verificar saldo >= amount
       │ 9. UPDATE balance = balance - amount
       │ 10. INSERT account_withdraw
       │ 11. INSERT account_withdraw_pix
       │ 12. COMMIT
       ▼
┌──────────────┐
│   Strategy   │
│ (PIX)        │
└──────┬───────┘
       │ 13. Processar PIX
       │ 14. Simular transação
       ▼
┌──────────────┐
│EmailService  │
└──────┬───────┘
       │ 15. Enviar email
       │ 16. Conectar SMTP
       │ 17. Enviar notificação
       ▼
┌──────────────┐
│  Repository  │
└──────┬───────┘
       │ 18. UPDATE done = true
       ▼
┌──────────────┐
│  Controller  │
└──────┬───────┘
       │ 19. Retornar resposta JSON
       ▼
┌─────────┐
│ Cliente │
└─────────┘
```

## 📅 Fluxo de Saque Agendado

```
┌─────────┐
│ Cliente │
└────┬────┘
     │
     │ POST /account/{id}/balance/withdraw
     │ { method: "PIX", amount: 100, schedule: "2026-12-31 23:59" }
     ▼
┌──────────────┐
│  Controller  │
└──────┬───────┘
       │ 1. Validar formato
       ▼
┌──────────────┐
│   Service    │
└──────┬───────┘
       │ 2. Validar data futura
       │ 3. Buscar conta
       ▼
┌──────────────┐
│  Repository  │
└──────┬───────┘
       │ 4. INSERT account_withdraw
       │    (scheduled=true, done=false)
       │ 5. INSERT account_withdraw_pix
       ▼
┌──────────────┐
│  Controller  │
└──────┬───────┘
       │ 6. Retornar resposta
       ▼
┌─────────┐
│ Cliente │
└─────────┘

        ... tempo passa ...

┌──────────────┐
│     Cron     │
│ (a cada min) │
└──────┬───────┘
       │ 7. SELECT withdraws WHERE
       │    scheduled=true AND
       │    done=false AND
       │    scheduled_for <= NOW()
       ▼
┌──────────────┐
│   Service    │
└──────┬───────┘
       │ 8. Para cada saque:
       │    - Verificar saldo
       │    - Deduzir saldo
       │    - Processar PIX
       │    - Enviar email
       │    - Marcar como done
       ▼
┌──────────────┐
│EmailService  │
└──────────────┘
```

## 🔒 Fluxo de Transação com Lock

```
┌─────────────┐                    ┌─────────────┐
│  Request 1  │                    │  Request 2  │
└──────┬──────┘                    └──────┬──────┘
       │                                  │
       │ BEGIN TRANSACTION                │ BEGIN TRANSACTION
       ▼                                  ▼
┌──────────────────────────────────────────────────┐
│                    MySQL                          │
│                                                   │
│  ┌────────────────────────────────────────────┐ │
│  │  SELECT * FROM account                     │ │
│  │  WHERE id = 'xxx'                          │ │
│  │  FOR UPDATE  ◄─── LOCK ACQUIRED            │ │
│  └────────────────────────────────────────────┘ │
│       │                                           │
│       │ balance = 1000                            │
│       ▼                                           │
│  ┌────────────────────────────────────────────┐ │
│  │  UPDATE account                            │ │
│  │  SET balance = 900                         │ │
│  │  WHERE id = 'xxx'                          │ │
│  └────────────────────────────────────────────┘ │
│       │                                           │
│       │ COMMIT                                    │
│       ▼                                           │
│  ┌────────────────────────────────────────────┐ │
│  │  LOCK RELEASED                             │ │
│  └────────────────────────────────────────────┘ │
│                                    │              │
│                                    ▼              │
│  ┌────────────────────────────────────────────┐ │
│  │  SELECT * FROM account                     │ │
│  │  WHERE id = 'xxx'                          │ │
│  │  FOR UPDATE  ◄─── LOCK ACQUIRED            │ │
│  └────────────────────────────────────────────┘ │
│       │                                           │
│       │ balance = 900 (já atualizado)             │
│       ▼                                           │
│  ┌────────────────────────────────────────────┐ │
│  │  UPDATE account                            │ │
│  │  SET balance = 800                         │ │
│  │  WHERE id = 'xxx'                          │ │
│  └────────────────────────────────────────────┘ │
│       │                                           │
│       │ COMMIT                                    │
│       ▼                                           │
│  ┌────────────────────────────────────────────┐ │
│  │  LOCK RELEASED                             │ │
│  └────────────────────────────────────────────┘ │
└───────────────────────────────────────────────────┘

Resultado: balance = 800 ✅ (Consistente)
Sem lock: balance poderia ficar incorreto ❌
```

## 🎯 Strategy Pattern

```
┌──────────────────────────────────────────────┐
│      WithdrawStrategyInterface               │
│                                              │
│  + process(withdraw): bool                   │
│  + getMethod(): string                       │
│  + validate(data): array                     │
└──────────────┬───────────────────────────────┘
               │
               │ implements
               │
    ┌──────────┴──────────┬──────────────────┐
    │                     │                  │
    ▼                     ▼                  ▼
┌─────────────┐    ┌─────────────┐    ┌─────────────┐
│    PIX      │    │     TED     │    │    DOC      │
│  Strategy   │    │  Strategy   │    │  Strategy   │
│             │    │  (futuro)   │    │  (futuro)   │
│ + process() │    │             │    │             │
│ + validate()│    │             │    │             │
└─────────────┘    └─────────────┘    └─────────────┘
      │
      │ uses
      ▼
┌─────────────┐
│   Email     │
│  Service    │
└─────────────┘

┌──────────────────────────────────────────────┐
│      WithdrawStrategyFactory                 │
│                                              │
│  + getStrategy(method): Strategy             │
│  + getSupportedMethods(): array              │
│                                              │
│  strategies = {                              │
│    'PIX': PixWithdrawStrategy,               │
│    'TED': TedWithdrawStrategy,  // futuro    │
│    'DOC': DocWithdrawStrategy   // futuro    │
│  }                                           │
└──────────────────────────────────────────────┘
```

## 📊 Modelo de Dados

```
┌─────────────────────────────────────┐
│           account                    │
├─────────────────────────────────────┤
│ id (UUID) PK                        │
│ name (VARCHAR)                      │
│ balance (DECIMAL)                   │
│ created_at (TIMESTAMP)              │
│ updated_at (TIMESTAMP)              │
└─────────────┬───────────────────────┘
              │
              │ 1:N
              │
┌─────────────▼───────────────────────┐
│       account_withdraw               │
├─────────────────────────────────────┤
│ id (UUID) PK                        │
│ account_id (UUID) FK                │
│ method (VARCHAR)                    │
│ amount (DECIMAL)                    │
│ scheduled (BOOLEAN)                 │
│ scheduled_for (DATETIME)            │
│ done (BOOLEAN)                      │
│ error (BOOLEAN)                     │
│ error_reason (TEXT)                 │
│ created_at (TIMESTAMP)              │
│ updated_at (TIMESTAMP)              │
└─────────────┬───────────────────────┘
              │
              │ 1:1
              │
┌─────────────▼───────────────────────┐
│    account_withdraw_pix              │
├─────────────────────────────────────┤
│ account_withdraw_id (UUID) PK,FK    │
│ type (VARCHAR)                      │
│ key (VARCHAR)                       │
│ created_at (TIMESTAMP)              │
│ updated_at (TIMESTAMP)              │
└─────────────────────────────────────┘
```

## 🔄 Ciclo de Vida do Saque

```
┌──────────────┐
│   CRIADO     │
│ (done=false) │
└──────┬───────┘
       │
       ├─── Imediato ───┐
       │                │
       │                ▼
       │         ┌──────────────┐
       │         │ PROCESSANDO  │
       │         └──────┬───────┘
       │                │
       │                ├─── Sucesso ───┐
       │                │                │
       │                │                ▼
       │                │         ┌──────────────┐
       │                │         │  CONCLUÍDO   │
       │                │         │ (done=true)  │
       │                │         │ (error=false)│
       │                │         └──────────────┘
       │                │
       │                └─── Falha ───┐
       │                               │
       │                               ▼
       │                        ┌──────────────┐
       │                        │     ERRO     │
       │                        │ (done=true)  │
       │                        │ (error=true) │
       │                        └──────────────┘
       │
       └─── Agendado ───┐
                        │
                        ▼
                 ┌──────────────┐
                 │  AGENDADO    │
                 │(scheduled=   │
                 │    true)     │
                 └──────┬───────┘
                        │
                        │ Cron executa
                        │ quando scheduled_for <= NOW()
                        │
                        ▼
                 ┌──────────────┐
                 │ PROCESSANDO  │
                 └──────┬───────┘
                        │
                        ├─── Sucesso ───┐
                        │                │
                        │                ▼
                        │         ┌──────────────┐
                        │         │  CONCLUÍDO   │
                        │         │ (done=true)  │
                        │         │ (error=false)│
                        │         └──────────────┘
                        │
                        └─── Falha (saldo) ───┐
                                               │
                                               ▼
                                        ┌──────────────┐
                                        │     ERRO     │
                                        │ (done=true)  │
                                        │ (error=true) │
                                        │ error_reason:│
                                        │ "Insufficient│
                                        │  balance"    │
                                        └──────────────┘
```

## 📧 Fluxo de Email

```
┌──────────────┐
│   Service    │
│ (após saque) │
└──────┬───────┘
       │
       │ sendWithdrawNotification()
       ▼
┌──────────────┐
│EmailService  │
└──────┬───────┘
       │
       │ 1. Buscar dados PIX
       │ 2. Montar template HTML
       │ 3. Conectar SMTP
       ▼
┌──────────────┐
│   Mailhog    │
│  (localhost) │
└──────┬───────┘
       │
       │ 4. Receber email
       │ 5. Armazenar em memória
       ▼
┌──────────────┐
│   Web UI     │
│ (port 8025)  │
└──────┬───────┘
       │
       │ 6. Exibir emails
       ▼
┌──────────────┐
│   Usuário    │
│ (visualiza)  │
└──────────────┘
```

## 🔐 Camadas de Validação

```
┌─────────────────────────────────────────────────┐
│                  REQUEST                         │
└────────────────────┬────────────────────────────┘
                     │
                     ▼
┌─────────────────────────────────────────────────┐
│              CONTROLLER LAYER                    │
│                                                  │
│  ✓ JSON válido?                                 │
│  ✓ Campos obrigatórios presentes?              │
│  ✓ Tipos corretos?                              │
└────────────────────┬────────────────────────────┘
                     │ ✅ Pass
                     ▼
┌─────────────────────────────────────────────────┐
│               SERVICE LAYER                      │
│                                                  │
│  ✓ Conta existe?                                │
│  ✓ Saldo suficiente?                            │
│  ✓ Valor > 0?                                   │
│  ✓ Email válido?                                │
│  ✓ Data futura (se agendado)?                   │
│  ✓ Método suportado?                            │
└────────────────────┬────────────────────────────┘
                     │ ✅ Pass
                     ▼
┌─────────────────────────────────────────────────┐
│             REPOSITORY LAYER                     │
│                                                  │
│  ✓ Foreign keys válidas?                        │
│  ✓ Constraints do banco?                        │
│  ✓ Transação bem-sucedida?                      │
└────────────────────┬────────────────────────────┘
                     │ ✅ Pass
                     ▼
┌─────────────────────────────────────────────────┐
│               DATABASE LAYER                     │
│                                                  │
│  ✓ NOT NULL constraints                         │
│  ✓ UNIQUE constraints                           │
│  ✓ CHECK constraints                            │
└────────────────────┬────────────────────────────┘
                     │ ✅ Pass
                     ▼
┌─────────────────────────────────────────────────┐
│                  SUCCESS                         │
└─────────────────────────────────────────────────┘
```

## 🚀 Deploy Pipeline

```
┌──────────────┐
│     Git      │
│   (commit)   │
└──────┬───────┘
       │
       │ git push
       ▼
┌──────────────┐
│   GitHub     │
└──────┬───────┘
       │
       │ webhook
       ▼
┌──────────────┐
│  CI/CD       │
│ (Actions)    │
└──────┬───────┘
       │
       ├─── Tests ───┐
       │             │
       │             ▼
       │      ┌──────────────┐
       │      │ Unit Tests   │
       │      │ Integration  │
       │      └──────┬───────┘
       │             │
       │             │ ✅ Pass
       │             │
       ├─────────────┘
       │
       ├─── Build ───┐
       │             │
       │             ▼
       │      ┌──────────────┐
       │      │Docker Build  │
       │      └──────┬───────┘
       │             │
       │             │ ✅ Success
       │             │
       ├─────────────┘
       │
       └─── Deploy ──┐
                     │
                     ▼
              ┌──────────────┐
              │   Server     │
              └──────┬───────┘
                     │
                     ├─── Pull Image
                     │
                     ├─── Stop Old
                     │
                     ├─── Start New
                     │
                     ├─── Run Migrations
                     │
                     └─── Health Check
                            │
                            │ ✅ Healthy
                            ▼
                     ┌──────────────┐
                     │  PRODUCTION  │
                     └──────────────┘
```

---

**Nota**: Estes diagramas são representações visuais simplificadas. Para detalhes completos, consulte a documentação em [ARCHITECTURE.md](ARCHITECTURE.md).
