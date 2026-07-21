# VOXEL Integration Center

**HUB Central de Integração do Ecossistema VOXEL**

O VOXEL Integration Center é o núcleo de comunicação centralizado do ecossistema VOXEL. Nenhum sistema comunica diretamente com outro; toda comunicação passa obrigatoriamente pelo Integration Center, garantindo desacoplamento, resiliência e observabilidade.

---

## 🎯 Visão Geral

### Propósito

O Integration Center transforma a arquitetura VOXEL de **ponto-a-ponto acoplada** para **hub-and-spoke desacoplada**, permitindo:

- **Desacoplamento:** Cada sistema comunica com o Hub, não com os outros
- **Resiliência:** Circuit breaker, retry logic, fallback strategies
- **Observabilidade:** Logs centralizados, métricas, alertas
- **Escalabilidade:** Cache distribuído, rate limiting, load balancing
- **Segurança:** Autenticação centralizada, autorização consistente
- **Extensibilidade:** Novas integrações sem alterar sistemas existentes

### Arquitetura Hub-and-Spoke

```
┌─────────────────────────────────────────────────────────────┐
│                   VOXEL Integration Center                   │
│                                                               │
│  ┌──────────────────────────────────────────────────────┐   │
│  │           API Gateway + Rate Limiting                │   │
│  │         (Kong / Traefik / AWS API Gateway)           │   │
│  └──────────────────────────────────────────────────────┘   │
│                            ↕                                  │
│  ┌──────────────────────────────────────────────────────┐   │
│  │         Authentication & Authorization               │   │
│  │              (OAuth2 / JWT / RBAC)                   │   │
│  └──────────────────────────────────────────────────────┘   │
│                            ↕                                  │
│  ┌──────────────────────────────────────────────────────┐   │
│  │              Event Bus / Message Queue               │   │
│  │        (RabbitMQ / Redis Streams / Kafka)            │   │
│  └──────────────────────────────────────────────────────┘   │
│                            ↕                                  │
│  ┌──────────────────────────────────────────────────────┐   │
│  │    Connector Registry & Orchestration                │   │
│  │  (Orthanc, OpenAI, Asaas, FHIR, HL7, etc.)          │   │
│  └──────────────────────────────────────────────────────┘   │
│                            ↕                                  │
│  ┌──────────────────────────────────────────────────────┐   │
│  │     Logging, Monitoring, Tracing, Metrics            │   │
│  │          (ELK / Prometheus / Jaeger)                 │   │
│  └──────────────────────────────────────────────────────┘   │
└─────────────────────────────────────────────────────────────┘
       ↑              ↑              ↑              ↑
       │              │              │              │
   PACS API      Copilot API     ERP API      External APIs
```

---

## 📁 Estrutura de Módulos

```
VOXEL-INTEGRATION-CENTER/
├── Core/                    # Núcleo da aplicação
│   ├── Router.php          # Roteador HTTP
│   ├── Database.php        # Conexão com banco
│   ├── Logger.php          # Sistema de logs
│   ├── Cache.php           # Cache distribuído
│   └── CircuitBreaker.php  # Proteção de falhas
│
├── Contracts/              # Interfaces e contratos
│   ├── ConnectorInterface.php
│   ├── EventInterface.php
│   ├── AuthServiceInterface.php
│   └── LoggerInterface.php
│
├── SDK/                    # SDK para clientes
│   ├── Client.php          # Cliente HTTP
│   ├── EventPublisher.php  # Publicador de eventos
│   └── AuthToken.php       # Gerenciamento de tokens
│
├── Connectors/             # Conectores para sistemas externos
│   ├── OrthancConnector.php
│   ├── OpenAIConnector.php
│   ├── AsaasConnector.php
│   ├── FHIRConnector.php
│   └── HL7Connector.php
│
├── Auth/                   # Autenticação e Autorização
│   ├── AuthenticationService.php
│   ├── AuthorizationService.php
│   ├── JWTManager.php
│   └── RBACManager.php
│
├── Gateway/                # API Gateway
│   ├── RateLimiter.php
│   ├── RequestValidator.php
│   └── ResponseFormatter.php
│
├── EventBus/               # Barramento de Eventos
│   ├── EventBus.php
│   ├── EventPublisher.php
│   ├── EventConsumer.php
│   └── EventStore.php
│
├── Monitoring/             # Monitoramento e Observabilidade
│   ├── MetricsCollector.php
│   ├── HealthCheck.php
│   ├── AlertManager.php
│   └── Tracer.php
│
├── app/                    # Aplicação principal
│   ├── Controllers/
│   ├── Models/
│   ├── Services/
│   └── Views/
│
├── config/                 # Configurações
├── database/               # Migrations e seeds
├── docs/                   # Documentação
├── tests/                  # Testes
├── docker/                 # Docker Compose
└── README.md              # Este arquivo
```

---

## 🚀 Quick Start

### Pré-requisitos

- PHP 8.1+
- MySQL 5.7 ou 8.0
- Redis 6.0+
- RabbitMQ 3.10+
- Docker e Docker Compose (recomendado)

### Instalação

```bash
# Clonar repositório
git clone https://github.com/ASOARESBH/VOXEL-INTEGRATION-CENTER.git
cd VOXEL-INTEGRATION-CENTER

# Copiar .env
cp .env.example .env

# Instalar dependências
composer install

# Iniciar com Docker Compose
docker-compose up -d

# Executar migrations
php artisan migrate

# Iniciar servidor
php -S localhost:8080
```

### Acessar

- **API:** http://localhost:8080/api/v1
- **Health Check:** http://localhost:8080/api/v1/health
- **Kong Admin:** http://localhost:8001
- **Kibana (Logs):** http://localhost:5601
- **Grafana (Métricas):** http://localhost:3000

---

## 📚 Documentação

- **[ARCHITECTURE.md](docs/ARCHITECTURE.md)** - Arquitetura detalhada
- **[API.md](docs/API.md)** - Referência de APIs
- **[EVENTS.md](docs/EVENTS.md)** - Barramento de eventos
- **[CONNECTORS.md](docs/CONNECTORS.md)** - Guia de conectores
- **[DEPLOYMENT.md](docs/DEPLOYMENT.md)** - Guia de deploy

---

## 🔌 Conectores Suportados

| Conector | Status | Propósito |
|---|---|---|
| **Orthanc** | ✅ Ativo | Sincronização de estudos DICOM |
| **OpenAI** | ✅ Ativo | Geração de laudos com IA |
| **Claude** | ✅ Ativo | Alternativa de IA |
| **Gemini** | ✅ Ativo | Alternativa de IA |
| **Asaas** | ✅ Ativo | Processamento de pagamentos |
| **SMTP** | ✅ Ativo | Envio de e-mail |
| **WhatsApp** | 🔄 Em desenvolvimento | Notificações |
| **SMS** | 🔄 Em desenvolvimento | Notificações |
| **FHIR** | 🔄 Em desenvolvimento | Interoperabilidade |
| **HL7** | 🔄 Em desenvolvimento | Interoperabilidade |

---

## 🎯 Eventos Principais

O Integration Center publica e consome os seguintes eventos:

```
study.created          → Novo estudo disponível
study.updated          → Estudo atualizado
study.assigned         → Estudo atribuído a médico
study.opened           → Estudo aberto no viewer
study.reported         → Laudo gerado
study.signed           → Laudo assinado
study.delivered        → Laudo entregue

patient.created        → Novo paciente
patient.updated        → Paciente atualizado

laudo.created          → Novo laudo
laudo.updated          → Laudo atualizado
laudo.signed           → Laudo assinado
laudo.delivered        → Laudo entregue

payment.created        → Novo pagamento
payment.completed      → Pagamento processado
payment.failed         → Pagamento falhou
payment.refunded       → Pagamento reembolsado

webhook.received       → Webhook recebido
notification.sent      → Notificação enviada
```

---

## 🔐 Segurança

O Integration Center implementa múltiplas camadas de segurança:

- **Autenticação:** OAuth2 + JWT
- **Autorização:** RBAC (Role-Based Access Control)
- **Criptografia:** TLS 1.2+ para comunicação
- **Rate Limiting:** Por tenant e usuário
- **Secrets Management:** Vault para credenciais
- **Auditoria:** Audit Trail centralizado
- **LGPD:** Conformidade com privacidade de dados

---

## 📊 Monitoramento

O Integration Center fornece observabilidade completa:

- **Logs:** Centralizados em ELK Stack
- **Métricas:** Prometheus + Grafana
- **Tracing:** Jaeger para rastreamento distribuído
- **Health Checks:** Status de todos os componentes
- **Alertas:** Automáticos para SLA violations

---

## 🧪 Testes

```bash
# Executar testes unitários
composer test

# Executar análise estática
composer stan

# Executar linter
composer lint

# Corrigir problemas de estilo
composer fix
```

---

## 📈 Roadmap

### Fase 1: Fundação (Semanas 1-4)
- [ ] Setup Docker Compose
- [ ] Implementar Event Bus
- [ ] Implementar Circuit Breaker
- [ ] Criar abstrações de integração

### Fase 2: Centralização (Semanas 5-8)
- [ ] Implementar Authentication Service
- [ ] Implementar Authorization Service
- [ ] Implementar Logging Service
- [ ] Implementar API Gateway

### Fase 3: Integração (Semanas 9-12)
- [ ] Integrar PACS
- [ ] Integrar Copilot
- [ ] Integrar ERP
- [ ] Testes e-to-e

### Fase 4: Otimização (Semanas 13+)
- [ ] Performance tuning
- [ ] Security audit
- [ ] Monitoring & alerting
- [ ] Documentação final

---

## 🤝 Contribuindo

1. Crie uma branch para sua feature (`git checkout -b feature/AmazingFeature`)
2. Commit suas mudanças (`git commit -m 'Add some AmazingFeature'`)
3. Push para a branch (`git push origin feature/AmazingFeature`)
4. Abra um Pull Request

---

## 📝 Licença

Proprietary — VOXEL

---

## 📞 Suporte

Para suporte, entre em contato com o time de desenvolvimento:

- **Email:** dev@voxel.local
- **Slack:** #voxel-integration-center
- **GitHub Issues:** [VOXEL-INTEGRATION-CENTER/issues](https://github.com/ASOARESBH/VOXEL-INTEGRATION-CENTER/issues)

---

**Desenvolvido com ❤️ por Manus AI**  
**Data:** 21 de Julho de 2026
