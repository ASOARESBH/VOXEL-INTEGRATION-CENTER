-- ============================================================
-- VOXEL Rate Limit Plugin — Rate Limiting por Tenant
-- ============================================================
-- Plugin customizado do Kong para rate limiting inteligente
-- com isolamento por tenant, usuário e endpoint.

local redis = require "resty.redis"
local cjson = require "cjson"

local VoxelRateLimitPlugin = {}

-- ============================================================
-- Configuração Padrão
-- ============================================================
VoxelRateLimitPlugin.PRIORITY = 900
VoxelRateLimitPlugin.VERSION = "1.0.0"

VoxelRateLimitPlugin.schema = {
  {
    config = {
      type = "record",
      fields = {
        {
          redis_host = {
            type = "string",
            default = "redis"
          }
        },
        {
          redis_port = {
            type = "integer",
            default = 6379
          }
        },
        {
          redis_database = {
            type = "integer",
            default = 2
          }
        },
        {
          redis_password = {
            type = "string"
          }
        },
        {
          rate_limit_by = {
            type = "string",
            default = "tenant",
            enum = { "tenant", "user", "ip", "endpoint" }
          }
        },
        {
          requests_per_minute = {
            type = "integer",
            default = 1000
          }
        },
        {
          requests_per_hour = {
            type = "integer",
            default = 50000
          }
        },
        {
          requests_per_day = {
            type = "integer",
            default = 500000
          }
        },
        {
          burst_size = {
            type = "integer",
            default = 100
          }
        },
        {
          enable_sliding_window = {
            type = "boolean",
            default = true
          }
        },
        {
          whitelist_ips = {
            type = "array",
            elements = { type = "string" },
            default = {}
          }
        }
      }
    }
  }
}

-- ============================================================
-- Função: Conectar ao Redis
-- ============================================================
local function connect_redis(conf)
  local red = redis:new()
  
  local ok, err = red:connect(conf.redis_host, conf.redis_port)
  if not ok then
    return nil, "Failed to connect to Redis: " .. err
  end

  if conf.redis_password then
    local ok, err = red:auth(conf.redis_password)
    if not ok then
      return nil, "Failed to authenticate with Redis: " .. err
    end
  end

  red:select(conf.redis_database)
  return red, nil
end

-- ============================================================
-- Função: Obter chave de rate limit
-- ============================================================
local function get_rate_limit_key(conf, headers)
  local key_prefix = "voxel:ratelimit:"
  
  if conf.rate_limit_by == "tenant" then
    return key_prefix .. "tenant:" .. (headers["x-tenant-id"] or "default")
  elseif conf.rate_limit_by == "user" then
    return key_prefix .. "user:" .. (headers["x-user-id"] or "anonymous")
  elseif conf.rate_limit_by == "ip" then
    return key_prefix .. "ip:" .. ngx.var.remote_addr
  elseif conf.rate_limit_by == "endpoint" then
    return key_prefix .. "endpoint:" .. ngx.var.uri .. ":" .. (headers["x-tenant-id"] or "default")
  end
  
  return key_prefix .. "default"
end

-- ============================================================
-- Função: Verificar se IP está na whitelist
-- ============================================================
local function is_whitelisted(ip, whitelist)
  if not whitelist or #whitelist == 0 then
    return false
  end

  for _, whitelisted_ip in ipairs(whitelist) do
    if ip == whitelisted_ip then
      return true
    end
  end

  return false
end

-- ============================================================
-- Função: Incrementar contador com sliding window
-- ============================================================
local function increment_sliding_window(red, key, limit, window_seconds)
  local now = ngx.now()
  local window_start = now - window_seconds

  -- Remover entradas antigas
  red:zremrangebyscore(key, 0, window_start)

  -- Adicionar nova entrada
  red:zadd(key, now, now)

  -- Contar entradas na janela
  local count, err = red:zcount(key, window_start, now)
  if err then
    return nil, err
  end

  -- Definir expiração
  red:expire(key, window_seconds + 10)

  return count, nil
end

-- ============================================================
-- Função: Incrementar contador com token bucket
-- ============================================================
local function increment_token_bucket(red, key, limit, refill_rate)
  local now = ngx.now()
  local bucket_key = key .. ":bucket"
  local last_refill_key = key .. ":last_refill"

  -- Obter estado do bucket
  local bucket = red:get(bucket_key)
  local last_refill = red:get(last_refill_key)

  if not bucket then
    bucket = limit
    last_refill = now
  else
    bucket = tonumber(bucket)
    last_refill = tonumber(last_refill)

    -- Calcular tokens a recarregar
    local time_passed = now - last_refill
    local tokens_to_add = time_passed * refill_rate

    bucket = math.min(limit, bucket + tokens_to_add)
    last_refill = now
  end

  -- Consumir token
  if bucket >= 1 then
    bucket = bucket - 1
    red:setex(bucket_key, 3600, bucket)
    red:setex(last_refill_key, 3600, last_refill)
    return bucket, nil
  end

  return nil, "Rate limit exceeded"
end

-- ============================================================
-- Função: Executar plugin (Access Phase)
-- ============================================================
function VoxelRateLimitPlugin:access(conf)
  -- Verificar se IP está na whitelist
  if is_whitelisted(ngx.var.remote_addr, conf.whitelist_ips) then
    return
  end

  -- Conectar ao Redis
  local red, err = connect_redis(conf)
  if err then
    ngx.log(ngx.ERR, "Rate limit Redis error: " .. err)
    -- Não bloquear se Redis não está disponível
    return
  end

  -- Obter headers
  local headers = {
    ["x-tenant-id"] = ngx.var.http_x_tenant_id,
    ["x-user-id"] = ngx.var.http_x_user_id
  }

  -- Obter chave de rate limit
  local rate_limit_key = get_rate_limit_key(conf, headers)

  -- Verificar rate limit por minuto
  local minute_key = rate_limit_key .. ":minute"
  local minute_count, err = increment_sliding_window(
    red,
    minute_key,
    conf.requests_per_minute,
    60
  )

  if err then
    ngx.log(ngx.ERR, "Rate limit minute check error: " .. err)
  elseif minute_count > conf.requests_per_minute then
    ngx.status = ngx.HTTP_TOO_MANY_REQUESTS
    ngx.header["Retry-After"] = "60"
    ngx.header["X-RateLimit-Limit"] = conf.requests_per_minute
    ngx.header["X-RateLimit-Remaining"] = 0
    ngx.header["X-RateLimit-Reset"] = ngx.now() + 60
    return ngx.exit(ngx.HTTP_TOO_MANY_REQUESTS)
  end

  -- Verificar rate limit por hora
  local hour_key = rate_limit_key .. ":hour"
  local hour_count, err = increment_sliding_window(
    red,
    hour_key,
    conf.requests_per_hour,
    3600
  )

  if err then
    ngx.log(ngx.ERR, "Rate limit hour check error: " .. err)
  elseif hour_count > conf.requests_per_hour then
    ngx.status = ngx.HTTP_TOO_MANY_REQUESTS
    ngx.header["Retry-After"] = "3600"
    ngx.header["X-RateLimit-Limit"] = conf.requests_per_hour
    ngx.header["X-RateLimit-Remaining"] = 0
    ngx.header["X-RateLimit-Reset"] = ngx.now() + 3600
    return ngx.exit(ngx.HTTP_TOO_MANY_REQUESTS)
  end

  -- Adicionar headers de rate limit
  ngx.header["X-RateLimit-Limit"] = conf.requests_per_minute
  ngx.header["X-RateLimit-Remaining"] = math.max(0, conf.requests_per_minute - minute_count)
  ngx.header["X-RateLimit-Reset"] = ngx.now() + 60

  -- Fechar conexão Redis
  red:set_keepalive(10000, 100)
end

return VoxelRateLimitPlugin
