# Guia de Integração — Authentication Service

**Versão:** 1.0  
**Data:** 21 de Julho de 2026  
**Público:** Desenvolvedores do VOXEL PACS, Copilot e ERP

---

## 📋 Índice

1. [Visão Geral](#visão-geral)
2. [Endpoints](#endpoints)
3. [Exemplos de Uso](#exemplos-de-uso)
4. [Tratamento de Erros](#tratamento-de-erros)
5. [Boas Práticas](#boas-práticas)
6. [Troubleshooting](#troubleshooting)

---

## Visão Geral

O **Authentication Service** centralizado fornece autenticação JWT para todos os sistemas do ecossistema VOXEL. Todos os sistemas (PACS, Copilot, ERP) devem autenticar através deste serviço.

### Fluxo Básico

```
1. Cliente faz login com email + senha
2. Recebe access_token (1 hora) + refresh_token (30 dias)
3. Usa access_token em todas as requisições (header Authorization)
4. Quando access_token expira, usa refresh_token para obter novo
5. Ao fazer logout, tokens são revogados
```

---

## Endpoints

### 1. POST /api/v1/auth/login

**Descrição:** Autenticar usuário e obter tokens

**Request:**
```json
{
  "email": "user@example.com",
  "password": "senha123"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
  "refresh_token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
  "session_id": "550e8400-e29b-41d4-a716-446655440000",
  "user": {
    "id": 1,
    "email": "user@example.com",
    "name": "John Doe",
    "roles": ["admin", "radiologist"]
  },
  "expires_in": 3600
}
```

**Response (401 Unauthorized):**
```json
{
  "success": false,
  "error": "Invalid credentials"
}
```

---

### 2. POST /api/v1/auth/refresh

**Descrição:** Renovar access token usando refresh token

**Request:**
```json
{
  "refresh_token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9..."
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
  "refresh_token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
  "expires_in": 3600
}
```

**Response (401 Unauthorized):**
```json
{
  "success": false,
  "error": "Invalid refresh token"
}
```

---

### 3. POST /api/v1/auth/logout

**Descrição:** Fazer logout e revogar tokens

**Headers:**
```
Authorization: Bearer <access_token>
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Logged out successfully"
}
```

---

### 4. GET /api/v1/auth/validate

**Descrição:** Validar token JWT

**Headers:**
```
Authorization: Bearer <access_token>
```

**Response (200 OK):**
```json
{
  "valid": true,
  "user": {
    "id": 1,
    "tenant_id": 1,
    "roles": ["admin"]
  }
}
```

**Response (401 Unauthorized):**
```json
{
  "valid": false,
  "error": "Invalid or expired token"
}
```

---

### 5. GET /api/v1/auth/me

**Descrição:** Obter dados do usuário autenticado

**Headers:**
```
Authorization: Bearer <access_token>
```

**Response (200 OK):**
```json
{
  "success": true,
  "user": {
    "id": 1,
    "email": "user@example.com",
    "name": "John Doe",
    "roles": ["admin", "radiologist"],
    "tenant_id": 1
  }
}
```

---

## Exemplos de Uso

### JavaScript/Node.js

```javascript
// Login
const loginResponse = await fetch('http://localhost:8080/api/v1/auth/login', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({
    email: 'user@example.com',
    password: 'senha123'
  })
});

const { token, refresh_token } = await loginResponse.json();

// Usar token em requisições
const response = await fetch('http://localhost:8080/api/v1/protected', {
  headers: {
    'Authorization': `Bearer ${token}`
  }
});

// Renovar token quando expirar
const refreshResponse = await fetch('http://localhost:8080/api/v1/auth/refresh', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({ refresh_token })
});

const { token: newToken } = await refreshResponse.json();
```

### PHP

```php
<?php
// Login
$ch = curl_init('http://localhost:8080/api/v1/auth/login');
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'email' => 'user@example.com',
    'password' => 'senha123'
]));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
$data = json_decode($response, true);
$token = $data['token'];

// Usar token em requisições
$ch = curl_init('http://localhost:8080/api/v1/protected');
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $token
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
?>
```

### Python

```python
import requests

# Login
response = requests.post('http://localhost:8080/api/v1/auth/login', json={
    'email': 'user@example.com',
    'password': 'senha123'
})

data = response.json()
token = data['token']
refresh_token = data['refresh_token']

# Usar token em requisições
headers = {'Authorization': f'Bearer {token}'}
response = requests.get('http://localhost:8080/api/v1/protected', headers=headers)

# Renovar token
response = requests.post('http://localhost:8080/api/v1/auth/refresh', json={
    'refresh_token': refresh_token
})

new_token = response.json()['token']
```

### cURL

```bash
# Login
curl -X POST http://localhost:8080/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"user@example.com","password":"senha123"}'

# Usar token
curl -X GET http://localhost:8080/api/v1/protected \
  -H "Authorization: Bearer <token>"

# Renovar token
curl -X POST http://localhost:8080/api/v1/auth/refresh \
  -H "Content-Type: application/json" \
  -d '{"refresh_token":"<refresh_token>"}'

# Logout
curl -X POST http://localhost:8080/api/v1/auth/logout \
  -H "Authorization: Bearer <token>"
```

---

## Tratamento de Erros

### Códigos de Status HTTP

| Código | Significado | Ação |
|---|---|---|
| **200** | OK | Requisição bem-sucedida |
| **400** | Bad Request | Dados inválidos (verifique o formato) |
| **401** | Unauthorized | Token inválido/expirado (faça login novamente) |
| **403** | Forbidden | Permissão insuficiente (verifique roles) |
| **429** | Too Many Requests | Rate limit atingido (aguarde e tente novamente) |
| **500** | Server Error | Erro interno (contate suporte) |

### Tratamento de Token Expirado

```javascript
// Interceptor de requisições
async function makeRequest(url, options = {}) {
  let response = await fetch(url, {
    ...options,
    headers: {
      ...options.headers,
      'Authorization': `Bearer ${getAccessToken()}`
    }
  });

  // Se token expirou
  if (response.status === 401) {
    const newToken = await refreshAccessToken();
    
    if (newToken) {
      // Tentar novamente com novo token
      response = await fetch(url, {
        ...options,
        headers: {
          ...options.headers,
          'Authorization': `Bearer ${newToken}`
        }
      });
    } else {
      // Refresh também falhou, fazer login novamente
      redirectToLogin();
    }
  }

  return response;
}
```

---

## Boas Práticas

### 1. Armazenar Tokens com Segurança

**❌ NÃO FAÇA:**
```javascript
// Não armazene em localStorage (vulnerável a XSS)
localStorage.setItem('token', token);
```

**✅ FAÇA:**
```javascript
// Use HttpOnly cookies (protegido contra XSS)
// Servidor define: Set-Cookie: token=...; HttpOnly; Secure; SameSite=Strict
```

### 2. Renovar Token Proativamente

```javascript
// Renovar 5 minutos antes de expirar
const expiresIn = 3600; // 1 hora
const refreshTime = (expiresIn - 300) * 1000; // 55 minutos

setTimeout(() => {
  refreshAccessToken();
}, refreshTime);
```

### 3. Validar Token no Backend

```php
<?php
// Sempre validar token no servidor
$token = extractTokenFromHeader();

$validation = $authService->validate($token);

if (!$validation['valid']) {
    http_response_code(401);
    exit('Unauthorized');
}

$userId = $validation['user']['id'];
?>
```

### 4. Usar HTTPS em Produção

```
❌ http://localhost:8080/api/v1/auth/login
✅ https://api.voxel.com/api/v1/auth/login
```

### 5. Implementar Rate Limiting

```
Limite: 5 tentativas de login por IP por minuto
Bloqueio: 15 minutos após 5 falhas
```

---

## Troubleshooting

### Problema: "Invalid credentials"

**Causa:** Email ou senha incorretos  
**Solução:** Verifique email e senha, certifique-se de que o usuário existe

### Problema: "Token not provided"

**Causa:** Header Authorization ausente ou inválido  
**Solução:** Adicione header: `Authorization: Bearer <token>`

### Problema: "Invalid or expired token"

**Causa:** Token expirou ou foi revogado  
**Solução:** Use refresh token para obter novo access token

### Problema: "Token reuse detected"

**Causa:** Tentativa de usar refresh token múltiplas vezes  
**Solução:** Todos os tokens foram revogados por segurança. Faça login novamente.

### Problema: "User account is inactive"

**Causa:** Usuário foi desativado  
**Solução:** Contate administrador para reativar conta

### Problema: "Rate limit exceeded"

**Causa:** Muitas requisições em pouco tempo  
**Solução:** Aguarde alguns minutos e tente novamente

---

## Contato e Suporte

Para dúvidas ou problemas, entre em contato com:

- **Email:** support@voxel.com
- **Slack:** #voxel-integration
- **Documentação:** https://docs.voxel.com/auth

---

**Última Atualização:** 21 de Julho de 2026  
**Próxima Revisão:** Após implementação de RBAC (Fase 3)
