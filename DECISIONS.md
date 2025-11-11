# Decisões Técnicas e Justificativas

Este documento detalha as principais decisões técnicas tomadas durante o desenvolvimento do projeto SaquePix.

## 1. Escolha do Framework: Hyperf 3

### Decisão
Utilizar Hyperf 3 como framework principal.

### Justificativa
- **Performance**: Baseado em Swoole, oferece processamento assíncrono e corrotinas
- **Escalabilidade**: Suporta milhares de conexões simultâneas com baixo uso de recursos
- **Moderno**: PHP 8.1+ com suporte a atributos e tipos fortes
- **Produção-ready**: Usado em produção por empresas de grande porte
- **Ecossistema**: Componentes robustos para HTTP, banco de dados, cache, etc.

### Alternativas Consideradas
- **Laravel**: Mais popular, mas menor performance (CGI/FPM)
- **Symfony**: Robusto, mas overhead maior
- **Slim**: Leve, mas menos recursos out-of-the-box

## 2. Padrão Strategy para Métodos de Saque

### Decisão
Implementar Strategy Pattern para diferentes métodos de saque.

### Justificativa
- **Extensibilidade**: Adicionar TED, DOC, etc. sem modificar código existente
- **Open/Closed Principle**: Aberto para extensão, fechado para modificação
- **Testabilidade**: Cada estratégia pode ser testada isoladamente
- **Manutenibilidade**: Lógica específica encapsulada em classes dedicadas

### Implementação
```php
interface WithdrawStrategyInterface {
    public function process(AccountWithdraw $withdraw): bool;
    public function getMethod(): string;
    public function validate(array $data): array;
}

class PixWithdrawStrategy implements WithdrawStrategyInterface { ... }
class TedWithdrawStrategy implements WithdrawStrategyInterface { ... } // Futuro
```

### Alternativas Consideradas
- **If/Else**: Simples, mas viola Open/Closed e fica complexo com muitos métodos
- **Command Pattern**: Mais complexo, overkill para este caso

## 3. Locks Pessimistas para Concorrência

### Decisão
Usar `lockForUpdate()` em transações para operações de saque.

### Justificativa
- **Consistência**: Garante que saldo nunca fica negativo
- **Simplicidade**: Mais simples que locks otimistas
- **Compatibilidade**: Funciona com escalabilidade horizontal (lock no banco)
- **Confiabilidade**: Testado e comprovado em sistemas financeiros

### Implementação
```php
Db::transaction(function () use ($accountId, $amount) {
    $account = Db::table('account')
        ->where('id', $accountId)
        ->lockForUpdate()  // Lock pessimista
        ->first();
    
    // Validação e atualização atômica
});
```

### Alternativas Consideradas
- **Lock Otimista**: Menos contenção, mas requer retry logic complexa
- **Sem Lock**: Race conditions garantidas
- **Redis Lock**: Adiciona dependência e complexidade

### Trade-offs
- ✅ **Prós**: Consistência garantida, simples
- ⚠️ **Contras**: Pode causar contenção em alta concorrência
- **Mitigação**: Pool de conexões, transações curtas

## 4. Repository Pattern

### Decisão
Separar acesso a dados em repositories.

### Justificativa
- **Testabilidade**: Fácil criar mocks para testes
- **Abstração**: Lógica de negócio não conhece detalhes do banco
- **Centralização**: Queries em um único lugar
- **Manutenibilidade**: Mudanças no banco afetam apenas repositories

### Implementação
```php
class AccountRepository {
    public function findById(string $id): ?Account { ... }
    public function decrementBalanceWithLock(string $id, float $amount): bool { ... }
}
```

### Alternativas Consideradas
- **Active Record**: Mais simples, mas mistura responsabilidades
- **Data Mapper**: Mais complexo, overkill para este projeto

## 5. Envio de Email via SMTP Nativo

### Decisão
Implementar envio de email usando sockets SMTP nativos.

### Justificativa
- **Sem Dependências**: Não requer bibliotecas externas pesadas
- **Controle Total**: Controle completo sobre o processo
- **Simplicidade**: Para o caso de uso (apenas notificações), é suficiente
- **Performance**: Menos overhead

### Implementação
```php
$socket = fsockopen($host, $port);
fwrite($socket, "EHLO localhost\r\n");
// ... comandos SMTP
```

### Alternativas Consideradas
- **SwiftMailer**: Biblioteca robusta, mas pesada
- **PHPMailer**: Popular, mas adiciona dependência
- **Queue + Worker**: Mais robusto, mas complexidade adicional

### Melhorias Futuras
- Implementar queue para emails (Redis/RabbitMQ)
- Adicionar retry automático
- Templates mais sofisticados

## 6. Cron para Saques Agendados

### Decisão
Usar Hyperf Crontab para processar saques agendados.

### Justificativa
- **Integrado**: Parte do framework, sem dependências externas
- **Simples**: Configuração declarativa
- **Confiável**: Roda dentro do mesmo ambiente da aplicação

### Implementação
```php
(new Crontab())
    ->setName('process-scheduled-withdraws')
    ->setRule('* * * * *')  // A cada minuto
    ->setCallback([ProcessScheduledWithdrawsCron::class, 'execute'])
```

### Alternativas Consideradas
- **System Cron**: Requer configuração externa
- **Queue Workers**: Mais complexo, requer Redis/RabbitMQ
- **Polling**: Ineficiente

### Trade-offs
- ✅ **Prós**: Simples, integrado, sem dependências
- ⚠️ **Contras**: Granularidade mínima de 1 minuto
- **Mitigação**: Suficiente para o caso de uso

## 7. Estrutura de Banco de Dados

### Decisão
Três tabelas: `account`, `account_withdraw`, `account_withdraw_pix`.

### Justificativa
- **Normalização**: Evita duplicação de dados
- **Extensibilidade**: Fácil adicionar `account_withdraw_ted`, etc.
- **Integridade**: Foreign keys garantem consistência
- **Auditoria**: Histórico completo de operações

### Schema
```
account (1) ----< (N) account_withdraw (1) ---- (1) account_withdraw_pix
```

### Alternativas Consideradas
- **Tabela Única**: Simples, mas dificulta extensão
- **JSON Column**: Flexível, mas perde validação e índices

## 8. UUIDs como Primary Keys

### Decisão
Usar UUIDs (v4) como chaves primárias.

### Justificativa
- **Distribuição**: Permite geração em múltiplos servidores
- **Segurança**: Não expõe quantidade de registros
- **Merge**: Facilita merge de bancos
- **Unicidade Global**: Sem colisões

### Trade-offs
- ✅ **Prós**: Distribuído, seguro, único
- ⚠️ **Contras**: 16 bytes vs 4 bytes (int), índices maiores
- **Mitigação**: Aceitável para o volume esperado

### Alternativas Consideradas
- **Auto Increment**: Simples, mas problemas em distribuído
- **ULID**: Ordenável, mas menos suportado

## 9. Validações em Múltiplas Camadas

### Decisão
Validar em Controller, Service e Repository.

### Justificativa
- **Defesa em Profundidade**: Múltiplas camadas de proteção
- **Responsabilidades Claras**: Cada camada valida o que é de sua responsabilidade
- **Segurança**: Previne bypass de validações

### Camadas
1. **Controller**: Formato de entrada (JSON válido, tipos)
2. **Service**: Regras de negócio (saldo, datas, limites)
3. **Repository**: Constraints do banco (foreign keys, not null)

## 10. Logging Estruturado

### Decisão
Usar logging estruturado com contexto.

### Justificativa
- **Observabilidade**: Facilita debugging e monitoramento
- **Rastreabilidade**: IDs permitem rastrear operações
- **Análise**: Logs estruturados são fáceis de analisar
- **Alertas**: Facilita criação de alertas baseados em logs

### Implementação
```php
$this->logger->info('Processing withdrawal', [
    'withdraw_id' => $withdraw->id,
    'account_id' => $account->id,
    'amount' => $amount,
]);
```

### Campos Padrão
- Timestamp
- Level (info, warning, error)
- Message
- Context (IDs, valores)

## 11. Transações de Banco de Dados

### Decisão
Usar transações para todas as operações críticas.

### Justificativa
- **Atomicidade**: Tudo ou nada
- **Consistência**: Estado sempre válido
- **Isolamento**: Operações não interferem entre si
- **Durabilidade**: Dados persistidos após commit

### Operações Transacionais
- Criação de saque + dedução de saldo
- Processamento de saque agendado
- Atualização de status + envio de email

## 12. Separação de Containers Docker

### Decisão
Containers separados para app, cron, MySQL e Mailhog.

### Justificativa
- **Isolamento**: Falha em um não afeta outros
- **Escalabilidade**: Escalar app e cron independentemente
- **Manutenção**: Atualizar/reiniciar serviços separadamente
- **Recursos**: Alocar recursos por serviço

### Estrutura
```yaml
services:
  hyperf:      # Aplicação principal
  cron:        # Processamento agendado
  mysql:       # Banco de dados
  mailhog:     # Servidor de email
```

## 13. Tipo DECIMAL para Valores Monetários

### Decisão
Usar `DECIMAL(15,2)` para valores monetários.

### Justificativa
- **Precisão**: Evita erros de arredondamento do FLOAT
- **Padrão**: Padrão da indústria para valores monetários
- **Consistência**: Sempre 2 casas decimais

### Alternativas Consideradas
- **FLOAT/DOUBLE**: Impreciso, causa erros de arredondamento
- **INT (centavos)**: Preciso, mas menos legível

## 14. Configuração via Variáveis de Ambiente

### Decisão
Configurações sensíveis via `.env`.

### Justificativa
- **Segurança**: Credenciais não no código
- **Flexibilidade**: Diferentes configs por ambiente
- **12 Factor App**: Segue melhores práticas
- **Docker**: Fácil passar variáveis para containers

## 15. Documentação Extensa

### Decisão
Criar múltiplos arquivos de documentação.

### Justificativa
- **Onboarding**: Facilita entrada de novos desenvolvedores
- **Manutenção**: Decisões documentadas para o futuro
- **Troubleshooting**: Guias para resolver problemas comuns
- **Exemplos**: Exemplos práticos de uso

### Arquivos
- `README.md` - Visão geral e setup
- `ARCHITECTURE.md` - Arquitetura detalhada
- `DECISIONS.md` - Este arquivo
- `EXAMPLES.md` - Exemplos de uso
- `TROUBLESHOOTING.md` - Solução de problemas
- `QUICKSTART.md` - Início rápido

## Melhorias Futuras Consideradas

### 1. Autenticação e Autorização
- JWT tokens
- Rate limiting
- API keys por cliente

### 2. Cache
- Redis para cache de saldo
- Cache de queries frequentes
- TTL apropriado

### 3. Filas
- Redis/RabbitMQ para emails
- Processamento assíncrono
- Retry automático

### 4. Métricas
- Prometheus + Grafana
- Métricas de negócio
- Alertas automáticos

### 5. Testes
- Unit tests (PHPUnit)
- Integration tests
- E2E tests

### 6. CI/CD
- GitHub Actions
- Testes automáticos
- Deploy automático

### 7. Observabilidade
- Distributed tracing (Jaeger)
- APM (Application Performance Monitoring)
- Error tracking (Sentry)

## Conclusão

Todas as decisões foram tomadas considerando:
- ✅ **Requisitos do projeto**
- ✅ **Performance**
- ✅ **Escalabilidade**
- ✅ **Manutenibilidade**
- ✅ **Segurança**
- ✅ **Observabilidade**

O projeto está pronto para produção com as funcionalidades solicitadas e preparado para crescer conforme necessário.
