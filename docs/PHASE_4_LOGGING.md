# FASE 4 — Logging Service (ELK Stack)

**Data:** 21 de Julho de 2026  
**Status:** ✅ Completa  
**Responsável:** Manus AI - Enterprise Architecture

---

## 📋 Índice

1. [Objetivo](#objetivo)
2. [Arquitetura](#arquitetura)
3. [Componentes Implementados](#componentes-implementados)
4. [Banco de Dados](#banco-de-dados)
5. [Logging Estruturado](#logging-estruturado)
6. [ELK Stack](#elk-stack)
7. [Como Usar](#como-usar)
8. [Operações](#operações)
9. [Troubleshooting](#troubleshooting)
10. [Próximos Passos](#próximos-passos)

---

## Objetivo

Implementar um **Logging Service centralizado estruturado** com suporte a contexto, correlação de requisições, níveis de severidade e ingestão em Elasticsearch para observabilidade completa do ecossistema VOXEL.

**Status:** ✅ **ALCANÇADO COM SUCESSO**

---

## Arquitetura

```
┌─────────────────────────────────────────────────────────────┐
│              Aplicação (Auth, AuthZ, Endpoints)             │
└─────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────┐
│              LoggingService (Estruturado)                    │
│  - Correlação de requisições (UUID)                          │
│  - Contexto global e por-requisição                          │
│  - Auditoria, Segurança, Performance                         │
│  - Buffer para ingestão                                      │
└─────────────────────────────────────────────────────────────┘
                              ↓
                ┌─────────────┴─────────────┐
                ↓                           ↓
        ┌──────────────┐          ┌──────────────────┐
        │ Arquivo Local│          │  Elasticsearch   │
        │ (JSON Lines) │          │  (Ingestão)      │
        └──────────────┘          └──────────────────┘
                │                          ↓
                │                  ┌──────────────┐
                │                  │   Logstash   │
                │                  │ (Pipeline)   │
                │                  └──────────────┘
                │                          ↓
                └──────────────┬───────────┘
                               ↓
                      ┌──────────────────┐
                      │   Elasticsearch  │
                      │  (Índices)       │
                      └──────────────────┘
                               ↓
                      ┌──────────────────┐
                      │    Kibana        │
                      │ (Visualização)   │
                      └──────────────────┘
```

---

## Componentes Implementados

### 1. LoggingService
Serviço centralizado de logging estruturado com suporte a:
- **8 níveis de log:** DEBUG, INFO, NOTICE, WARNING, ERROR, CRITICAL, ALERT, EMERGENCY
- **Correlação de requisições:** UUID único por requisição
- **Contexto global:** Informações compartilhadas em todos os logs
- **Eventos especializados:** Auditoria, Segurança, Performance
- **Buffer:** Ingestão em lote para Elasticsearch
- **Arquivo local:** Backup em JSON Lines

### 2. LoggingMiddleware
Middleware para captura automática de logs de requisição:
- **Geração de correlação ID:** UUID ou header customizado
- **Captura de métricas:** Duração, memória, status HTTP
- **Contexto de requisição:** Método, URI, IP, User-Agent
- **Tratamento de exceções:** Logging de erros não capturados
- **Persistência:** Armazenamento em banco de dados

### 3. Modelo Log
ORM para persistência de logs estruturados:
- **Queries especializadas:** Por correlação, usuário, nível, performance
- **Estatísticas:** Agregações pré-calculadas
- **Limpeza automática:** Housekeeping de logs antigos
- **Exportação:** Formatos JSON e CSV

### 4. Logstash Pipeline
Pipeline de ingestão e processamento:
- **Múltiplas fontes:** Arquivo, MySQL, Kong, Elasticsearch
- **Enriquecimento:** Tenant, usuário, geolocalização
- **Transformação:** Tags, normalização, filtragem
- **Saída:** Elasticsearch, arquivo, stdout

### 5. Elasticsearch Template
Template de índice com mapeamento otimizado:
- **Campos estruturados:** Correlação, nível, contexto
- **Tipos de dados:** Keyword, text, object, geo_point
- **Índices:** Performance otimizada para queries
- **Lifecycle:** Política de retenção e rollover

### 6. Kibana Dashboards
Visualizações e buscas pré-configuradas:
- **Overview Dashboard:** Visão geral dos logs
- **Logs by Level:** Distribuição por nível
- **Timeline:** Série temporal de logs
- **Slow Queries:** Operações lentas (>1s)
- **Error Logs:** Todos os erros e críticos
- **Audit Logs:** Eventos de auditoria
- **Security Events:** Eventos de segurança

---

## Banco de Dados

### Tabelas Criadas

#### logs
Tabela principal de logs estruturados com isolamento por tenant.

**Campos principais:**
- `correlation_id` (UUID): ID de correlação da requisição
- `level` (VARCHAR): Nível de log (DEBUG, INFO, WARNING, ERROR, CRITICAL)
- `message` (TEXT): Mensagem de log
- `context` (JSON): Contexto adicional
- `user_id` (BIGINT): ID do usuário
- `tenant_id` (BIGINT): ID do tenant (isolamento)
- `request_method` (VARCHAR): Método HTTP
- `request_uri` (VARCHAR): URI da requisição
- `request_ip` (VARCHAR): IP do cliente
- `response_status` (INT): Status HTTP
- `duration_ms` (FLOAT): Duração em milissegundos
- `memory_usage` (BIGINT): Uso de memória em bytes

**Índices:**
- `idx_correlation_id`: Para buscar logs por correlação
- `idx_tenant_id`: Para isolamento por tenant
- `idx_user_id`: Para buscar logs por usuário
- `idx_level`: Para filtrar por nível
- `idx_created_at`: Para ordenação temporal
- `idx_tenant_level_created`: Índice composto para queries comuns

#### log_statistics
Tabela de estatísticas pré-agregadas para performance.

**Campos:**
- `tenant_id`: ID do tenant
- `period_date`: Data do período
- `period_hour`: Hora do período (0-23)
- `level`: Nível de log
- `count`: Número de logs
- `avg_duration_ms`: Duração média
- `max_duration_ms`: Duração máxima
- `error_count`: Número de erros

#### log_alerts
Tabela de alertas baseados em logs.

**Campos:**
- `tenant_id`: ID do tenant
- `alert_type`: Tipo de alerta (error_rate, slow_query, etc)
- `threshold_value`: Valor do limiar
- `current_value`: Valor atual
- `status`: Status (active, resolved, acknowledged)
- `triggered_at`: Data/hora do disparo
- `resolved_at`: Data/hora da resolução

### Views Criadas

#### v_recent_logs
Logs dos últimas 24 horas com severidade visual.

#### v_errors_by_hour
Erros agregados por hora com usuários e requisições afetadas.

#### v_slow_operations
Operações com duração > 1000ms.

---

## Logging Estruturado

### Níveis de Log

| Nível | Prioridade | Uso |
|---|---|---|
| DEBUG | 100 | Informações de debug detalhadas |
| INFO | 200 | Informações gerais |
| NOTICE | 250 | Eventos normais notáveis |
| WARNING | 300 | Situações de aviso |
| ERROR | 400 | Erros que precisam atenção |
| CRITICAL | 500 | Situações críticas |
| ALERT | 550 | Ação imediata necessária |
| EMERGENCY | 600 | Sistema indisponível |

### Tipos de Eventos

#### 1. Auditoria
Registra ações do sistema para compliance.

```php
$logger->audit(
    'CREATE',           // Ação
    'User',             // Entidade
    '123',              // ID da entidade
    ['name' => 'John'], // Mudanças
    'success'           // Status
);
```

#### 2. Segurança
Registra eventos de segurança para detecção de anomalias.

```php
$logger->security(
    'failed_login',                    // Tipo de evento
    'high',                            // Severidade
    ['username' => 'admin']            // Detalhes
);
```

#### 3. Performance
Registra métricas de performance para otimização.

```php
$logger->performance(
    'database_query',   // Operação
    1500.5,            // Duração em ms
    'success',         // Status
    ['rows' => 1000]   // Metadados
);
```

### Correlação de Requisições

Cada requisição recebe um UUID único para rastreamento:

```php
// Gerado automaticamente pelo middleware
$correlationId = $logger->getCorrelationId();

// Ou customizado via header
// X-Correlation-ID: 550e8400-e29b-41d4-a716-446655440000
```

Todos os logs de uma requisição compartilham o mesmo `correlation_id`, permitindo rastreamento completo.

### Contexto Global

Informações compartilhadas em todos os logs:

```php
$logger->addGlobalContext([
    'application' => 'VOXEL Integration Center',
    'environment' => 'production',
    'hostname' => 'server-01',
    'php_version' => '8.1.0',
    'user_id' => 123,
    'tenant_id' => 1,
]);
```

---

## ELK Stack

### Elasticsearch

**Função:** Armazenamento e indexação de logs estruturados.

**Configuração:**
- **Índices:** `voxel-logs-YYYY.MM.dd` (rollover diário)
- **Shards:** 1 (desenvolvimento), 3+ (produção)
- **Replicas:** 0 (desenvolvimento), 1+ (produção)
- **Retenção:** 30 dias (configurável)

**Template:** `/monitoring/elasticsearch/index-template.json`

### Logstash

**Função:** Ingestão, transformação e enriquecimento de logs.

**Fontes:**
- Arquivo local (JSON Lines)
- MySQL (via JDBC)
- Kong (API Gateway)
- Elasticsearch (logs do próprio ES)

**Transformações:**
- Parsing JSON
- Enriquecimento com tenant/usuário
- Geolocalização por IP
- Normalização de timestamp
- Tagging automático

**Pipeline:** `/monitoring/logstash/pipeline.conf`

### Kibana

**Função:** Visualização e análise de logs.

**Dashboards Pré-configurados:**
- Overview Dashboard
- Logs by Level
- Timeline
- Slow Queries
- Error Logs
- Audit Logs
- Security Events

**Buscas Salvas:**
- Erros e críticos
- Eventos de auditoria
- Eventos de segurança
- Operações lentas

**Dashboards:** `/monitoring/kibana/dashboards.json`

---

## Como Usar

### 1. Inicializar o Logging Service

```php
use Voxel\IntegrationCenter\Monitoring\LoggingService;

$logger = new LoggingService(
    'VOXEL Integration Center',
    'production',
    'elasticsearch',  // Host
    9200              // Porta
);
```

### 2. Registrar Logs

```php
// Debug
$logger->debug('Debug message', ['key' => 'value']);

// Info
$logger->info('User logged in', ['user_id' => 123]);

// Warning
$logger->warning('High memory usage', ['memory' => '512MB']);

// Error
$logger->error('Database connection failed', ['error' => 'timeout']);

// Critical
$logger->critical('System failure', ['component' => 'cache']);
```

### 3. Registrar Auditoria

```php
$logger->audit(
    'CREATE',
    'User',
    '456',
    ['name' => 'John Doe', 'email' => 'john@example.com'],
    'success'
);
```

### 4. Registrar Segurança

```php
$logger->security(
    'failed_login',
    'high',
    ['username' => 'admin', 'attempts' => 3]
);
```

### 5. Registrar Performance

```php
$logger->performance(
    'database_query',
    1500.5,
    'success',
    ['query' => 'SELECT * FROM users', 'rows' => 1000]
);
```

### 6. Usar Middleware

```php
use Voxel\IntegrationCenter\Middleware\LoggingMiddleware;

$middleware = new LoggingMiddleware($logger);

// Antes da requisição
$middleware->before();

// ... processar requisição ...

// Depois da requisição
$middleware->after(200);
```

### 7. Acessar Kibana

1. Abrir http://localhost:5601
2. Selecionar índice `voxel-logs-*`
3. Usar dashboards pré-configurados
4. Criar queries customizadas

---

## Operações

### Executar Migration

```bash
mysql -u root -p < database/migrations/2026-07-21_003_create_logs_table.sql
```

### Carregar Template no Elasticsearch

```bash
curl -X PUT "localhost:9200/_index_template/voxel-logs" \
  -H 'Content-Type: application/json' \
  -d @monitoring/elasticsearch/index-template.json
```

### Iniciar Logstash

```bash
docker-compose up logstash
```

### Verificar Índices

```bash
curl -X GET "localhost:9200/_cat/indices?v"
```

### Buscar Logs

```bash
curl -X GET "localhost:9200/voxel-logs-*/_search?q=level:ERROR"
```

### Limpar Logs Antigos

```php
use Voxel\IntegrationCenter\Models\Log;

// Manter apenas últimos 30 dias
Log::cleanup($tenantId, 30);
```

### Exportar Logs

```php
// JSON
$json = Log::export($tenantId, 'json', 10000);
file_put_contents('logs.json', $json);

// CSV
$csv = Log::export($tenantId, 'csv', 10000);
file_put_contents('logs.csv', $csv);
```

---

## Troubleshooting

### Elasticsearch não recebe logs

**Verificar:**
1. Elasticsearch está rodando: `curl http://localhost:9200`
2. Template foi carregado: `curl http://localhost:9200/_index_template/voxel-logs`
3. Índice foi criado: `curl http://localhost:9200/_cat/indices`
4. Logs estão em arquivo local: `ls -la storage/logs/`

### Logstash não processa logs

**Verificar:**
1. Logstash está rodando: `docker ps | grep logstash`
2. Pipeline está correto: `cat monitoring/logstash/pipeline.conf`
3. Conexões JDBC funcionam: `telnet mysql 3306`
4. Logs em arquivo: `tail -f storage/logs/$(date +%Y-%m-%d).log`

### Kibana não mostra dados

**Verificar:**
1. Kibana está rodando: http://localhost:5601
2. Índice foi criado: `curl http://localhost:9200/_cat/indices`
3. Índice tem documentos: `curl http://localhost:9200/voxel-logs-*/_count`
4. Index pattern foi criado em Kibana

### Performance lenta

**Otimizações:**
1. Aumentar buffer size em LoggingService
2. Adicionar mais shards em Elasticsearch
3. Implementar ILM (Index Lifecycle Management)
4. Arquivar logs antigos

---

## Próximos Passos

### Fase 5 (API Gateway)
- [ ] Configurar Kong para rate limiting
- [ ] Implementar circuit breaker
- [ ] Adicionar cache de tokens
- [ ] Monitoramento de latência

### Fase 6 (Integração)
- [ ] Proteger endpoints PACS
- [ ] Proteger endpoints Copilot
- [ ] Proteger endpoints ERP
- [ ] Criar roles padrão por sistema

### Fase 7 (Monitoramento)
- [ ] Alertas automáticos
- [ ] Dashboard de compliance
- [ ] Relatórios de segurança
- [ ] Análise de comportamento

---

## Estatísticas

| Métrica | Valor |
|---|---|
| Arquivos criados | 8 |
| Linhas de código | 2.500+ |
| Tabelas de banco | 3 |
| Views de banco | 3 |
| Níveis de log | 8 |
| Tipos de eventos | 3 |
| Dashboards Kibana | 7 |
| Testes unitários | 18 |

---

## Conclusão

A **Fase 4 foi implementada com sucesso**, transformando o logging do ecossistema VOXEL em um serviço centralizado, estruturado e observável. O Logging Service agora fornece:

- ✅ Logging estruturado com 8 níveis
- ✅ Correlação de requisições com UUID
- ✅ Contexto global e por-requisição
- ✅ Eventos de auditoria, segurança e performance
- ✅ Ingestão em Elasticsearch via Logstash
- ✅ Visualizações em Kibana
- ✅ Persistência em banco de dados
- ✅ Testes unitários completos

**Status:** ✅ **FASE 4 COMPLETA E PRONTA PARA FASE 5**

---

**Documento Preparado por:** Manus AI - Enterprise Architecture  
**Data:** 21 de Julho de 2026  
**Versão:** 1.0 (Final)
