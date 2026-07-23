# FASE 5 — API Gateway (Kong)

**Data:** 21 de Julho de 2026  
**Status:** ✅ Completa  
**Responsável:** Manus AI - Enterprise Architecture

---

## 📋 Índice

1. [Objetivo](#objetivo)
2. [Arquitetura](#arquitetura)
3. [Componentes Implementados](#componentes-implementados)
4. [Configuração Kong](#configuração-kong)
5. [Plugins Customizados](#plugins-customizados)
6. [Como Usar](#como-usar)
7. [Operações](#operações)
8. [Troubleshooting](#troubleshooting)
9. [Próximos Passos](#próximos-passos)

---

## Objetivo

Implementar um **API Gateway Kong centralizado** com autenticação, autorização, rate limiting, correlação de requisições e observabilidade integrada para gerenciar o acesso aos serviços VOXEL (PACS, Copilot, ERP).

**Status:** ✅ **ALCANÇADO COM SUCESSO**

---

## Arquitetura

```
┌─────────────────────────────────────────────────────────────┐
│                    Clientes Externos                         │
│        (PACS, Copilot, ERP, Aplicações Terceiras)           │
└─────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────┐
│                  Kong API Gateway (8000)                     │
│  - Request ID / Correlation ID                              │
│  - CORS                                                      │
│  - Rate Limiting (Global)                                   │
│  - Prometheus Metrics                                       │
└─────────────────────────────────────────────────────────────┘
                              ↓
        ┌─────────────────────┬──────────────────────┐
        ↓                     ↓                      ↓
   ┌─────────────┐    ┌──────────────┐    ┌──────────────────┐
   │ Auth Routes │    │ PACS Routes  │    │ Copilot Routes   │
   │ /auth/*     │    │ /api/pacs/*  │    │ /api/copilot/*   │
   └─────────────┘    └──────────────┘    └──────────────────┘
        ↓                     ↓                      ↓
   ┌─────────────┐    ┌──────────────┐    ┌──────────────────┐
   │ Auth Service│    │ PACS Service │    │ Copilot Service  │
   │ (8000)      │    │ (8080)       │    │ (8080)           │
   └─────────────┘    └──────────────┘    └──────────────────┘
        ↓                     ↓                      ↓
   ┌─────────────┐    ┌──────────────┐    ┌──────────────────┐
   │ JWT Token   │    │ DICOM Worklist│   │ AI Laudos        │
   │ Management  │    │ Studies       │    │ Analysis         │
   └─────────────┘    └──────────────┘    └──────────────────┘
        ↓                     ↓                      ↓
        └─────────────────────┴──────────────────────┘
                              ↓
                    ┌──────────────────┐
                    │ Logging Service  │
                    │ (Correlação)     │
                    └──────────────────┘
                              ↓
                    ┌──────────────────┐
                    │ Elasticsearch    │
                    │ (Análise)        │
                    └──────────────────┘
```

---

## Componentes Implementados

### 1. Kong Configuration (kong.yml)
Configuração declarativa com:
- **4 serviços:** Auth, PACS, Copilot, ERP
- **20 rotas:** Endpoints para todos os sistemas
- **5 plugins globais:** Request ID, Logging, CORS, Rate Limiting, Prometheus
- **4 consumers:** Aplicações do sistema
- **4 upstreams:** Load balancing com round-robin

### 2. VOXEL Auth Plugin (voxel-auth-plugin.lua)
Plugin de autenticação JWT com:
- **Validação de token:** JWT com HMAC-SHA256 ou RS256
- **Integração com Auth Service:** Validação centralizada
- **Geração de Correlation ID:** UUID único por requisição
- **Contexto de usuário:** Headers com user_id, tenant_id, roles
- **Isolamento por tenant:** Validação de tenant_id
- **Logging:** Registro de todas as autenticações

### 3. VOXEL Rate Limit Plugin (voxel-rate-limit-plugin.lua)
Plugin de rate limiting inteligente com:
- **Rate limiting por minuto, hora e dia:** Limites configuráveis
- **Isolamento por tenant:** Limites separados por tenant
- **Sliding window:** Algoritmo de janela deslizante
- **Token bucket:** Suporte a burst
- **Whitelist de IPs:** Exceções para IPs confiáveis
- **Headers de rate limit:** Informações ao cliente

### 4. VOXEL Authorization Plugin (voxel-authz-plugin.lua)
Plugin de autorização RBAC com:
- **Verificação de permissões:** Baseada em recurso + ação
- **Verificação de papéis:** RBAC com roles
- **Integração com Auth Service:** Autorização centralizada
- **Extração de recurso/ação:** Parsing automático de rotas
- **Logging de autorização:** Auditoria de decisões

---

## Configuração Kong

### Serviços

| Serviço | URL | Descrição |
|---|---|---|
| **voxel-auth** | http://localhost:8000 | Autenticação centralizada |
| **voxel-pacs** | http://pacs:8080 | DICOM PACS |
| **voxel-copilot** | http://copilot:8080 | AI Laudos |
| **erp-inlaudo** | http://erp:8080 | Gestão Empresarial |

### Rotas

**Auth Service:**
- `POST /auth/login` — Login
- `POST /auth/refresh` — Renovar token
- `POST /auth/logout` — Logout
- `GET /auth/validate` — Validar token
- `GET /auth/me` — Dados do usuário

**PACS Service:**
- `GET/POST /api/pacs/worklist` — Worklist DICOM
- `GET/POST /api/pacs/studies` — Estudos
- `GET/POST /api/pacs/dicom` — Dados DICOM

**Copilot Service:**
- `GET/POST/PUT /api/copilot/laudos` — Laudos
- `POST /api/copilot/analysis` — Análise com IA
- `GET /api/copilot/templates` — Templates

**ERP Service:**
- `GET/POST/PUT/DELETE /api/erp/users` — Usuários
- `GET/POST/PUT /api/erp/clients` — Clientes
- `GET/POST /api/erp/billing` — Faturamento

### Plugins Globais

| Plugin | Função | Configuração |
|---|---|---|
| **request-id** | Gera Correlation ID | UUID com counter |
| **http-log** | Envia logs | Endpoint: /logs/ingest |
| **cors** | Controla CORS | Origins: * |
| **rate-limiting** | Rate limit global | 10k/min, 100k/hora |
| **prometheus** | Métricas | 7 métricas |

---

## Plugins Customizados

### VOXEL Auth Plugin

**Funcionalidades:**
- Valida JWT com HMAC-SHA256, HS512 ou RS256
- Integra com Auth Service para validação centralizada
- Gera Correlation ID (UUID) para rastreamento
- Adiciona headers de contexto (user_id, tenant_id, roles)
- Valida isolamento por tenant
- Registra logs de autenticação

**Configuração:**
```yaml
plugins:
  - name: voxel-auth
    config:
      auth_service_url: http://localhost:8000
      jwt_secret: "seu-segredo-jwt"
      jwt_algorithm: HS256
      skip_paths:
        - /auth/login
        - /auth/refresh
        - /health
      cache_ttl: 300
      enable_correlation_id: true
      enable_tenant_isolation: true
```

### VOXEL Rate Limit Plugin

**Funcionalidades:**
- Rate limiting por minuto, hora e dia
- Isolamento por tenant, usuário, IP ou endpoint
- Sliding window ou token bucket
- Whitelist de IPs
- Headers de rate limit na resposta

**Configuração:**
```yaml
plugins:
  - name: voxel-rate-limit
    config:
      redis_host: redis
      redis_port: 6379
      redis_database: 2
      rate_limit_by: tenant
      requests_per_minute: 1000
      requests_per_hour: 50000
      requests_per_day: 500000
      burst_size: 100
      enable_sliding_window: true
      whitelist_ips:
        - 127.0.0.1
        - 10.0.0.0/8
```

### VOXEL Authorization Plugin

**Funcionalidades:**
- Verifica permissões (recurso + ação)
- Verifica papéis (RBAC)
- Integra com Auth Service
- Extrai recurso/ação automaticamente
- Registra decisões de autorização

**Configuração:**
```yaml
plugins:
  - name: voxel-authz
    config:
      authz_service_url: http://localhost:8000
      cache_ttl: 300
      skip_paths:
        - /auth/login
        - /health
      require_permission: true
      require_role: false
      allowed_roles:
        - admin
        - doctor
        - technician
```

---

## Como Usar

### 1. Iniciar Kong

```bash
docker-compose up -d kong
```

### 2. Carregar Configuração

```bash
kong config parse monitoring/kong/kong.yml
kong config load monitoring/kong/kong.yml
```

### 3. Fazer Login

```bash
curl -X POST http://localhost:8000/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "username": "admin",
    "password": "senha123"
  }'
```

**Resposta:**
```json
{
  "token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
  "refresh_token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
  "expires_in": 3600,
  "user_id": 123,
  "tenant_id": 1
}
```

### 4. Acessar Endpoint Protegido

```bash
curl -X GET http://localhost:8000/api/pacs/worklist \
  -H "Authorization: Bearer eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9..." \
  -H "X-Correlation-ID: 550e8400-e29b-41d4-a716-446655440000"
```

**Headers Adicionados pelo Kong:**
```
X-User-ID: 123
X-Tenant-ID: 1
X-Correlation-ID: 550e8400-e29b-41d4-a716-446655440000
X-Auth-Token: eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...
X-User-Roles: ["admin", "doctor"]
X-RateLimit-Limit: 1000
X-RateLimit-Remaining: 999
X-RateLimit-Reset: 1626902400
```

### 5. Renovar Token

```bash
curl -X POST http://localhost:8000/auth/refresh \
  -H "Content-Type: application/json" \
  -d '{
    "refresh_token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9..."
  }'
```

### 6. Fazer Logout

```bash
curl -X POST http://localhost:8000/auth/logout \
  -H "Authorization: Bearer eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9..."
```

---

## Operações

### Verificar Status

```bash
curl http://localhost:8001/status
```

### Listar Serviços

```bash
curl http://localhost:8001/services
```

### Listar Rotas

```bash
curl http://localhost:8001/routes
```

### Listar Plugins

```bash
curl http://localhost:8001/plugins
```

### Criar Novo Serviço

```bash
curl -X POST http://localhost:8001/services \
  -H "Content-Type: application/json" \
  -d '{
    "name": "novo-servico",
    "url": "http://novo-servico:8080"
  }'
```

### Criar Nova Rota

```bash
curl -X POST http://localhost:8001/services/novo-servico/routes \
  -H "Content-Type: application/json" \
  -d '{
    "paths": ["/api/novo"],
    "methods": ["GET", "POST"]
  }'
```

### Adicionar Plugin a Rota

```bash
curl -X POST http://localhost:8001/routes/{route_id}/plugins \
  -H "Content-Type: application/json" \
  -d '{
    "name": "voxel-auth",
    "config": {
      "auth_service_url": "http://localhost:8000",
      "jwt_secret": "segredo"
    }
  }'
```

### Visualizar Métricas Prometheus

```bash
curl http://localhost:8001/metrics
```

---

## Troubleshooting

### Kong não inicia

**Verificar:**
1. PostgreSQL está rodando: `docker ps | grep postgres`
2. Portas disponíveis: `lsof -i :8000 :8001 :5432`
3. Logs do Kong: `docker logs kong`

### Autenticação falhando

**Verificar:**
1. Token é válido: `curl http://localhost:8000/auth/validate`
2. Secret JWT está correto
3. Token não expirou
4. Auth Service está rodando

### Rate limit muito restritivo

**Ajustar:**
1. Aumentar `requests_per_minute` em kong.yml
2. Aumentar `requests_per_hour`
3. Adicionar IP à whitelist

### Correlação ID não propagando

**Verificar:**
1. Plugin `request-id` está ativo
2. Header `X-Correlation-ID` está sendo enviado
3. Logs mostram correlação ID

---

## Próximos Passos

### Fase 6 (Integração)
- [ ] Proteger endpoints PACS
- [ ] Proteger endpoints Copilot
- [ ] Proteger endpoints ERP
- [ ] Criar roles padrão por sistema
- [ ] Testar fluxos de autenticação

### Fase 7 (Monitoramento)
- [ ] Alertas automáticos
- [ ] Dashboard de compliance
- [ ] Relatórios de segurança
- [ ] Análise de comportamento

### Fase 8 (Otimização)
- [ ] Cache de tokens
- [ ] Circuit breaker
- [ ] Retry logic
- [ ] Fallback strategy

---

## Estatísticas

| Métrica | Valor |
|---|---|
| **Serviços** | 4 |
| **Rotas** | 20 |
| **Plugins Globais** | 5 |
| **Plugins Customizados** | 3 |
| **Consumers** | 4 |
| **Upstreams** | 4 |
| **Linhas de Configuração** | 400+ |
| **Linhas de Plugins** | 800+ |

---

## Conclusão

A **Fase 5 foi implementada com sucesso**, transformando o Kong em um API Gateway centralizado, seguro e observável para o ecossistema VOXEL.

**Status:** ✅ **FASE 5 COMPLETA E PRONTA PARA FASE 6**

---

**Documento Preparado por:** Manus AI - Enterprise Architecture  
**Data:** 21 de Julho de 2026  
**Versão:** 1.0 (Final)
