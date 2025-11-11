# Exemplos de Uso da API

## Configuração Inicial

### 1. Criar conta de teste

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

## Exemplos de Requisições

### 1. Saque Imediato - Sucesso

**Request:**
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

**Response:**
```json
{
  "success": true,
  "message": "Withdrawal processed successfully",
  "data": {
    "id": "a1b2c3d4-e5f6-7890-abcd-ef1234567890",
    "account_id": "550e8400-e29b-41d4-a716-446655440000",
    "method": "PIX",
    "amount": 150.75,
    "scheduled": false,
    "scheduled_for": null,
    "done": true,
    "pix": {
      "type": "email",
      "key": "joao@email.com"
    }
  }
}
```

### 2. Saque Agendado - Sucesso

**Request:**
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

**Response:**
```json
{
  "success": true,
  "message": "Withdrawal scheduled successfully",
  "data": {
    "id": "b2c3d4e5-f6a7-8901-bcde-f12345678901",
    "account_id": "550e8400-e29b-41d4-a716-446655440000",
    "method": "PIX",
    "amount": 100.00,
    "scheduled": true,
    "scheduled_for": "2026-12-31 23:59:00",
    "done": false,
    "pix": {
      "type": "email",
      "key": "joao@email.com"
    }
  }
}
```

### 3. Erro - Saldo Insuficiente

**Request:**
```bash
curl -X POST http://localhost:9501/account/550e8400-e29b-41d4-a716-446655440000/balance/withdraw \
  -H "Content-Type: application/json" \
  -d '{
    "method": "PIX",
    "pix": {
      "type": "email",
      "key": "joao@email.com"
    },
    "amount": 99999.99,
    "schedule": null
  }'
```

**Response:**
```json
{
  "success": false,
  "message": "Insufficient balance",
  "code": 400
}
```

### 4. Erro - Conta Não Encontrada

**Request:**
```bash
curl -X POST http://localhost:9501/account/00000000-0000-0000-0000-000000000000/balance/withdraw \
  -H "Content-Type: application/json" \
  -d '{
    "method": "PIX",
    "pix": {
      "type": "email",
      "key": "joao@email.com"
    },
    "amount": 100.00,
    "schedule": null
  }'
```

**Response:**
```json
{
  "success": false,
  "message": "Account not found",
  "code": 404
}
```

### 5. Erro - Email Inválido

**Request:**
```bash
curl -X POST http://localhost:9501/account/550e8400-e29b-41d4-a716-446655440000/balance/withdraw \
  -H "Content-Type: application/json" \
  -d '{
    "method": "PIX",
    "pix": {
      "type": "email",
      "key": "email-invalido"
    },
    "amount": 100.00,
    "schedule": null
  }'
```

**Response:**
```json
{
  "success": false,
  "message": "Invalid email format for PIX key",
  "code": 400
}
```

### 6. Erro - Data no Passado

**Request:**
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
    "schedule": "2020-01-01 10:00:00"
  }'
```

**Response:**
```json
{
  "success": false,
  "message": "Cannot schedule withdrawal for past date",
  "code": 400
}
```

### 7. Erro - Tipo de Chave PIX Não Suportado

**Request:**
```bash
curl -X POST http://localhost:9501/account/550e8400-e29b-41d4-a716-446655440000/balance/withdraw \
  -H "Content-Type: application/json" \
  -d '{
    "method": "PIX",
    "pix": {
      "type": "cpf",
      "key": "12345678900"
    },
    "amount": 100.00,
    "schedule": null
  }'
```

**Response:**
```json
{
  "success": false,
  "message": "Only email PIX keys are supported",
  "code": 400
}
```

### 8. Erro - Método Não Suportado

**Request:**
```bash
curl -X POST http://localhost:9501/account/550e8400-e29b-41d4-a716-446655440000/balance/withdraw \
  -H "Content-Type: application/json" \
  -d '{
    "method": "TED",
    "amount": 100.00,
    "schedule": null
  }'
```

**Response:**
```json
{
  "success": false,
  "message": "Withdrawal method not supported",
  "code": 400
}
```

## Consultas SQL Úteis

### Verificar Saldo da Conta

```sql
SELECT id, name, balance 
FROM account 
WHERE id = '550e8400-e29b-41d4-a716-446655440000';
```

### Listar Todos os Saques

```sql
SELECT 
    w.id,
    w.account_id,
    a.name as account_name,
    w.method,
    w.amount,
    w.scheduled,
    w.scheduled_for,
    w.done,
    w.error,
    w.error_reason,
    p.type as pix_type,
    p.key as pix_key,
    w.created_at
FROM account_withdraw w
LEFT JOIN account a ON w.account_id = a.id
LEFT JOIN account_withdraw_pix p ON w.id = p.account_withdraw_id
ORDER BY w.created_at DESC;
```

### Listar Saques Pendentes Agendados

```sql
SELECT 
    w.id,
    w.account_id,
    a.name as account_name,
    w.amount,
    w.scheduled_for,
    a.balance as current_balance
FROM account_withdraw w
LEFT JOIN account a ON w.account_id = a.id
WHERE w.scheduled = true 
  AND w.done = false 
  AND w.scheduled_for <= NOW()
ORDER BY w.scheduled_for ASC;
```

### Listar Saques com Erro

```sql
SELECT 
    w.id,
    w.account_id,
    a.name as account_name,
    w.amount,
    w.error_reason,
    w.created_at
FROM account_withdraw w
LEFT JOIN account a ON w.account_id = a.id
WHERE w.error = true
ORDER BY w.created_at DESC;
```

### Total Sacado por Conta

```sql
SELECT 
    a.id,
    a.name,
    a.balance as current_balance,
    COALESCE(SUM(w.amount), 0) as total_withdrawn,
    COUNT(w.id) as total_withdrawals
FROM account a
LEFT JOIN account_withdraw w ON a.id = w.account_id AND w.done = true AND w.error = false
GROUP BY a.id, a.name, a.balance;
```

## Testando o Cron

### 1. Criar um saque agendado para daqui 2 minutos

```bash
FUTURE_DATE=$(date -d "+2 minutes" "+%Y-%m-%d %H:%M:%S" 2>/dev/null || date -v+2M "+%Y-%m-%d %H:%M:%S")

curl -X POST http://localhost:9501/account/550e8400-e29b-41d4-a716-446655440000/balance/withdraw \
  -H "Content-Type: application/json" \
  -d "{
    \"method\": \"PIX\",
    \"pix\": {
      \"type\": \"email\",
      \"key\": \"joao@email.com\"
    },
    \"amount\": 50.00,
    \"schedule\": \"$FUTURE_DATE\"
  }"
```

### 2. Verificar logs do cron

```bash
docker-compose logs -f cron
```

### 3. Após 2 minutos, verificar se foi processado

```bash
docker-compose exec mysql mysql -uhyperf -phyperf123 saque_pix -e "
SELECT id, amount, scheduled_for, done, error 
FROM account_withdraw 
WHERE scheduled = true 
ORDER BY created_at DESC 
LIMIT 5;"
```

## Testando Emails

### 1. Realizar um saque

```bash
curl -X POST http://localhost:9501/account/550e8400-e29b-41d4-a716-446655440000/balance/withdraw \
  -H "Content-Type: application/json" \
  -d '{
    "method": "PIX",
    "pix": {
      "type": "email",
      "key": "teste@example.com"
    },
    "amount": 25.50,
    "schedule": null
  }'
```

### 2. Acessar Mailhog

Abra no navegador: http://localhost:8025

Você verá o email com:
- Data e hora do saque
- Valor sacado (R$ 25,50)
- Tipo de chave PIX (email)
- Chave PIX (teste@example.com)

## Testando Concorrência

### Script para testar race conditions

```bash
#!/bin/bash

ACCOUNT_ID="550e8400-e29b-41d4-a716-446655440000"

# Executar 10 saques simultâneos
for i in {1..10}; do
  curl -X POST http://localhost:9501/account/$ACCOUNT_ID/balance/withdraw \
    -H "Content-Type: application/json" \
    -d '{
      "method": "PIX",
      "pix": {
        "type": "email",
        "key": "concurrent@test.com"
      },
      "amount": 10.00,
      "schedule": null
    }' &
done

wait

echo "Verificando saldo final..."
docker-compose exec mysql mysql -uhyperf -phyperf123 saque_pix -e "
SELECT balance FROM account WHERE id = '$ACCOUNT_ID';"
```

O saldo deve ser consistente (inicial - (10 * quantidade_de_sucessos))

## Postman Collection

Importe esta collection no Postman:

```json
{
  "info": {
    "name": "SaquePix API",
    "schema": "https://schema.getpostman.com/json/collection/v2.1.0/collection.json"
  },
  "item": [
    {
      "name": "Saque Imediato",
      "request": {
        "method": "POST",
        "header": [
          {
            "key": "Content-Type",
            "value": "application/json"
          }
        ],
        "body": {
          "mode": "raw",
          "raw": "{\n  \"method\": \"PIX\",\n  \"pix\": {\n    \"type\": \"email\",\n    \"key\": \"joao@email.com\"\n  },\n  \"amount\": 150.75,\n  \"schedule\": null\n}"
        },
        "url": {
          "raw": "http://localhost:9501/account/550e8400-e29b-41d4-a716-446655440000/balance/withdraw",
          "protocol": "http",
          "host": ["localhost"],
          "port": "9501",
          "path": ["account", "550e8400-e29b-41d4-a716-446655440000", "balance", "withdraw"]
        }
      }
    },
    {
      "name": "Saque Agendado",
      "request": {
        "method": "POST",
        "header": [
          {
            "key": "Content-Type",
            "value": "application/json"
          }
        ],
        "body": {
          "mode": "raw",
          "raw": "{\n  \"method\": \"PIX\",\n  \"pix\": {\n    \"type\": \"email\",\n    \"key\": \"joao@email.com\"\n  },\n  \"amount\": 100.00,\n  \"schedule\": \"2026-12-31 23:59:00\"\n}"
        },
        "url": {
          "raw": "http://localhost:9501/account/550e8400-e29b-41d4-a716-446655440000/balance/withdraw",
          "protocol": "http",
          "host": ["localhost"],
          "port": "9501",
          "path": ["account", "550e8400-e29b-41d4-a716-446655440000", "balance", "withdraw"]
        }
      }
    }
  ]
}
```
