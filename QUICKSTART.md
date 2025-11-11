# 🚀 Guia Rápido de Início

## Pré-requisitos

- Docker Desktop instalado e rodando
- Git (opcional)

## Início Rápido (5 minutos)

### Windows

```cmd
cd C:\Users\ronal\CascadeProjects\saque-pix
scripts\setup.bat
```

### Linux/Mac

```bash
cd saque-pix
chmod +x scripts/setup.sh
./scripts/setup.sh
```

### Manual

```bash
# 1. Copiar .env
cp .env.example .env

# 2. Iniciar containers
docker-compose up -d

# 3. Aguardar MySQL (10-15 segundos)
timeout 15

# 4. Instalar dependências
docker-compose exec hyperf composer install

# 5. Executar migrations
docker-compose exec hyperf php bin/hyperf.php migrate

# 6. Criar conta de teste
docker-compose exec mysql mysql -uhyperf -phyperf123 saque_pix -e "
INSERT INTO account (id, name, balance, created_at, updated_at) 
VALUES ('550e8400-e29b-41d4-a716-446655440000', 'João Silva', 1000.00, NOW(), NOW());"
```

## Testar a API

### 1. Verificar se está rodando

```bash
curl http://localhost:9501/
```

**Resposta esperada:**
```json
{
  "success": true,
  "message": "SaquePix API",
  "version": "1.0.0"
}
```

### 2. Realizar um saque

```bash
curl -X POST http://localhost:9501/account/550e8400-e29b-41d4-a716-446655440000/balance/withdraw \
  -H "Content-Type: application/json" \
  -d '{
    "method": "PIX",
    "pix": {
      "type": "email",
      "key": "teste@email.com"
    },
    "amount": 50.00,
    "schedule": null
  }'
```

### 3. Ver o email enviado

Abra no navegador: **http://localhost:8025**

## Estrutura do Projeto

```
saque-pix/
├── app/
│   ├── Controller/         # Controllers da API
│   ├── Service/           # Lógica de negócio
│   ├── Repository/        # Acesso a dados
│   ├── Model/            # Models do banco
│   ├── Exception/        # Exceptions customizadas
│   └── Cron/            # Jobs agendados
├── config/              # Configurações
├── migrations/          # Migrations do banco
├── scripts/            # Scripts auxiliares
├── docker-compose.yml  # Orquestração Docker
└── README.md          # Documentação completa
```

## Comandos Úteis

### Ver logs
```bash
docker-compose logs -f hyperf
```

### Acessar MySQL
```bash
docker-compose exec mysql mysql -uhyperf -phyperf123 saque_pix
```

### Ver saldo da conta
```bash
docker-compose exec mysql mysql -uhyperf -phyperf123 saque_pix -e "
SELECT id, name, balance FROM account;"
```

### Parar tudo
```bash
docker-compose down
```

### Reiniciar
```bash
docker-compose restart
```

## Endpoints da API

### POST /account/{accountId}/balance/withdraw

Realiza saque PIX.

**Parâmetros:**
- `accountId` (path) - UUID da conta

**Body:**
```json
{
  "method": "PIX",
  "pix": {
    "type": "email",
    "key": "email@example.com"
  },
  "amount": 100.00,
  "schedule": null
}
```

**Para agendar:**
```json
{
  "method": "PIX",
  "pix": {
    "type": "email",
    "key": "email@example.com"
  },
  "amount": 100.00,
  "schedule": "2026-12-31 23:59:00"
}
```

## Próximos Passos

1. ✅ Leia o [README.md](README.md) completo
2. ✅ Veja [EXAMPLES.md](EXAMPLES.md) para mais exemplos
3. ✅ Consulte [ARCHITECTURE.md](ARCHITECTURE.md) para entender a arquitetura
4. ✅ Use [TROUBLESHOOTING.md](TROUBLESHOOTING.md) se tiver problemas

## Acessos

- **API**: http://localhost:9501
- **Mailhog**: http://localhost:8025
- **MySQL**: localhost:3306 (user: hyperf, pass: hyperf123)

## Conta de Teste

- **ID**: `550e8400-e29b-41d4-a716-446655440000`
- **Nome**: João Silva
- **Saldo Inicial**: R$ 1.000,00

## Suporte

Se encontrar problemas:
1. Verifique se Docker está rodando
2. Consulte [TROUBLESHOOTING.md](TROUBLESHOOTING.md)
3. Verifique os logs: `docker-compose logs`

---

**Pronto!** Sua aplicação está rodando e pronta para uso. 🎉
