# 📡 Documentação da API

## Base URL

```
http://localhost:9501
```

## Autenticação

Atualmente a API não requer autenticação. Em produção, recomenda-se implementar JWT ou API Keys.

## Endpoints

### 1. Health Check

Verifica se a API está funcionando.

**Endpoint:** `GET /`

**Response:**
```json
{
  "success": true,
  "message": "SaquePix API",
  "version": "1.0.0"
}
```

**Status Codes:**
- `200 OK` - API funcionando

---

### 2. Realizar Saque

Realiza um saque PIX imediato ou agendado.

**Endpoint:** `POST /account/{accountId}/balance/withdraw`

**Path Parameters:**
| Parâmetro | Tipo | Descrição |
|-----------|------|-----------|
| accountId | UUID | ID da conta |

**Request Body:**
```json
{
  "method": "PIX",
  "pix": {
    "type": "email",
    "key": "usuario@email.com"
  },
  "amount": 150.75,
  "schedule": null
}
```

**Request Body (Agendado):**
```json
{
  "method": "PIX",
  "pix": {
    "type": "email",
    "key": "usuario@email.com"
  },
  "amount": 150.75,
  "schedule": "2026-12-31 23:59:00"
}
```

**Body Parameters:**
| Campo | Tipo | Obrigatório | Descrição |
|-------|------|-------------|-----------|
| method | string | Sim | Método de saque (atualmente apenas "PIX") |
| pix | object | Sim | Dados da chave PIX |
| pix.type | string | Sim | Tipo da chave (atualmente apenas "email") |
| pix.key | string | Sim | Chave PIX (email válido) |
| amount | number | Sim | Valor do saque (maior que 0) |
| schedule | string\|null | Sim | Data/hora do agendamento ou null para imediato |

**Success Response (Imediato):**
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
      "key": "usuario@email.com"
    }
  }
}
```

**Success Response (Agendado):**
```json
{
  "success": true,
  "message": "Withdrawal scheduled successfully",
  "data": {
    "id": "b2c3d4e5-f6a7-8901-bcde-f12345678901",
    "account_id": "550e8400-e29b-41d4-a716-446655440000",
    "method": "PIX",
    "amount": 150.75,
    "scheduled": true,
    "scheduled_for": "2026-12-31 23:59:00",
    "done": false,
    "pix": {
      "type": "email",
      "key": "usuario@email.com"
    }
  }
}
```

**Status Codes:**
- `200 OK` - Saque processado/agendado com sucesso
- `400 Bad Request` - Erro de validação
- `404 Not Found` - Conta não encontrada
- `500 Internal Server Error` - Erro interno

**Error Response:**
```json
{
  "success": false,
  "message": "Insufficient balance",
  "code": 400
}
```

---

## Códigos de Erro

### 400 Bad Request

Erros de validação ou regras de negócio:

| Mensagem | Descrição |
|----------|-----------|
| `Insufficient balance` | Saldo insuficiente para o saque |
| `Amount must be greater than zero` | Valor deve ser maior que zero |
| `Invalid email format for PIX key` | Email inválido |
| `Only email PIX keys are supported` | Apenas chaves email são suportadas |
| `Cannot schedule withdrawal for past date` | Data de agendamento no passado |
| `Withdrawal method not supported` | Método de saque não suportado |
| `PIX data is required` | Dados PIX obrigatórios |
| `PIX type is required` | Tipo da chave PIX obrigatório |
| `PIX key is required` | Chave PIX obrigatória |

### 404 Not Found

| Mensagem | Descrição |
|----------|-----------|
| `Account not found` | Conta não existe |

### 500 Internal Server Error

| Mensagem | Descrição |
|----------|-----------|
| `Failed to process withdrawal` | Erro ao processar saque |
| `Internal Server Error` | Erro interno genérico |

---

## Exemplos de Uso

### cURL

**Saque Imediato:**
```bash
curl -X POST http://localhost:9501/account/550e8400-e29b-41d4-a716-446655440000/balance/withdraw \
  -H "Content-Type: application/json" \
  -d '{
    "method": "PIX",
    "pix": {
      "type": "email",
      "key": "usuario@email.com"
    },
    "amount": 150.75,
    "schedule": null
  }'
```

**Saque Agendado:**
```bash
curl -X POST http://localhost:9501/account/550e8400-e29b-41d4-a716-446655440000/balance/withdraw \
  -H "Content-Type: application/json" \
  -d '{
    "method": "PIX",
    "pix": {
      "type": "email",
      "key": "usuario@email.com"
    },
    "amount": 100.00,
    "schedule": "2026-12-31 23:59:00"
  }'
```

### JavaScript (Fetch)

```javascript
const accountId = '550e8400-e29b-41d4-a716-446655440000';

const response = await fetch(`http://localhost:9501/account/${accountId}/balance/withdraw`, {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
  },
  body: JSON.stringify({
    method: 'PIX',
    pix: {
      type: 'email',
      key: 'usuario@email.com'
    },
    amount: 150.75,
    schedule: null
  })
});

const data = await response.json();
console.log(data);
```

### Python (Requests)

```python
import requests

account_id = '550e8400-e29b-41d4-a716-446655440000'
url = f'http://localhost:9501/account/{account_id}/balance/withdraw'

payload = {
    'method': 'PIX',
    'pix': {
        'type': 'email',
        'key': 'usuario@email.com'
    },
    'amount': 150.75,
    'schedule': None
}

response = requests.post(url, json=payload)
print(response.json())
```

### PHP

```php
<?php

$accountId = '550e8400-e29b-41d4-a716-446655440000';
$url = "http://localhost:9501/account/{$accountId}/balance/withdraw";

$data = [
    'method' => 'PIX',
    'pix' => [
        'type' => 'email',
        'key' => 'usuario@email.com'
    ],
    'amount' => 150.75,
    'schedule' => null
];

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
curl_close($ch);

$result = json_decode($response, true);
print_r($result);
```

---

## Regras de Negócio

### Validações

1. **Conta deve existir**
   - Retorna 404 se conta não for encontrada

2. **Saldo suficiente**
   - Para saques imediatos, valida saldo antes de processar
   - Para saques agendados, valida no momento do processamento

3. **Valor positivo**
   - Valor deve ser maior que zero

4. **Email válido**
   - Chave PIX deve ser um email válido

5. **Data futura**
   - Agendamento só pode ser para datas futuras

6. **Método suportado**
   - Atualmente apenas PIX é suportado

7. **Tipo de chave suportado**
   - Atualmente apenas email é suportado

### Comportamento

1. **Saque Imediato**
   - Deduz saldo imediatamente
   - Processa o saque
   - Envia email de notificação
   - Marca como concluído

2. **Saque Agendado**
   - Registra o saque
   - Não deduz saldo imediatamente
   - Cron processa no horário agendado
   - Valida saldo no momento do processamento
   - Envia email após processamento

3. **Concorrência**
   - Usa locks pessimistas para prevenir race conditions
   - Garante que saldo nunca fica negativo
   - Transações atômicas

---

## Rate Limiting

Atualmente não há rate limiting implementado. Em produção, recomenda-se:

- **10 requisições/segundo por IP**
- **100 requisições/minuto por conta**
- **1000 requisições/hora por API key**

---

## Notificações

### Email

Após cada saque processado (imediato ou agendado), um email é enviado para a chave PIX (email) contendo:

- Data e hora do saque
- Valor sacado
- Tipo de chave PIX
- Chave PIX

**Template do Email:**

```
Assunto: Saque PIX Realizado - SaquePix

Olá,

Seu saque via PIX foi realizado com sucesso!

Data e Hora: 10/11/2024 19:30:00
Valor: R$ 150,75
Tipo de Chave PIX: email
Chave PIX: usuario@email.com

O valor estará disponível em sua conta em instantes.

SaquePix - Plataforma de Conta Digital
```

---

## Webhooks (Futuro)

Em versões futuras, será possível configurar webhooks para receber notificações de eventos:

```json
{
  "event": "withdrawal.completed",
  "data": {
    "id": "uuid",
    "account_id": "uuid",
    "amount": 150.75,
    "timestamp": "2024-11-10T19:30:00Z"
  }
}
```

---

## Versionamento

A API segue versionamento semântico (SemVer):

- **Major**: Mudanças incompatíveis
- **Minor**: Novas funcionalidades compatíveis
- **Patch**: Correções de bugs

**Versão Atual:** 1.0.0

---

## Suporte

Para dúvidas ou problemas com a API:

1. Consulte [EXAMPLES.md](EXAMPLES.md) para mais exemplos
2. Consulte [TROUBLESHOOTING.md](TROUBLESHOOTING.md) para problemas comuns
3. Verifique os logs: `docker-compose logs -f hyperf`

---

## Changelog da API

### v1.0.0 (2024-11-10)

**Adicionado:**
- Endpoint de saque PIX
- Suporte a saques imediatos
- Suporte a saques agendados
- Validações completas
- Notificações por email

---

**Última atualização:** 2024-11-10
