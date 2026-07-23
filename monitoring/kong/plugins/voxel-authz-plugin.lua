-- ============================================================
-- VOXEL Authorization Plugin — RBAC Centralizado
-- ============================================================
-- Plugin customizado do Kong para autorização baseada em
-- papéis (RBAC) integrada com o VOXEL Integration Center.

local http = require "resty.http"
local cjson = require "cjson"

local VoxelAuthzPlugin = {}

-- ============================================================
-- Configuração Padrão
-- ============================================================
VoxelAuthzPlugin.PRIORITY = 950
VoxelAuthzPlugin.VERSION = "1.0.0"

VoxelAuthzPlugin.schema = {
  {
    config = {
      type = "record",
      fields = {
        {
          authz_service_url = {
            type = "string",
            required = true,
            default = "http://localhost:8000"
          }
        },
        {
          cache_ttl = {
            type = "integer",
            default = 300
          }
        },
        {
          skip_paths = {
            type = "array",
            elements = { type = "string" },
            default = { "/auth/login", "/health" }
          }
        },
        {
          require_permission = {
            type = "boolean",
            default = true
          }
        },
        {
          require_role = {
            type = "boolean",
            default = false
          }
        },
        {
          allowed_roles = {
            type = "array",
            elements = { type = "string" }
          }
        }
      }
    }
  }
}

-- ============================================================
-- Função: Verificar se caminho deve pular autorização
-- ============================================================
local function should_skip_authz(path, skip_paths)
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
-- Função: Obter permissões do usuário
-- ============================================================
local function get_user_permissions(authz_service_url, user_id, tenant_id, correlation_id)
  local httpc = http.new()
  
  local headers = {
    ["X-User-ID"] = user_id,
    ["X-Tenant-ID"] = tenant_id,
    ["X-Correlation-ID"] = correlation_id,
    ["Content-Type"] = "application/json"
  }

  local url = authz_service_url .. "/authz/permissions?user_id=" .. user_id .. "&tenant_id=" .. tenant_id

  local res, err = httpc:request_uri(
    url,
    {
      method = "GET",
      headers = headers,
      timeout = 5000
    }
  )

  if err then
    return nil, "Failed to get permissions: " .. err
  end

  if res.status ~= 200 then
    return nil, "Authorization service returned status " .. res.status
  end

  local body = cjson.decode(res.body)
  return body, nil
end

-- ============================================================
-- Função: Obter papéis do usuário
-- ============================================================
local function get_user_roles(authz_service_url, user_id, tenant_id, correlation_id)
  local httpc = http.new()
  
  local headers = {
    ["X-User-ID"] = user_id,
    ["X-Tenant-ID"] = tenant_id,
    ["X-Correlation-ID"] = correlation_id,
    ["Content-Type"] = "application/json"
  }

  local url = authz_service_url .. "/authz/roles?user_id=" .. user_id .. "&tenant_id=" .. tenant_id

  local res, err = httpc:request_uri(
    url,
    {
      method = "GET",
      headers = headers,
      timeout = 5000
    }
  )

  if err then
    return nil, "Failed to get roles: " .. err
  end

  if res.status ~= 200 then
    return nil, "Authorization service returned status " .. res.status
  end

  local body = cjson.decode(res.body)
  return body, nil
end

-- ============================================================
-- Função: Verificar permissão
-- ============================================================
local function has_permission(permissions, resource, action)
  if not permissions or not permissions.permissions then
    return false
  end

  for _, perm in ipairs(permissions.permissions) do
    if perm.resource == resource and perm.action == action then
      return true
    end
  end

  return false
end

-- ============================================================
-- Função: Verificar papel
-- ============================================================
local function has_role(roles, required_roles)
  if not roles or not roles.roles then
    return false
  end

  if not required_roles or #required_roles == 0 then
    return true
  end

  for _, required_role in ipairs(required_roles) do
    for _, user_role in ipairs(roles.roles) do
      if user_role.name == required_role then
        return true
      end
    end
  end

  return false
end

-- ============================================================
-- Função: Extrair recurso e ação da requisição
-- ============================================================
local function extract_resource_action(path, method)
  -- Padrão: /api/{sistema}/{recurso}/{id}/{ação}
  local parts = {}
  for part in string.gmatch(path, "([^/]+)") do
    table.insert(parts, part)
  end

  -- Mapear método HTTP para ação
  local action_map = {
    GET = "read",
    POST = "create",
    PUT = "update",
    DELETE = "delete",
    PATCH = "update"
  }

  local action = action_map[method] or "read"
  local resource = parts[3] or "unknown"  -- Terceira parte é o recurso

  return resource, action
end

-- ============================================================
-- Função: Executar plugin (Access Phase)
-- ============================================================
function VoxelAuthzPlugin:access(conf)
  local path = ngx.var.uri
  local method = ngx.var.request_method

  -- Verificar se deve pular autorização
  if should_skip_authz(path, conf.skip_paths) then
    return
  end

  -- Obter informações do usuário
  local user_id = ngx.var.http_x_user_id
  local tenant_id = ngx.var.http_x_tenant_id
  local correlation_id = ngx.var.http_x_correlation_id

  if not user_id or not tenant_id then
    ngx.log(ngx.ERR, "Missing user_id or tenant_id headers")
    return ngx.exit(ngx.HTTP_UNAUTHORIZED)
  end

  -- Extrair recurso e ação
  local resource, action = extract_resource_action(path, method)

  -- Verificar permissão
  if conf.require_permission then
    local permissions, err = get_user_permissions(
      conf.authz_service_url,
      user_id,
      tenant_id,
      correlation_id
    )

    if err then
      ngx.log(ngx.ERR, "Failed to get permissions: " .. err)
      return ngx.exit(ngx.HTTP_FORBIDDEN)
    end

    if not has_permission(permissions, resource, action) then
      ngx.log(ngx.WARN, "Permission denied for user " .. user_id .. " on " .. resource .. ":" .. action)
      return ngx.exit(ngx.HTTP_FORBIDDEN)
    end
  end

  -- Verificar papel
  if conf.require_role and conf.allowed_roles then
    local roles, err = get_user_roles(
      conf.authz_service_url,
      user_id,
      tenant_id,
      correlation_id
    )

    if err then
      ngx.log(ngx.ERR, "Failed to get roles: " .. err)
      return ngx.exit(ngx.HTTP_FORBIDDEN)
    end

    if not has_role(roles, conf.allowed_roles) then
      ngx.log(ngx.WARN, "Role check failed for user " .. user_id)
      return ngx.exit(ngx.HTTP_FORBIDDEN)
    end
  end

  -- Armazenar em contexto do Kong
  ngx.ctx.authorized = true
end

-- ============================================================
-- Função: Log de autorização (Log Phase)
-- ============================================================
function VoxelAuthzPlugin:log(conf)
  local user_id = ngx.var.http_x_user_id or ""
  local tenant_id = ngx.var.http_x_tenant_id or ""
  local correlation_id = ngx.var.http_x_correlation_id or ""
  local resource, action = extract_resource_action(ngx.var.uri, ngx.var.request_method)

  local log_entry = {
    correlation_id = correlation_id,
    user_id = user_id,
    tenant_id = tenant_id,
    resource = resource,
    action = action,
    status = ngx.var.status,
    authorized = ngx.ctx.authorized or false,
    timestamp = ngx.now()
  }

  ngx.log(ngx.INFO, cjson.encode(log_entry))
end

return VoxelAuthzPlugin
