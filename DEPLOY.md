# 🚀 Guia de Deploy para Produção

Este documento descreve como fazer deploy do SaquePix em ambiente de produção.

## ⚠️ Pré-requisitos

### Infraestrutura Mínima
- **CPU**: 2 cores (recomendado: 4+)
- **RAM**: 2GB (recomendado: 4GB+)
- **Disco**: 20GB (recomendado: 50GB+)
- **OS**: Linux (Ubuntu 20.04+ ou CentOS 8+)

### Software
- Docker 20.10+
- Docker Compose 2.0+
- Git

### Serviços Externos
- Servidor SMTP (ex: SendGrid, AWS SES, Mailgun)
- Backup storage (ex: AWS S3, Google Cloud Storage)
- Monitoramento (ex: Prometheus, Grafana, Datadog)

## 📋 Checklist Pré-Deploy

- [ ] Servidor provisionado
- [ ] Docker instalado
- [ ] Firewall configurado
- [ ] SSL/TLS configurado
- [ ] Domínio apontado
- [ ] Backup configurado
- [ ] Monitoramento configurado
- [ ] Logs centralizados
- [ ] Alertas configurados

## 🔧 Configuração

### 1. Clonar Repositório

```bash
cd /opt
git clone https://github.com/seu-usuario/saque-pix.git
cd saque-pix
```

### 2. Configurar Variáveis de Ambiente

```bash
cp .env.example .env.production
nano .env.production
```

**Variáveis Críticas:**

```env
APP_NAME=SaquePix
APP_ENV=production

# Database
DB_DRIVER=mysql
DB_HOST=mysql  # ou IP do servidor MySQL externo
DB_PORT=3306
DB_DATABASE=saque_pix_prod
DB_USERNAME=saque_pix_user
DB_PASSWORD=SENHA_FORTE_AQUI  # Gerar senha forte

# SMTP Real (substituir Mailhog)
MAIL_HOST=smtp.sendgrid.net
MAIL_PORT=587
MAIL_USERNAME=apikey
MAIL_PASSWORD=SUA_API_KEY_AQUI
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@seudominio.com
MAIL_FROM_NAME=SaquePix

# Redis (se implementado)
REDIS_HOST=redis
REDIS_PORT=6379
REDIS_PASSWORD=SENHA_REDIS_AQUI
```

### 3. Configurar Docker Compose para Produção

Criar `docker-compose.production.yml`:

```yaml
version: '3.8'

services:
  hyperf:
    build:
      context: .
      dockerfile: Dockerfile
    container_name: hyperf-app-prod
    restart: always
    working_dir: /opt/www
    volumes:
      - ./:/opt/www
      - ./runtime/logs:/opt/www/runtime/logs
    ports:
      - "127.0.0.1:9501:9501"  # Apenas localhost
    environment:
      - APP_ENV=production
      - SCAN_CACHEABLE=true  # Cache habilitado
    env_file:
      - .env.production
    depends_on:
      - mysql
    networks:
      - saque-pix-network
    deploy:
      resources:
        limits:
          cpus: '2'
          memory: 2G
        reservations:
          cpus: '1'
          memory: 1G

  mysql:
    image: mysql:8.0
    container_name: mysql-db-prod
    restart: always
    environment:
      MYSQL_ROOT_PASSWORD: ${DB_ROOT_PASSWORD}
      MYSQL_DATABASE: ${DB_DATABASE}
      MYSQL_USER: ${DB_USERNAME}
      MYSQL_PASSWORD: ${DB_PASSWORD}
    ports:
      - "127.0.0.1:3306:3306"  # Apenas localhost
    volumes:
      - mysql-data-prod:/var/lib/mysql
      - ./mysql/conf.d:/etc/mysql/conf.d
    networks:
      - saque-pix-network
    deploy:
      resources:
        limits:
          cpus: '2'
          memory: 2G

  cron:
    build:
      context: .
      dockerfile: Dockerfile
    container_name: hyperf-cron-prod
    restart: always
    working_dir: /opt/www
    volumes:
      - ./:/opt/www
    command: php bin/hyperf.php cron:run
    env_file:
      - .env.production
    depends_on:
      - mysql
      - hyperf
    networks:
      - saque-pix-network

  nginx:
    image: nginx:alpine
    container_name: nginx-prod
    restart: always
    ports:
      - "80:80"
      - "443:443"
    volumes:
      - ./nginx/nginx.conf:/etc/nginx/nginx.conf
      - ./nginx/ssl:/etc/nginx/ssl
    depends_on:
      - hyperf
    networks:
      - saque-pix-network

networks:
  saque-pix-network:
    driver: bridge

volumes:
  mysql-data-prod:
```

### 4. Configurar Nginx

Criar `nginx/nginx.conf`:

```nginx
events {
    worker_connections 1024;
}

http {
    upstream hyperf {
        server hyperf:9501;
    }

    # Rate limiting
    limit_req_zone $binary_remote_addr zone=api_limit:10m rate=10r/s;

    server {
        listen 80;
        server_name api.seudominio.com;
        
        # Redirect to HTTPS
        return 301 https://$server_name$request_uri;
    }

    server {
        listen 443 ssl http2;
        server_name api.seudominio.com;

        # SSL
        ssl_certificate /etc/nginx/ssl/cert.pem;
        ssl_certificate_key /etc/nginx/ssl/key.pem;
        ssl_protocols TLSv1.2 TLSv1.3;
        ssl_ciphers HIGH:!aNULL:!MD5;

        # Security headers
        add_header X-Frame-Options "SAMEORIGIN" always;
        add_header X-Content-Type-Options "nosniff" always;
        add_header X-XSS-Protection "1; mode=block" always;
        add_header Strict-Transport-Security "max-age=31536000" always;

        # Logs
        access_log /var/log/nginx/access.log;
        error_log /var/log/nginx/error.log;

        location / {
            # Rate limiting
            limit_req zone=api_limit burst=20 nodelay;

            proxy_pass http://hyperf;
            proxy_set_header Host $host;
            proxy_set_header X-Real-IP $remote_addr;
            proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
            proxy_set_header X-Forwarded-Proto $scheme;

            # Timeouts
            proxy_connect_timeout 60s;
            proxy_send_timeout 60s;
            proxy_read_timeout 60s;
        }

        # Health check
        location /health {
            access_log off;
            proxy_pass http://hyperf;
        }
    }
}
```

### 5. Configurar MySQL para Produção

Criar `mysql/conf.d/production.cnf`:

```ini
[mysqld]
# Performance
max_connections = 200
innodb_buffer_pool_size = 1G
innodb_log_file_size = 256M
innodb_flush_log_at_trx_commit = 2

# Logging
slow_query_log = 1
slow_query_log_file = /var/log/mysql/slow-query.log
long_query_time = 2

# Character set
character-set-server = utf8mb4
collation-server = utf8mb4_unicode_ci

# Security
local_infile = 0
```

## 🚀 Deploy

### 1. Build e Start

```bash
# Build images
docker-compose -f docker-compose.production.yml build --no-cache

# Start services
docker-compose -f docker-compose.production.yml up -d

# Verificar status
docker-compose -f docker-compose.production.yml ps
```

### 2. Executar Migrations

```bash
docker-compose -f docker-compose.production.yml exec hyperf php bin/hyperf.php migrate
```

### 3. Verificar Logs

```bash
docker-compose -f docker-compose.production.yml logs -f
```

### 4. Testar

```bash
curl https://api.seudominio.com/
```

## 🔒 Segurança

### 1. Firewall

```bash
# Permitir apenas portas necessárias
ufw allow 22/tcp   # SSH
ufw allow 80/tcp   # HTTP
ufw allow 443/tcp  # HTTPS
ufw enable
```

### 2. SSL/TLS

**Opção 1: Let's Encrypt (Recomendado)**

```bash
# Instalar certbot
apt-get install certbot python3-certbot-nginx

# Obter certificado
certbot --nginx -d api.seudominio.com

# Renovação automática
certbot renew --dry-run
```

**Opção 2: Certificado Próprio**

```bash
mkdir -p nginx/ssl
# Copiar cert.pem e key.pem para nginx/ssl/
```

### 3. Secrets Management

**Nunca commitar .env.production!**

Use um gerenciador de secrets:
- AWS Secrets Manager
- HashiCorp Vault
- Docker Secrets

### 4. Atualizações de Segurança

```bash
# Atualizar sistema
apt-get update && apt-get upgrade -y

# Atualizar Docker images
docker-compose -f docker-compose.production.yml pull
docker-compose -f docker-compose.production.yml up -d
```

## 📊 Monitoramento

### 1. Health Checks

Criar `app/Controller/HealthController.php`:

```php
<?php

namespace App\Controller;

class HealthController extends AbstractController
{
    public function index()
    {
        return [
            'status' => 'healthy',
            'timestamp' => time(),
        ];
    }

    public function db()
    {
        try {
            \Hyperf\DbConnection\Db::select('SELECT 1');
            return ['database' => 'healthy'];
        } catch (\Exception $e) {
            return ['database' => 'unhealthy', 'error' => $e->getMessage()];
        }
    }
}
```

### 2. Logs Centralizados

**Opção 1: ELK Stack**

```yaml
# Adicionar ao docker-compose.production.yml
  elasticsearch:
    image: elasticsearch:8.0.0
    environment:
      - discovery.type=single-node
    volumes:
      - es-data:/usr/share/elasticsearch/data

  logstash:
    image: logstash:8.0.0
    volumes:
      - ./logstash/config:/usr/share/logstash/pipeline

  kibana:
    image: kibana:8.0.0
    ports:
      - "5601:5601"
```

**Opção 2: CloudWatch / Stackdriver**

### 3. Métricas

**Prometheus + Grafana**

```yaml
# Adicionar ao docker-compose.production.yml
  prometheus:
    image: prom/prometheus
    volumes:
      - ./prometheus/prometheus.yml:/etc/prometheus/prometheus.yml
    ports:
      - "9090:9090"

  grafana:
    image: grafana/grafana
    ports:
      - "3000:3000"
    volumes:
      - grafana-data:/var/lib/grafana
```

### 4. Alertas

Configurar alertas para:
- CPU > 80%
- Memória > 85%
- Disco > 90%
- Error rate > 1%
- Response time p95 > 1s
- Database connections > 80%

## 💾 Backup

### 1. Backup do Banco de Dados

**Script de Backup:**

```bash
#!/bin/bash
# backup-db.sh

DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/backups/mysql"
FILENAME="saque_pix_${DATE}.sql.gz"

mkdir -p $BACKUP_DIR

docker-compose -f docker-compose.production.yml exec -T mysql \
  mysqldump -u${DB_USERNAME} -p${DB_PASSWORD} ${DB_DATABASE} | \
  gzip > ${BACKUP_DIR}/${FILENAME}

# Upload para S3
aws s3 cp ${BACKUP_DIR}/${FILENAME} s3://seu-bucket/backups/

# Manter apenas últimos 30 dias
find $BACKUP_DIR -name "*.sql.gz" -mtime +30 -delete

echo "Backup completed: ${FILENAME}"
```

**Cron para Backup Diário:**

```bash
# Adicionar ao crontab
0 2 * * * /opt/saque-pix/scripts/backup-db.sh >> /var/log/backup.log 2>&1
```

### 2. Restaurar Backup

```bash
# Baixar do S3
aws s3 cp s3://seu-bucket/backups/saque_pix_20240101_020000.sql.gz .

# Restaurar
gunzip < saque_pix_20240101_020000.sql.gz | \
  docker-compose -f docker-compose.production.yml exec -T mysql \
  mysql -u${DB_USERNAME} -p${DB_PASSWORD} ${DB_DATABASE}
```

## 🔄 CI/CD

### GitHub Actions

Criar `.github/workflows/deploy.yml`:

```yaml
name: Deploy to Production

on:
  push:
    branches: [main]

jobs:
  deploy:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v2
      
      - name: Deploy to server
        uses: appleboy/ssh-action@master
        with:
          host: ${{ secrets.SERVER_HOST }}
          username: ${{ secrets.SERVER_USER }}
          key: ${{ secrets.SSH_PRIVATE_KEY }}
          script: |
            cd /opt/saque-pix
            git pull origin main
            docker-compose -f docker-compose.production.yml build
            docker-compose -f docker-compose.production.yml up -d
            docker-compose -f docker-compose.production.yml exec -T hyperf php bin/hyperf.php migrate
```

## 📈 Escalabilidade

### Escalar Horizontalmente

```bash
# Escalar aplicação
docker-compose -f docker-compose.production.yml up -d --scale hyperf=3

# Configurar load balancer (Nginx)
upstream hyperf {
    server hyperf-1:9501;
    server hyperf-2:9501;
    server hyperf-3:9501;
}
```

### Auto Scaling (AWS)

- Usar ECS ou EKS
- Configurar Auto Scaling Groups
- Métricas: CPU, memória, request rate

## 🔍 Troubleshooting em Produção

### Ver Logs

```bash
# Logs da aplicação
docker-compose -f docker-compose.production.yml logs -f hyperf

# Logs do MySQL
docker-compose -f docker-compose.production.yml logs -f mysql

# Logs do Nginx
docker-compose -f docker-compose.production.yml exec nginx tail -f /var/log/nginx/access.log
```

### Acessar Container

```bash
docker-compose -f docker-compose.production.yml exec hyperf sh
```

### Verificar Performance

```bash
# Conexões MySQL
docker-compose -f docker-compose.production.yml exec mysql mysql -u${DB_USERNAME} -p${DB_PASSWORD} -e "SHOW PROCESSLIST;"

# Status do Swoole
docker-compose -f docker-compose.production.yml exec hyperf ps aux | grep hyperf
```

## 📋 Checklist Pós-Deploy

- [ ] Aplicação respondendo
- [ ] SSL funcionando
- [ ] Health checks passando
- [ ] Logs sendo gerados
- [ ] Métricas sendo coletadas
- [ ] Alertas configurados
- [ ] Backup funcionando
- [ ] Documentação atualizada
- [ ] Equipe notificada

## 🆘 Rollback

```bash
# Parar versão atual
docker-compose -f docker-compose.production.yml down

# Voltar para versão anterior
git checkout <commit-anterior>

# Rebuild e restart
docker-compose -f docker-compose.production.yml build
docker-compose -f docker-compose.production.yml up -d

# Rollback de migrations (se necessário)
docker-compose -f docker-compose.production.yml exec hyperf php bin/hyperf.php migrate:rollback
```

## 📞 Suporte

Em caso de problemas em produção:

1. Verificar logs
2. Verificar métricas
3. Consultar [TROUBLESHOOTING.md](TROUBLESHOOTING.md)
4. Contatar equipe de DevOps

---

**Importante**: Sempre teste em ambiente de staging antes de deploy em produção!
