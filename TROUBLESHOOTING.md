# Guia de Troubleshooting

## Problemas Comuns e Soluções

### 1. Containers não iniciam

**Sintoma:**
```bash
docker-compose up -d
# Erro: port already in use
```

**Causa:** Portas já estão em uso

**Solução:**
```bash
# Verificar processos usando as portas
netstat -ano | findstr :9501
netstat -ano | findstr :3306
netstat -ano | findstr :8025

# Parar processos ou mudar portas no docker-compose.yml
```

### 2. MySQL não aceita conexões

**Sintoma:**
```bash
docker-compose exec hyperf php bin/hyperf.php migrate
# Error: Connection refused
```

**Causa:** MySQL ainda não está pronto

**Solução:**
```bash
# Aguardar MySQL inicializar (pode levar 10-30 segundos)
docker-compose logs mysql

# Verificar se está pronto
docker-compose exec mysql mysqladmin ping -h localhost
```

### 3. Migrations falham

**Sintoma:**
```bash
php bin/hyperf.php migrate
# Error: Table already exists
```

**Solução:**
```bash
# Resetar banco de dados
docker-compose exec hyperf php bin/hyperf.php migrate:rollback
docker-compose exec hyperf php bin/hyperf.php migrate

# Ou recriar do zero
docker-compose down -v
docker-compose up -d
# Aguardar MySQL
docker-compose exec hyperf php bin/hyperf.php migrate
```

### 4. Composer install falha

**Sintoma:**
```bash
composer install
# Error: memory limit exceeded
```

**Solução:**
```bash
# Aumentar limite de memória
docker-compose exec hyperf php -d memory_limit=-1 /usr/local/bin/composer install

# Ou adicionar no Dockerfile
ENV COMPOSER_MEMORY_LIMIT=-1
```

### 5. API retorna 404

**Sintoma:**
```bash
curl http://localhost:9501/account/xxx/balance/withdraw
# 404 Not Found
```

**Verificações:**
```bash
# 1. Verificar se container está rodando
docker-compose ps

# 2. Verificar logs
docker-compose logs hyperf

# 3. Verificar rotas
docker-compose exec hyperf php bin/hyperf.php route:list

# 4. Verificar se a porta está correta
curl http://localhost:9501/
```

### 6. Saque retorna "Insufficient balance"

**Sintoma:**
```json
{
  "success": false,
  "message": "Insufficient balance",
  "code": 400
}
```

**Verificação:**
```bash
# Verificar saldo atual
docker-compose exec mysql mysql -uhyperf -phyperf123 saque_pix -e "
SELECT id, name, balance FROM account WHERE id = 'SEU_ACCOUNT_ID';"

# Adicionar saldo
docker-compose exec mysql mysql -uhyperf -phyperf123 saque_pix -e "
UPDATE account SET balance = 1000.00 WHERE id = 'SEU_ACCOUNT_ID';"
```

### 7. Emails não são enviados

**Sintoma:** Saque é processado mas email não aparece no Mailhog

**Verificações:**
```bash
# 1. Verificar se Mailhog está rodando
docker-compose ps mailhog

# 2. Acessar interface web
# Abrir http://localhost:8025 no navegador

# 3. Verificar logs da aplicação
docker-compose logs hyperf | grep -i email

# 4. Verificar configuração
docker-compose exec hyperf cat .env | grep MAIL
```

### 8. Cron não processa saques agendados

**Sintoma:** Saques agendados não são processados após a data/hora

**Verificações:**
```bash
# 1. Verificar se container cron está rodando
docker-compose ps cron

# 2. Verificar logs do cron
docker-compose logs cron

# 3. Verificar saques pendentes
docker-compose exec mysql mysql -uhyperf -phyperf123 saque_pix -e "
SELECT id, amount, scheduled_for, done 
FROM account_withdraw 
WHERE scheduled = true AND done = false;"

# 4. Executar cron manualmente
docker-compose exec hyperf php bin/hyperf.php cron:run
```

### 9. Erro de permissão em arquivos

**Sintoma:**
```bash
# Error: Permission denied writing to runtime/logs/
```

**Solução:**
```bash
# No Linux/Mac
chmod -R 777 runtime/

# No Windows (executar como administrador)
icacls runtime /grant Everyone:F /T
```

### 10. Saldo fica negativo

**Sintoma:** Após múltiplos saques simultâneos, saldo fica negativo

**Causa:** Race condition (não deveria acontecer com os locks implementados)

**Verificação:**
```bash
# Verificar se locks estão funcionando
docker-compose exec mysql mysql -uhyperf -phyperf123 -e "
SHOW ENGINE INNODB STATUS\G" | grep -A 20 "TRANSACTIONS"

# Verificar saldo
docker-compose exec mysql mysql -uhyperf -phyperf123 saque_pix -e "
SELECT id, name, balance FROM account;"
```

**Solução:**
```bash
# Corrigir saldo manualmente
docker-compose exec mysql mysql -uhyperf -phyperf123 saque_pix -e "
UPDATE account SET balance = VALOR_CORRETO WHERE id = 'ACCOUNT_ID';"

# Se problema persistir, verificar implementação do lock
```

## Comandos de Diagnóstico

### Verificar status de todos os serviços

```bash
docker-compose ps
```

### Ver logs em tempo real

```bash
# Todos os serviços
docker-compose logs -f

# Apenas aplicação
docker-compose logs -f hyperf

# Apenas banco
docker-compose logs -f mysql

# Apenas cron
docker-compose logs -f cron
```

### Verificar uso de recursos

```bash
docker stats
```

### Acessar shell do container

```bash
# Aplicação
docker-compose exec hyperf sh

# MySQL
docker-compose exec mysql bash

# Executar comandos SQL
docker-compose exec mysql mysql -uhyperf -phyperf123 saque_pix
```

### Verificar conectividade

```bash
# Da aplicação para o MySQL
docker-compose exec hyperf ping mysql

# Da aplicação para o Mailhog
docker-compose exec hyperf ping mailhog
```

### Limpar cache e reiniciar

```bash
# Limpar cache do Hyperf
docker-compose exec hyperf rm -rf runtime/container

# Reiniciar aplicação
docker-compose restart hyperf

# Reiniciar tudo
docker-compose restart
```

## Problemas de Performance

### Saques lentos

**Verificações:**
```bash
# 1. Verificar pool de conexões
docker-compose exec hyperf cat config/autoload/databases.php

# 2. Verificar queries lentas
docker-compose exec mysql mysql -uhyperf -phyperf123 -e "
SHOW FULL PROCESSLIST;"

# 3. Verificar locks
docker-compose exec mysql mysql -uhyperf -phyperf123 -e "
SELECT * FROM information_schema.innodb_locks;"
```

### Alto uso de CPU

**Verificações:**
```bash
# Ver processos
docker-compose exec hyperf top

# Ver workers do Swoole
docker-compose exec hyperf ps aux | grep hyperf
```

### Alto uso de memória

**Verificações:**
```bash
# Verificar uso de memória
docker stats

# Verificar configuração do Swoole
docker-compose exec hyperf cat config/autoload/server.php
```

## Recuperação de Desastres

### Backup do banco de dados

```bash
# Criar backup
docker-compose exec mysql mysqldump -uhyperf -phyperf123 saque_pix > backup.sql

# Restaurar backup
docker-compose exec -T mysql mysql -uhyperf -phyperf123 saque_pix < backup.sql
```

### Resetar ambiente completamente

```bash
# Parar e remover tudo
docker-compose down -v

# Remover imagens
docker-compose down --rmi all

# Rebuild
docker-compose build --no-cache
docker-compose up -d

# Reconfigurar
docker-compose exec hyperf composer install
docker-compose exec hyperf php bin/hyperf.php migrate
```

## Logs Importantes

### Localização dos logs

```
runtime/logs/hyperf.log          - Logs da aplicação
/var/log/mysql/error.log         - Logs do MySQL (dentro do container)
```

### Analisar logs

```bash
# Últimas 100 linhas
docker-compose exec hyperf tail -n 100 runtime/logs/hyperf.log

# Filtrar por erro
docker-compose exec hyperf grep ERROR runtime/logs/hyperf.log

# Filtrar por withdraw_id
docker-compose exec hyperf grep "withdraw_id.*UUID" runtime/logs/hyperf.log
```

## Contato e Suporte

Se o problema persistir:

1. Verifique os logs detalhadamente
2. Reproduza o problema em ambiente limpo
3. Documente os passos para reproduzir
4. Inclua versões (Docker, OS, etc.)

## Checklist de Troubleshooting

- [ ] Containers estão rodando? (`docker-compose ps`)
- [ ] Portas estão livres? (`netstat -ano`)
- [ ] MySQL está pronto? (`docker-compose logs mysql`)
- [ ] Migrations foram executadas? (`php bin/hyperf.php migrate`)
- [ ] Arquivo .env existe? (`ls -la .env`)
- [ ] Dependências instaladas? (`composer install`)
- [ ] Logs mostram erros? (`docker-compose logs`)
- [ ] Disco tem espaço? (`df -h`)
- [ ] Memória suficiente? (`free -m`)
