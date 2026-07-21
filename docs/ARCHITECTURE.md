# VOXEL Integration Center — Arquitetura Detalhada

**Versão:** 1.0  
**Data:** 21 de Julho de 2026  
**Autor:** Manus AI - Enterprise Architecture

---

## 1. Visão Geral

O VOXEL Integration Center é um HUB central de comunicação que intermedia todas as interações entre os sistemas do ecossistema VOXEL (PACS, Copilot, ERP) e serviços externos (Orthanc, OpenAI, Asaas, etc.).

**Princípios Arquiteturais:**
- **Desacoplamento:** Cada sistema comunica com o Hub, não com os outros
- **Resiliência:** Circuit breaker, retry logic, fallback strategies
- **Observabilidade:** Logs centralizados, métricas, alertas
- **Escalabilidade:** Cache distribuído, rate limiting, load balancing
- **Segurança:** Autenticação centralizada, autorização consistente
- **Extensibilidade:** Novas integrações sem alterar sistemas existentes

---

## 2. Camadas de Arquitetura

### 2.1 API Gateway Layer

**Responsabilidade:** Roteamento, rate limiting, autenticação inicial, logging

**Componentes:**
- Kong ou Traefik para roteamento
- Rate limiter por tenant e usuário
- Validação de token JWT
- CORS management
- Request/response logging

**Fluxo:**
```
Cliente HTTP
    ↓
API Gateway (Kong)
    ├─ Rate Limit Check
    ├─ Auth Validation
    ├─ Request Logging
    ↓
Integration Center
```

### 2.2 Authentication & Authorization Layer

**Responsabilidade:** Autenticação centralizada, autorização RBAC, gerenciamento de tokens

**Componentes:**
- Authentication Service (OAuth2, JWT)
- Authorization Service (RBAC)
- Token Manager (geração, validação, revogação)
- User Repository

**Fluxo:**
```
Login Request
    ↓
Auth Service
    ├─ Validar credenciais
    ├─ Gerar JWT token
    ├─ Gerar refresh token
    ↓
Client (recebe tokens)
    ↓
Requisições subsequentes
    ├─ JWT token no header
    ├─ API Gateway valida
    ├─ Auth Service autoriza
    ↓
Recurso protegido
```

### 2.3 Event Bus Layer

**Responsabilidade:** Pub/Sub de eventos, garantia de entrega, retry automático

**Componentes:**
- RabbitMQ ou Redis Streams
- Event Publisher
- Event Consumer
- Event Store (persistência)
- Dead Letter Queue

**Fluxo:**
```
Sistema A
    ├─ Evento disparado
    ├─ Publicar no Event Bus
    ↓
Event Bus (RabbitMQ)
    ├─ Persistir evento
    ├─ Rotear para consumidores
    ↓
Sistema B, C, D (consumidores)
    ├─ Receber evento
    ├─ Processar
    ├─ Confirmar entrega
```

### 2.4 Connector Layer

**Responsabilidade:** Integração com sistemas externos, circuit breaker, retry logic

**Componentes:**
- Connector Registry
- Connector Base Class
- Específicos: OrthancConnector, OpenAIConnector, AsaasConnector, etc.
- Circuit Breaker
- Retry Manager

**Fluxo:**
```
Requisição para Orthanc
    ↓
Connector Registry
    ├─ Obter OrthancConnector
    ├─ Verificar Circuit Breaker
    ↓
Circuit Breaker
    ├─ Estado: closed → executar
    ├─ Estado: open → fallback
    ├─ Estado: half-open → tentar
    ↓
OrthancConnector
    ├─ Fazer requisição HTTP
    ├─ Registrar sucesso/falha
    ↓
Resposta ao cliente
```

### 2.5 Logging & Monitoring Layer

**Responsabilidade:** Logs centralizados, métricas, alertas, tracing distribuído

**Componentes:**
- Logger Service (ELK Stack)
- Metrics Collector (Prometheus)
- Alert Manager
- Tracer (Jaeger)
- Health Check Service

**Fluxo:**
```
Requisição
    ├─ Gerar Trace ID
    ├─ Logger registra início
    ↓
Processamento
    ├─ Logger registra eventos
    ├─ Metrics coleta dados
    ├─ Tracer registra spans
    ↓
Resposta
    ├─ Logger registra resultado
    ├─ Enviar para ELK
    ├─ Enviar métricas para Prometheus
    ├─ Enviar traces para Jaeger
```

---

## 3. Módulos Principais

### 3.1 Core Module

**Localização:** `/Core`

**Responsabilidades:**
- Router: Roteamento HTTP
- Database: Conexão com banco
- Logger: Logging estruturado
- Cache: Cache distribuído
- CircuitBreaker: Proteção contra falhas
- Event: Classe base de eventos

**Exemplos de Uso:**

```php
// Router
Router::get('/api/v1/studies', 'StudiesController@index');

// Logger
Logger::info('Study created', ['study_id' => 123, 'tenant_id' => 456]);

// Cache
Cache::set('studies:123', $data, 3600);

// CircuitBreaker
$cb = new CircuitBreaker('orthanc', 5, 2, 60);
$result = $cb->call(
    fn() => $orthanc->getStudies(),
    fn() => [] // fallback
);
```

### 3.2 Contracts Module

**Localização:** `/Contracts`

**Responsabilidades:**
- Definir interfaces para componentes principais
- Garantir consistência entre implementações
- Facilitar testes e mocking

**Interfaces:**
- `ConnectorInterface`: Padrão para conectores
- `EventInterface`: Padrão para eventos
- `AuthServiceInterface`: Padrão para autenticação
- `LoggerInterface`: Padrão para logging

### 3.3 Connectors Module

**Localização:** `/Connectors`

**Responsabilidades:**
- Integração com sistemas externos
- Implementar ConnectorInterface
- Usar Circuit Breaker
- Retry logic

**Conectores Implementados:**
- `OrthancConnector`: Sincronização de estudos DICOM
- `OpenAIConnector`: Geração de laudos com IA
- `AsaasConnector`: Processamento de pagamentos
- `FHIRConnector`: Interoperabilidade FHIR
- `HL7Connector`: Interoperabilidade HL7

**Exemplo de Conector:**

```php
class OrthancConnector extends BaseConnector implements ConnectorInterface
{
    public function authenticate(): bool
    {
        return $this->circuitBreaker->call(
            fn() => $this->ping()
        );
    }

    public function execute(string $operation, array $params = []): array
    {
        return $this->circuitBreaker->call(
            fn() => $this->$operation($params),
            fn() => ['success' => false, 'error' => 'Circuit breaker open']
        );
    }

    private function ping(): bool
    {
        $response = $this->request('/system');
        return $response['success'];
    }

    private function getStudies(array $params): array
    {
        return $this->request('/studies?expand');
    }
}
```

### 3.4 Auth Module

**Localização:** `/Auth`

**Responsabilidades:**
- Autenticação centralizada (OAuth2, JWT)
- Autorização RBAC
- Gerenciamento de tokens
- Auditoria de login

**Componentes:**
- `AuthenticationService`: Login, logout, refresh
- `AuthorizationService`: Permission checking
- `JWTManager`: Geração e validação de JWT
- `RBACManager`: Gerenciamento de roles e permissions

### 3.5 EventBus Module

**Localização:** `/EventBus`

**Responsabilidades:**
- Pub/Sub de eventos
- Garantia de entrega
- Retry automático
- Event Store

**Componentes:**
- `EventBus`: Interface principal
- `EventPublisher`: Publicar eventos
- `EventConsumer`: Consumir eventos
- `EventStore`: Persistência de eventos

**Exemplo de Uso:**

```php
// Publicar evento
$event = new StudyCreatedEvent(
    aggregateId: $studyId,
    aggregateType: 'study',
    payload: ['study_data' => ...],
    tenantId: $tenantId
);
$eventBus->publish($event);

// Consumir evento
$eventBus->subscribe('study.created', function(Event $event) {
    // Processar evento
    Logger::info('Study created', $event->toArray());
});
```

### 3.6 Gateway Module

**Localização:** `/Gateway`

**Responsabilidades:**
- Rate limiting
- Request validation
- Response formatting
- Error handling

**Componentes:**
- `RateLimiter`: Limitar requisições por tenant/usuário
- `RequestValidator`: Validar requisições
- `ResponseFormatter`: Formatar respostas
- `ErrorHandler`: Tratamento centralizado de erros

### 3.7 Monitoring Module

**Localização:** `/Monitoring`

**Responsabilidades:**
- Coletar métricas
- Health checks
- Alertas
- Tracing distribuído

**Componentes:**
- `MetricsCollector`: Coletar métricas para Prometheus
- `HealthCheck`: Verificar saúde de componentes
- `AlertManager`: Gerenciar alertas
- `Tracer`: Rastreamento distribuído com Jaeger

---

## 4. Fluxos de Integração

### 4.1 Fluxo: Estudo Chega no PACS

```
1. Orthanc recebe DICOM via DICOM protocol
2. Orthanc publica webhook para Integration Center
3. Integration Center recebe webhook em /webhooks/orthanc
4. Validar assinatura do webhook
5. Criar evento StudyCreatedEvent
6. Publicar evento no Event Bus
7. PACS consome evento, atualiza banco
8. Copilot consome evento, prepara laudo
9. ERP consome evento, atualiza CRM
10. Notification Service consome evento, notifica médico
```

### 4.2 Fluxo: Laudo é Gerado

```
1. Copilot gera laudo com IA via Integration Center
2. Copilot publica evento LaudoCreatedEvent
3. Integration Center recebe evento
4. Validar autorização do Copilot
5. Publicar evento no Event Bus
6. PACS consome evento, atualiza worklist
7. ERP consome evento, atualiza CRM
8. Notification Service consome evento, notifica paciente
```

### 4.3 Fluxo: Pagamento é Processado

```
1. ERP inicia pagamento via Integration Center
2. Integration Center chama Asaas connector
3. Circuit Breaker verifica estado
4. Asaas processa pagamento
5. Asaas publica webhook para Integration Center
6. Integration Center recebe webhook
7. Criar evento PaymentCompletedEvent
8. Publicar evento no Event Bus
9. PACS consome evento, libera acesso
10. Copilot consome evento, libera laudo
11. Notification Service consome evento, notifica cliente
```

---

## 5. Segurança

### 5.1 Autenticação

- **OAuth2:** Para login de usuários
- **JWT:** Para autorização de requisições
- **Refresh Token:** Para renovação de tokens
- **Token Blacklist:** Para logout

### 5.2 Autorização

- **RBAC:** Role-Based Access Control
- **Tenant Isolation:** Isolamento de dados por tenant
- **Resource-Level Authorization:** Autorização por recurso

### 5.3 Criptografia

- **TLS 1.2+:** Para comunicação
- **bcrypt:** Para hash de senhas
- **Secrets Encryption:** Para credenciais em repouso

### 5.4 Rate Limiting

- **Por Tenant:** 10.000 requisições/hora
- **Por Usuário:** 1.000 requisições/hora
- **Por Endpoint:** Variável conforme criticidade

---

## 6. Escalabilidade

### 6.1 Horizontal Scaling

- **Stateless:** Cada instância é independente
- **Load Balancer:** Distribuir requisições
- **Session Store:** Redis para sessões distribuídas

### 6.2 Caching

- **Redis:** Cache distribuído
- **TTL:** Configurável por tipo de dado
- **Invalidação:** Automática ou manual

### 6.3 Database

- **Read Replicas:** Para leitura
- **Write Master:** Para escrita
- **Connection Pool:** Reutilizar conexões

---

## 7. Observabilidade

### 7.1 Logging

- **Centralized:** ELK Stack
- **Structured:** JSON format
- **Correlation:** Trace ID para correlação
- **Retention:** 30 dias padrão

### 7.2 Metrics

- **Prometheus:** Coleta de métricas
- **Grafana:** Visualização
- **Alertas:** Automáticos para SLA violations

### 7.3 Tracing

- **Jaeger:** Rastreamento distribuído
- **Spans:** Por requisição
- **Context Propagation:** Entre serviços

---

## 8. Deployment

### 8.1 Docker

- **Dockerfile:** Containerização
- **Docker Compose:** Orquestração local
- **Health Checks:** Verificação de saúde

### 8.2 Kubernetes (Futuro)

- **Helm Charts:** Deployment
- **Service Mesh:** Istio
- **Auto-scaling:** HPA

---

## 9. Próximos Passos

1. **Fase 2:** Implementar Authentication Service e Authorization Service
2. **Fase 3:** Integrar PACS, Copilot e ERP
3. **Fase 4:** Implementar conectores (Orthanc, OpenAI, Asaas)
5. **Fase 5:** Otimização, security audit, documentação final

---

**Documento Preparado por:** Manus AI - Enterprise Architecture  
**Status:** ✅ Pronto para Implementação
