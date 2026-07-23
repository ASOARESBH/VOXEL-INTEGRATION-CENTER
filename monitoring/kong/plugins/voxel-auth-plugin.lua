-- ============================================================
-- VOXEL Auth Plugin — Autenticação JWT Centralizada
-- ============================================================
-- Plugin customizado do Kong para autenticação centralizada
-- integrada com o VOXEL Integration Center Auth Service.

local jwt = require "resty.jwt"
local cjson = require "cjson"
local http = require "resty.http"

local VoxelAuthPlugin = {}

-- ============================================================
-- Configuração Padrão
-- ============================================================
VoxelAuthPlugin.PRIORITY = 1000
VoxelAuthPlugin.VERSION = "1.0.0"

VoxelAuthPlugin.schema = {
  {
    config = {
      type = "record",
      fields = {
        {
          auth_service_url = {
            type = "string",
            required = true,
            default = "http://localhost:8000"
          }
        },
        {
          jwt_secret = {
            type = "string",
            required = true
          }
        },
        {
          jwt_algorithm = {
            type = "string",
            default = "HS256",
            enum = { "HS256", "HS512", "RS256" }
          }
        },
        {
          skip_paths = {
            type = "array",
            elements = { type = "string" },
            default = { "/auth/login", "/auth/refresh", "/health" }
          }
        },
        {
          cache_ttl = {
            type = "integer",
            default = 300
          }
        },
        {
          enable_correlation_id = {
            type = "boolean",
            default = true
          }
        },
        {
          enable_tenant_isolation = {
            type = "boolean",
            default = true
          }
        }
      }
    }
  }
}

-- ============================================================
-- Função: Verificar se caminho deve pular autenticação
-- ============================================================
local function should_skip_auth(path, skip_paths)
  if not skip_paths then
    return false
  end

  for _, skip_path in ipairs(skip_paths) do
    if string.match(path, "^" .. skip_path) then
      return true
    end
  end

  return false
end

-- ============================================================
-- Função: Extrair token do header
-- ============================================================
local function extract_token()
  local auth_header = ngx.var.http_authorization
  
  if not auth_header then
    return nil, "Missing Authorization header"
  end

  local token = string.match(auth_header, "Bearer%s+(.+)")
  
  if not token then
    return nil, "Invalid Authorization header format"
  end

  return token, nil
end

-- ============================================================
-- Função: Validar token JWT
-- ============================================================
local function validate_token(token, secret, algorithm)
  local jwt_obj = jwt:verify(secret, token, {
    algorithm = algorithm,
    lifetime = 3600
  })

  if not jwt_obj.verified then
    return nil, "Invalid token: " .. (jwt_obj.reason or "Unknown error")
  end

  return jwt_obj.payload, nil
end

-- ============================================================
-- Função: Obter informações do usuário do Auth Service
-- ============================================================
local function get_user_info(auth_service_url, token, correlation_id)
  local httpc = http.new()
  
  local headers = {
    ["Authorization"] = "Bearer " .. token,
    ["X-Correlation-ID"] = correlation_id,
    ["Content-Type"] = "application/json"
  }

  local res, err = httpc:request_uri(
    auth_service_url .. "/auth/validate",
    {
      method = "GET",
      headers = headers,
      timeout = 5000
    }
  )

  if err then
    return nil, "Failed to validate token with auth service: " .. err
  end

  if res.status ~= 200 then
    return nil, "Auth service returned status " .. res.status
  end

  local body = cjson.decode(res.body)
  return body, nil
end

-- ============================================================
-- Função: Gerar Correlation ID
-- ============================================================
local function get_or_generate_correlation_id()
  local correlation_id = ngx.var.http_x_correlation_id
  
  if not correlation_id or correlation_id == "" then
    -- Gerar UUID v4
    correlation_id = ngx.var.request_id or ngx.md5(ngx.now() .. math.random())
  end

  return correlation_id
end

-- ============================================================
-- Função: Adicionar headers de contexto
-- ============================================================
local function add_context_headers(payload, correlation_id)
  ngx.req.set_header("X-User-ID", payload.user_id or "")
  ngx.req.set_header("X-Tenant-ID", payload.tenant_id or "")
  ngx.req.set_header("X-Correlation-ID", correlation_id)
  ngx.req.set_header("X-Auth-Token", payload.token or "")
  
  if payload.roles then
    ngx.req.set_header("X-User-Roles", cjson.encode(payload.roles))
  end
end

-- ============================================================
-- Função: Validar isolamento por tenant
-- ============================================================
local function validate_tenant_isolation(payload, route_config)
  if not route_config or not route_config.tenant_id then
    return true, nil
  end

  if not payload.tenant_id then
    return false, "Token missing tenant_id"
  end

  if tostring(payload.tenant_id) ~= tostring(route_config.tenant_id) then
    return false, "Tenant mismatch: token tenant_id does not match route tenant_id"
  end

  return true, nil
end

-- ============================================================
-- Função: Executar plugin (Access Phase)
-- ============================================================
function VoxelAuthPlugin:access(conf)
  local path = ngx.var.uri
  local method = ngx.var.request_method

  -- Verificar se deve pular autenticação
  if should_skip_auth(path, conf.skip_paths) then
    return
  end

  -- Gerar ou obter Correlation ID
  local correlation_id = get_or_generate_correlation_id()

  -- Extrair token
  local token, err = extract_token()
  if err then
    return ngx.exit(ngx.HTTP_UNAUTHORIZED)
  end

  -- Validar token JWT
  local payload, err = validate_token(token, conf.jwt_secret, conf.jwt_algorithm)
  if err then
    ngx.log(ngx.ERR, "JWT validation failed: " .. err)
    return ngx.exit(ngx.HTTP_UNAUTHORIZED)
  end

  -- Validar com Auth Service
  if conf.auth_service_url then
    payload, err = get_user_info(conf.auth_service_url, token, correlation_id)
    if err then
      ngx.log(ngx.ERR, "Auth service validation failed: " .. err)
      return ngx.exit(ngx.HTTP_UNAUTHORIZED)
    end
  end

  -- Validar isolamento por tenant
  if conf.enable_tenant_isolation then
    local valid, err = validate_tenant_isolation(payload, conf)
    if not valid then
      ngx.log(ngx.ERR, "Tenant isolation validation failed: " .. err)
      return ngx.exit(ngx.HTTP_FORBIDDEN)
    end
  end

  -- Adicionar headers de contexto
  add_context_headers(payload, correlation_id)

  -- Armazenar em contexto do Kong
  ngx.ctx.authenticated_user = payload
  ngx.ctx.correlation_id = correlation_id
end

-- ============================================================
-- Função: Log de resposta (Log Phase)
-- ============================================================
function VoxelAuthPlugin:log(conf)
  local correlation_id = ngx.ctx.correlation_id or ngx.var.http_x_correlation_id or ""
  local user_id = ngx.var.http_x_user_id or ""
  local tenant_id = ngx.var.http_x_tenant_id or ""
  
  local log_entry = {
    correlation_id = correlation_id,
    user_id = user_id,
    tenant_id = tenant_id,
    method = ngx.var.request_method,
    uri = ngx.var.uri,
    status = ngx.var.status,
    request_time = ngx.var.request_time,
    upstream_response_time = ngx.var.upstream_response_time,
    bytes_sent = ngx.var.bytes_sent,
    bytes_received = ngx.var.content_length,
    timestamp = ngx.now()
  }

  ngx.log(ngx.INFO, cjson.encode(log_entry))
end

return VoxelAuthPlugin
