# 🤝 Guia de Contribuição

Obrigado por considerar contribuir com o SaquePix! Este documento fornece diretrizes para contribuir com o projeto.

## 📋 Índice

- [Código de Conduta](#código-de-conduta)
- [Como Contribuir](#como-contribuir)
- [Padrões de Código](#padrões-de-código)
- [Processo de Pull Request](#processo-de-pull-request)
- [Reportar Bugs](#reportar-bugs)
- [Sugerir Melhorias](#sugerir-melhorias)

## Código de Conduta

Este projeto adere a um código de conduta. Ao participar, você concorda em manter um ambiente respeitoso e inclusivo.

### Nossos Padrões

**Comportamentos Esperados:**
- Usar linguagem acolhedora e inclusiva
- Respeitar pontos de vista diferentes
- Aceitar críticas construtivas
- Focar no que é melhor para a comunidade

**Comportamentos Inaceitáveis:**
- Linguagem ou imagens sexualizadas
- Comentários insultuosos ou depreciativos
- Assédio público ou privado
- Publicar informações privadas de terceiros

## Como Contribuir

### 1. Fork o Repositório

```bash
# Clone seu fork
git clone https://github.com/seu-usuario/saque-pix.git
cd saque-pix

# Adicione o repositório original como upstream
git remote add upstream https://github.com/original/saque-pix.git
```

### 2. Crie uma Branch

```bash
# Atualize main
git checkout main
git pull upstream main

# Crie uma branch para sua feature/fix
git checkout -b feature/minha-feature
# ou
git checkout -b fix/meu-bugfix
```

### 3. Faça suas Alterações

- Siga os [Padrões de Código](#padrões-de-código)
- Adicione testes se aplicável
- Atualize a documentação
- Commit com mensagens claras

### 4. Teste suas Alterações

```bash
# Execute testes
docker-compose exec hyperf composer test

# Verifique code style
docker-compose exec hyperf composer cs-fix

# Execute análise estática
docker-compose exec hyperf composer analyse
```

### 5. Push e Pull Request

```bash
# Push para seu fork
git push origin feature/minha-feature

# Abra um Pull Request no GitHub
```

## Padrões de Código

### PHP

**PSR-12 Compliant**

```php
<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\AccountRepository;
use Hyperf\Di\Annotation\Inject;

class ExampleService
{
    #[Inject]
    protected AccountRepository $accountRepository;

    public function doSomething(string $id): bool
    {
        // Código aqui
        return true;
    }
}
```

**Regras:**
- Sempre usar `declare(strict_types=1);`
- Type hints em todos os parâmetros e retornos
- Injeção de dependência via atributos
- Nomes descritivos
- Comentários apenas quando necessário

### Commits

**Conventional Commits**

```
tipo(escopo): descrição curta

Descrição mais detalhada se necessário.

Closes #123
```

**Tipos:**
- `feat`: Nova funcionalidade
- `fix`: Correção de bug
- `docs`: Documentação
- `style`: Formatação (não afeta código)
- `refactor`: Refatoração
- `test`: Testes
- `chore`: Manutenção

**Exemplos:**
```
feat(withdraw): adicionar suporte a TED

Implementa estratégia para saques via TED seguindo
o mesmo padrão do PIX.

Closes #45
```

```
fix(email): corrigir encoding UTF-8

Emails com caracteres especiais não eram exibidos
corretamente.

Fixes #67
```

### Documentação

**Markdown**

- Use títulos hierárquicos (H1, H2, H3)
- Adicione exemplos de código
- Inclua links para documentos relacionados
- Mantenha linhas com no máximo 100 caracteres

**Exemplo:**
```markdown
# Título Principal

Descrição breve.

## Subtítulo

Conteúdo detalhado.

### Exemplo

\`\`\`php
// Código de exemplo
\`\`\`
```

## Processo de Pull Request

### Checklist

Antes de abrir um PR, verifique:

- [ ] Código segue PSR-12
- [ ] Testes passam
- [ ] Documentação atualizada
- [ ] Commits seguem Conventional Commits
- [ ] Branch atualizada com main
- [ ] Sem conflitos
- [ ] Descrição clara do PR

### Template de PR

```markdown
## Descrição

Breve descrição das mudanças.

## Tipo de Mudança

- [ ] Bug fix
- [ ] Nova funcionalidade
- [ ] Breaking change
- [ ] Documentação

## Como Testar

1. Passo 1
2. Passo 2
3. Passo 3

## Checklist

- [ ] Testes passam
- [ ] Documentação atualizada
- [ ] Code style correto
- [ ] Sem warnings

## Issues Relacionadas

Closes #123
```

### Revisão

Seu PR será revisado considerando:

1. **Qualidade do Código**
   - Legibilidade
   - Manutenibilidade
   - Performance

2. **Testes**
   - Cobertura adequada
   - Casos de borda

3. **Documentação**
   - Clareza
   - Completude

4. **Compatibilidade**
   - Não quebra funcionalidades existentes
   - Segue arquitetura atual

## Reportar Bugs

### Antes de Reportar

1. Verifique se já não foi reportado
2. Tente reproduzir em ambiente limpo
3. Colete informações relevantes

### Template de Bug

```markdown
## Descrição do Bug

Descrição clara e concisa do bug.

## Passos para Reproduzir

1. Vá para '...'
2. Clique em '...'
3. Veja o erro

## Comportamento Esperado

O que deveria acontecer.

## Comportamento Atual

O que está acontecendo.

## Screenshots

Se aplicável, adicione screenshots.

## Ambiente

- OS: [e.g. Ubuntu 20.04]
- Docker: [e.g. 20.10.8]
- PHP: [e.g. 8.1]
- Hyperf: [e.g. 3.1]

## Logs

```
Cole logs relevantes aqui
```

## Informações Adicionais

Qualquer outra informação relevante.
```

## Sugerir Melhorias

### Template de Feature Request

```markdown
## Problema

Descrição do problema que a feature resolve.

## Solução Proposta

Como você imagina que isso deveria funcionar.

## Alternativas Consideradas

Outras formas de resolver o problema.

## Contexto Adicional

Qualquer outra informação relevante.

## Exemplo de Uso

```php
// Como seria usado
$service->newFeature();
```
```

## Áreas para Contribuir

### 🐛 Bugs Conhecidos

Veja issues com label `bug`

### ✨ Novas Features

Veja issues com label `enhancement`

### 📚 Documentação

Veja issues com label `documentation`

### 🧪 Testes

Veja issues com label `tests`

### 🎨 Refatoração

Veja issues com label `refactor`

## Estrutura do Projeto

```
app/
├── Controller/     # Controllers HTTP
├── Service/       # Lógica de negócio
├── Repository/    # Acesso a dados
├── Model/         # Models do banco
├── Exception/     # Exceptions customizadas
└── Cron/          # Jobs agendados

config/            # Configurações
migrations/        # Migrations do banco
test/             # Testes
```

## Convenções

### Nomenclatura

**Classes:**
- PascalCase
- Substantivos
- Descritivas

```php
class WithdrawService { }
class AccountRepository { }
```

**Métodos:**
- camelCase
- Verbos
- Descritivos

```php
public function processWithdraw() { }
public function findById() { }
```

**Variáveis:**
- camelCase
- Descritivas
- Sem abreviações

```php
$accountId = '...';
$withdrawAmount = 100.00;
```

### Arquivos

- Um arquivo por classe
- Nome do arquivo = Nome da classe
- PSR-4 autoloading

```
App\Service\WithdrawService
→ app/Service/WithdrawService.php
```

## Testes

### Estrutura

```
test/
├── Unit/          # Testes unitários
├── Integration/   # Testes de integração
└── E2E/          # Testes end-to-end
```

### Exemplo

```php
<?php

namespace HyperfTest\Unit\Service;

use App\Service\WithdrawService;
use PHPUnit\Framework\TestCase;

class WithdrawServiceTest extends TestCase
{
    public function testWithdrawSuccess()
    {
        // Arrange
        $service = new WithdrawService();
        
        // Act
        $result = $service->withdraw('account-id', [
            'amount' => 100.00,
        ]);
        
        // Assert
        $this->assertTrue($result);
    }
}
```

## Recursos

### Documentação

- [README.md](README.md) - Visão geral
- [ARCHITECTURE.md](ARCHITECTURE.md) - Arquitetura
- [API.md](API.md) - API docs

### Ferramentas

- [PHP-CS-Fixer](https://github.com/FriendsOfPHP/PHP-CS-Fixer)
- [PHPStan](https://phpstan.org/)
- [PHPUnit](https://phpunit.de/)

### Links Úteis

- [PSR-12](https://www.php-fig.org/psr/psr-12/)
- [Conventional Commits](https://www.conventionalcommits.org/)
- [Hyperf Docs](https://hyperf.wiki)

## Perguntas?

Se tiver dúvidas:

1. Consulte a [documentação](INDEX.md)
2. Abra uma issue com label `question`
3. Entre em contato com os mantenedores

## Agradecimentos

Obrigado por contribuir! Cada contribuição, por menor que seja, é valiosa. 🙏

---

**Happy Coding!** 🚀
