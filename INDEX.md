# 📚 Índice da Documentação - SaquePix

Bem-vindo à documentação completa do projeto SaquePix. Este índice ajuda você a navegar por toda a documentação disponível.

## 🚀 Início Rápido

Novo no projeto? Comece aqui:

1. **[QUICKSTART.md](QUICKSTART.md)** - Guia de início rápido (5 minutos)
2. **[README.md](README.md)** - Visão geral completa do projeto
3. **[EXAMPLES.md](EXAMPLES.md)** - Exemplos práticos de uso

## 📖 Documentação Principal

### Essencial

- **[README.md](README.md)**
  - Visão geral do projeto
  - Tecnologias utilizadas
  - Como executar
  - Estrutura do banco de dados
  - API endpoints
  - Testes

- **[QUICKSTART.md](QUICKSTART.md)**
  - Pré-requisitos
  - Início rápido (Windows/Linux/Mac)
  - Primeiro teste
  - Comandos úteis
  - Próximos passos

- **[SUMMARY.md](SUMMARY.md)**
  - Sumário executivo
  - Status do projeto
  - Funcionalidades implementadas
  - Métricas do projeto
  - Diferenciais técnicos

### Arquitetura e Design

- **[ARCHITECTURE.md](ARCHITECTURE.md)**
  - Visão geral da arquitetura
  - Diagrama de componentes
  - Camadas da aplicação
  - Padrões de design
  - Garantias de consistência
  - Escalabilidade horizontal
  - Observabilidade
  - Segurança
  - Performance

- **[DECISIONS.md](DECISIONS.md)**
  - Decisões técnicas detalhadas
  - Justificativas
  - Alternativas consideradas
  - Trade-offs
  - Melhorias futuras

### API

- **[API.md](API.md)**
  - Documentação completa da API
  - Endpoints disponíveis
  - Request/Response formats
  - Códigos de erro
  - Exemplos em várias linguagens
  - Regras de negócio
  - Rate limiting

### Exemplos e Tutoriais

- **[EXAMPLES.md](EXAMPLES.md)**
  - Exemplos de requisições
  - Casos de uso comuns
  - Consultas SQL úteis
  - Testes de concorrência
  - Collection do Postman

### Troubleshooting

- **[TROUBLESHOOTING.md](TROUBLESHOOTING.md)**
  - Problemas comuns e soluções
  - Comandos de diagnóstico
  - Problemas de performance
  - Recuperação de desastres
  - Checklist de troubleshooting

### Deploy

- **[DEPLOY.md](DEPLOY.md)**
  - Guia completo de deploy
  - Configuração para produção
  - Segurança
  - Monitoramento
  - Backup e restore
  - CI/CD
  - Escalabilidade
  - Rollback

### Histórico

- **[CHANGELOG.md](CHANGELOG.md)**
  - Histórico de versões
  - Funcionalidades adicionadas
  - Mudanças e melhorias
  - Roadmap futuro

### Recursos Visuais

- **[DIAGRAMS.md](DIAGRAMS.md)**
  - Diagramas de arquitetura
  - Fluxos de processo
  - Modelos de dados
  - Diagramas ASCII

- **[PRESENTATION.md](PRESENTATION.md)**
  - Apresentação técnica
  - Slides resumidos
  - Métricas e comparações
  - Material para apresentações

## 📁 Estrutura de Arquivos

```
saque-pix/
├── 📄 INDEX.md                    # Este arquivo
├── 📄 README.md                   # Documentação principal
├── 📄 QUICKSTART.md              # Início rápido
├── 📄 SUMMARY.md                 # Sumário executivo
├── 📄 ARCHITECTURE.md            # Arquitetura detalhada
├── 📄 DECISIONS.md               # Decisões técnicas
├── 📄 API.md                     # Documentação da API
├── 📄 EXAMPLES.md                # Exemplos de uso
├── 📄 TROUBLESHOOTING.md         # Solução de problemas
├── 📄 DEPLOY.md                  # Guia de deploy
├── 📄 CHANGELOG.md               # Histórico de versões
├── 📄 DIAGRAMS.md                # Diagramas visuais
├── 📄 PRESENTATION.md            # Apresentação técnica
├── 📄 LICENSE                    # Licença MIT
│
├── 📂 app/                       # Código da aplicação
│   ├── 📂 Controller/           # Controllers HTTP
│   ├── 📂 Service/              # Lógica de negócio
│   ├── 📂 Repository/           # Acesso a dados
│   ├── 📂 Model/                # Models do banco
│   ├── 📂 Exception/            # Exceptions
│   └── 📂 Cron/                 # Jobs agendados
│
├── 📂 config/                    # Configurações
│   ├── 📂 autoload/             # Configs auto-carregadas
│   ├── 📄 container.php         # Container DI
│   ├── 📄 config.php            # Config principal
│   └── 📄 routes.php            # Rotas
│
├── 📂 migrations/                # Migrations do banco
│   ├── 📄 *_create_account_table.php
│   ├── 📄 *_create_account_withdraw_table.php
│   └── 📄 *_create_account_withdraw_pix_table.php
│
├── 📂 scripts/                   # Scripts auxiliares
│   ├── 📄 setup.sh              # Setup Linux/Mac
│   ├── 📄 setup.bat             # Setup Windows
│   ├── 📄 test-withdraw.sh      # Testes Linux/Mac
│   └── 📄 test-withdraw.bat     # Testes Windows
│
├── 📂 seeders/                   # Seeders do banco
│   └── 📄 AccountSeeder.php
│
├── 📂 test/                      # Testes
│   └── 📄 bootstrap.php
│
├── 📄 docker-compose.yml         # Orquestração Docker
├── 📄 Dockerfile                 # Imagem Docker
├── 📄 .env.example               # Exemplo de variáveis
├── 📄 .gitignore                 # Git ignore
├── 📄 .dockerignore              # Docker ignore
├── 📄 composer.json              # Dependências PHP
├── 📄 Makefile                   # Comandos make
├── 📄 phpunit.xml                # Config PHPUnit
├── 📄 phpstan.neon               # Config PHPStan
└── 📄 .php-cs-fixer.php          # Config PHP-CS-Fixer
```

## 🎯 Guias por Persona

### Desenvolvedor Iniciante

1. [QUICKSTART.md](QUICKSTART.md) - Comece aqui
2. [README.md](README.md) - Entenda o projeto
3. [EXAMPLES.md](EXAMPLES.md) - Veja exemplos práticos
4. [TROUBLESHOOTING.md](TROUBLESHOOTING.md) - Resolva problemas

### Desenvolvedor Experiente

1. [ARCHITECTURE.md](ARCHITECTURE.md) - Entenda a arquitetura
2. [DECISIONS.md](DECISIONS.md) - Entenda as decisões
3. [API.md](API.md) - Documentação da API
4. Código fonte em `app/`

### DevOps / SRE

1. [DEPLOY.md](DEPLOY.md) - Deploy em produção
2. [ARCHITECTURE.md](ARCHITECTURE.md) - Arquitetura e escalabilidade
3. [TROUBLESHOOTING.md](TROUBLESHOOTING.md) - Diagnóstico
4. `docker-compose.yml` - Infraestrutura

### Product Manager / Tech Lead

1. [SUMMARY.md](SUMMARY.md) - Visão executiva
2. [CHANGELOG.md](CHANGELOG.md) - O que foi feito
3. [DECISIONS.md](DECISIONS.md) - Por que foi feito assim
4. [README.md](README.md) - Visão geral técnica

### QA / Tester

1. [EXAMPLES.md](EXAMPLES.md) - Casos de teste
2. [API.md](API.md) - Endpoints e validações
3. [TROUBLESHOOTING.md](TROUBLESHOOTING.md) - Problemas conhecidos
4. Scripts em `scripts/`

## 🔍 Busca Rápida

### Como fazer...

- **Instalar o projeto?** → [QUICKSTART.md](QUICKSTART.md)
- **Realizar um saque?** → [EXAMPLES.md](EXAMPLES.md)
- **Deploy em produção?** → [DEPLOY.md](DEPLOY.md)
- **Resolver um erro?** → [TROUBLESHOOTING.md](TROUBLESHOOTING.md)
- **Entender a arquitetura?** → [ARCHITECTURE.md](ARCHITECTURE.md)
- **Ver exemplos de código?** → [EXAMPLES.md](EXAMPLES.md)
- **Configurar monitoramento?** → [DEPLOY.md](DEPLOY.md)
- **Escalar horizontalmente?** → [ARCHITECTURE.md](ARCHITECTURE.md)

### Conceitos

- **Strategy Pattern** → [ARCHITECTURE.md](ARCHITECTURE.md) + [DECISIONS.md](DECISIONS.md)
- **Repository Pattern** → [ARCHITECTURE.md](ARCHITECTURE.md) + [DECISIONS.md](DECISIONS.md)
- **Locks Pessimistas** → [ARCHITECTURE.md](ARCHITECTURE.md) + [DECISIONS.md](DECISIONS.md)
- **Escalabilidade** → [ARCHITECTURE.md](ARCHITECTURE.md) + [DEPLOY.md](DEPLOY.md)
- **Observabilidade** → [ARCHITECTURE.md](ARCHITECTURE.md) + [DEPLOY.md](DEPLOY.md)
- **Segurança** → [ARCHITECTURE.md](ARCHITECTURE.md) + [DEPLOY.md](DEPLOY.md)

### Tecnologias

- **Hyperf** → [README.md](README.md) + [DECISIONS.md](DECISIONS.md)
- **Docker** → [README.md](README.md) + [DEPLOY.md](DEPLOY.md)
- **MySQL** → [README.md](README.md) + [ARCHITECTURE.md](ARCHITECTURE.md)
- **Swoole** → [DECISIONS.md](DECISIONS.md) + [ARCHITECTURE.md](ARCHITECTURE.md)

## 📊 Estatísticas da Documentação

- **Total de Arquivos**: 14 documentos
- **Total de Linhas**: ~6000+ linhas
- **Cobertura**: 100% do projeto documentado
- **Idioma**: Português (BR)
- **Formato**: Markdown

## 🔗 Links Externos

### Tecnologias

- [Hyperf Framework](https://hyperf.wiki)
- [Docker](https://docker.com)
- [MySQL](https://mysql.com)
- [Swoole](https://swoole.com)

### Padrões e Práticas

- [PSR-12](https://www.php-fig.org/psr/psr-12/)
- [SOLID Principles](https://en.wikipedia.org/wiki/SOLID)
- [12 Factor App](https://12factor.net/)
- [Semantic Versioning](https://semver.org/)

## 📝 Como Contribuir com a Documentação

1. Identifique o arquivo apropriado
2. Faça as alterações necessárias
3. Mantenha o formato Markdown
4. Atualize este índice se adicionar novos arquivos
5. Commit com mensagem descritiva

## 🆘 Precisa de Ajuda?

1. **Problema técnico?** → [TROUBLESHOOTING.md](TROUBLESHOOTING.md)
2. **Dúvida sobre API?** → [API.md](API.md)
3. **Como fazer algo?** → [EXAMPLES.md](EXAMPLES.md)
4. **Entender decisão?** → [DECISIONS.md](DECISIONS.md)

## ✅ Checklist de Leitura

Para novos desenvolvedores, recomendamos ler nesta ordem:

- [ ] [QUICKSTART.md](QUICKSTART.md) - Configurar ambiente
- [ ] [README.md](README.md) - Entender o projeto
- [ ] [ARCHITECTURE.md](ARCHITECTURE.md) - Entender arquitetura
- [ ] [API.md](API.md) - Conhecer a API
- [ ] [EXAMPLES.md](EXAMPLES.md) - Ver exemplos
- [ ] [DECISIONS.md](DECISIONS.md) - Entender decisões
- [ ] [TROUBLESHOOTING.md](TROUBLESHOOTING.md) - Resolver problemas
- [ ] [DEPLOY.md](DEPLOY.md) - Deploy em produção

## 📅 Última Atualização

**Data**: 2024-11-10  
**Versão**: 1.0.0  
**Status**: ✅ Completo

---

**Navegação Rápida:**
[Início](#-índice-da-documentação---saquepix) | 
[Documentação](#-documentação-principal) | 
[Arquitetura](#arquitetura-e-design) | 
[API](#api) | 
[Deploy](#deploy) | 
[Ajuda](#-precisa-de-ajuda)
