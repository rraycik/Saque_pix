# Changelog

Todas as mudanças notáveis neste projeto serão documentadas neste arquivo.

O formato é baseado em [Keep a Changelog](https://keepachangelog.com/pt-BR/1.0.0/),
e este projeto adere ao [Semantic Versioning](https://semver.org/lang/pt-BR/).

## [1.0.0] - 2024-11-10

### Adicionado

#### Core Features
- Implementação completa de saque PIX
- Suporte a saques imediatos
- Suporte a saques agendados
- Validação de saldo antes do saque
- Prevenção de saldo negativo
- Envio de email de notificação após saque

#### Arquitetura
- Strategy Pattern para métodos de saque
- Repository Pattern para acesso a dados
- Dependency Injection com Hyperf DI
- Transações de banco de dados com locks pessimistas
- Logging estruturado em todas as operações

#### Banco de Dados
- Tabela `account` para contas
- Tabela `account_withdraw` para saques
- Tabela `account_withdraw_pix` para dados PIX
- Migrations completas
- Índices otimizados
- Foreign keys para integridade

#### API
- Endpoint POST `/account/{accountId}/balance/withdraw`
- Validação completa de entrada
- Tratamento de erros padronizado
- Respostas JSON estruturadas

#### Cron
- Job para processar saques agendados
- Execução a cada minuto
- Tratamento de erros de saldo insuficiente
- Logging de processamento

#### Email
- Implementação SMTP nativa
- Template HTML responsivo
- Integração com Mailhog para testes
- Informações completas no email (data, valor, PIX)

#### Docker
- Dockerfile otimizado para Hyperf
- Docker Compose com todos os serviços
- Container separado para cron
- MySQL 8.0 configurado
- Mailhog para testes de email
- Volumes persistentes

#### Documentação
- README.md completo com instruções
- ARCHITECTURE.md com detalhes da arquitetura
- DECISIONS.md com justificativas técnicas
- EXAMPLES.md com exemplos de uso
- TROUBLESHOOTING.md com solução de problemas
- QUICKSTART.md para início rápido
- CHANGELOG.md (este arquivo)

#### Scripts
- `setup.sh` para Linux/Mac
- `setup.bat` para Windows
- `test-withdraw.sh` para testes
- `test-withdraw.bat` para testes no Windows
- Makefile com comandos úteis

#### Segurança
- Validação em múltiplas camadas
- Prevenção de SQL injection
- Prevenção de race conditions
- Validação de tipos e formatos
- Logs de auditoria

#### Performance
- Uso de Swoole para alta performance
- Pool de conexões configurável
- Índices de banco otimizados
- Transações curtas
- Queries otimizadas

#### Observabilidade
- Logging estruturado com contexto
- IDs para rastreamento
- Logs de erro com stack trace
- Métricas prontas para implementação

### Características Técnicas

#### Compatibilidade
- PHP 8.1+
- MySQL 8.0+
- Docker & Docker Compose
- Swoole 5.0+

#### Escalabilidade
- Stateless (sem sessões em memória)
- Locks no banco (não em memória)
- Suporte a múltiplas instâncias
- Pool de conexões configurável

#### Qualidade de Código
- PSR-12 compliant
- Type hints em todos os métodos
- Strict types habilitado
- Documentação inline
- Separação de responsabilidades

### Regras de Negócio Implementadas

- ✅ Saque só é permitido se houver saldo suficiente
- ✅ Saldo nunca fica negativo
- ✅ Saques agendados só para datas futuras
- ✅ Apenas chaves PIX do tipo email são suportadas
- ✅ Email de notificação enviado após cada saque
- ✅ Saques agendados processados automaticamente
- ✅ Erro registrado se saldo insuficiente no momento agendado
- ✅ Todas as operações são auditadas via logs

### Validações Implementadas

- ✅ Conta deve existir
- ✅ Método de saque deve ser suportado
- ✅ Valor deve ser maior que zero
- ✅ Email PIX deve ser válido
- ✅ Data de agendamento não pode ser no passado
- ✅ Saldo deve ser suficiente

### Testes Realizados

- ✅ Saque imediato com sucesso
- ✅ Saque agendado com sucesso
- ✅ Erro de saldo insuficiente
- ✅ Erro de conta não encontrada
- ✅ Erro de email inválido
- ✅ Erro de data no passado
- ✅ Envio de email
- ✅ Processamento de cron
- ✅ Concorrência (múltiplos saques simultâneos)

## [Futuro] - Planejado

### A Implementar

#### v1.1.0 - Melhorias de Segurança
- [ ] Autenticação JWT
- [ ] Rate limiting
- [ ] API keys
- [ ] Logs de auditoria expandidos

#### v1.2.0 - Novos Métodos de Saque
- [ ] Suporte a TED
- [ ] Suporte a DOC
- [ ] Chaves PIX: CPF, telefone, chave aleatória
- [ ] Validação de chaves PIX via API

#### v1.3.0 - Performance
- [ ] Cache Redis
- [ ] Queue para emails (Redis/RabbitMQ)
- [ ] Read replicas
- [ ] Otimização de queries

#### v1.4.0 - Observabilidade
- [ ] Métricas Prometheus
- [ ] Dashboards Grafana
- [ ] Distributed tracing
- [ ] APM integration

#### v1.5.0 - Testes
- [ ] Unit tests (PHPUnit)
- [ ] Integration tests
- [ ] E2E tests
- [ ] Coverage > 80%

#### v2.0.0 - Features Avançadas
- [ ] Webhooks
- [ ] Limites de saque
- [ ] Agendamento recorrente
- [ ] Cancelamento de saques agendados
- [ ] API de consulta de extrato

### Melhorias Consideradas

- [ ] GraphQL API
- [ ] WebSockets para notificações real-time
- [ ] Multi-tenancy
- [ ] Internacionalização (i18n)
- [ ] Documentação OpenAPI/Swagger
- [ ] SDK para clientes (PHP, JavaScript, Python)

## Notas de Versão

### v1.0.0 - Release Inicial

Esta é a primeira versão estável do SaquePix. Todas as funcionalidades solicitadas foram implementadas e testadas:

✅ **Funcionalidades Core**
- Saque PIX imediato
- Saque PIX agendado
- Notificação por email
- Processamento via cron

✅ **Requisitos Não-Funcionais**
- Performance (Swoole + corrotinas)
- Observabilidade (logging estruturado)
- Escalabilidade horizontal (stateless + locks no banco)
- Segurança (validações + transações)

✅ **Qualidade**
- Código limpo e bem estruturado
- Documentação completa
- Dockerização total
- Scripts de setup e teste

O projeto está **pronto para produção** com as funcionalidades solicitadas.

---

**Formato do Changelog:**
- `Adicionado` para novas funcionalidades
- `Modificado` para mudanças em funcionalidades existentes
- `Descontinuado` para funcionalidades que serão removidas
- `Removido` para funcionalidades removidas
- `Corrigido` para correções de bugs
- `Segurança` para vulnerabilidades corrigidas
