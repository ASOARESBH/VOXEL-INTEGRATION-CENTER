-- ============================================================
-- Migration: Criar tabela de logs estruturados
-- Data: 2026-07-21
-- Descrição: Tabela para persistência de logs estruturados
--            com suporte a correlação, auditoria e análise
-- ============================================================

-- Criar tabela de logs
CREATE TABLE IF NOT EXISTS logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT 'ID único do log',
    correlation_id VARCHAR(36) NOT NULL COMMENT 'ID de correlação da requisição (UUID)',
    level VARCHAR(20) NOT NULL COMMENT 'Nível de log (DEBUG, INFO, WARNING, ERROR, CRITICAL)',
    message TEXT NOT NULL COMMENT 'Mensagem de log',
    context JSON COMMENT 'Contexto adicional em JSON',
    user_id BIGINT UNSIGNED COMMENT 'ID do usuário que gerou o log',
    tenant_id BIGINT UNSIGNED NOT NULL COMMENT 'ID do tenant (isolamento)',
    request_method VARCHAR(10) COMMENT 'Método HTTP (GET, POST, etc)',
    request_uri VARCHAR(2048) COMMENT 'URI da requisição',
    request_ip VARCHAR(45) COMMENT 'IP do cliente',
    response_status INT COMMENT 'Status HTTP da resposta',
    duration_ms FLOAT COMMENT 'Duração da operação em milissegundos',
    memory_usage BIGINT COMMENT 'Uso de memória em bytes',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Data/hora de criação',
    
    -- Índices para performance
    INDEX idx_correlation_id (correlation_id),
    INDEX idx_tenant_id (tenant_id),
    INDEX idx_user_id (user_id),
    INDEX idx_level (level),
    INDEX idx_created_at (created_at),
    INDEX idx_tenant_level_created (tenant_id, level, created_at),
    INDEX idx_tenant_user_created (tenant_id, user_id, created_at),
    
    -- Constraint de isolamento
    CONSTRAINT fk_logs_tenant FOREIGN KEY (tenant_id) 
        REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Logs estruturados com suporte a correlação e auditoria';

-- Criar tabela de estatísticas de logs (pré-agregada)
CREATE TABLE IF NOT EXISTS log_statistics (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT 'ID único',
    tenant_id BIGINT UNSIGNED NOT NULL COMMENT 'ID do tenant',
    period_date DATE NOT NULL COMMENT 'Data do período',
    period_hour INT COMMENT 'Hora do período (0-23)',
    level VARCHAR(20) NOT NULL COMMENT 'Nível de log',
    count INT NOT NULL DEFAULT 0 COMMENT 'Número de logs',
    avg_duration_ms FLOAT COMMENT 'Duração média em ms',
    max_duration_ms FLOAT COMMENT 'Duração máxima em ms',
    error_count INT DEFAULT 0 COMMENT 'Número de erros',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Índices
    INDEX idx_tenant_period (tenant_id, period_date),
    INDEX idx_tenant_level (tenant_id, level),
    UNIQUE INDEX uq_tenant_period_level (tenant_id, period_date, period_hour, level),
    
    -- Constraint
    CONSTRAINT fk_log_stats_tenant FOREIGN KEY (tenant_id) 
        REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Estatísticas pré-agregadas de logs para performance';

-- Criar tabela de alertas de logs
CREATE TABLE IF NOT EXISTS log_alerts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT 'ID único do alerta',
    tenant_id BIGINT UNSIGNED NOT NULL COMMENT 'ID do tenant',
    alert_type VARCHAR(50) NOT NULL COMMENT 'Tipo de alerta (error_rate, slow_query, etc)',
    threshold_value INT COMMENT 'Valor do limiar',
    current_value INT COMMENT 'Valor atual',
    status VARCHAR(20) DEFAULT 'active' COMMENT 'Status (active, resolved, acknowledged)',
    triggered_at TIMESTAMP COMMENT 'Data/hora do disparo',
    resolved_at TIMESTAMP COMMENT 'Data/hora da resolução',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Índices
    INDEX idx_tenant_status (tenant_id, status),
    INDEX idx_alert_type (alert_type),
    INDEX idx_triggered_at (triggered_at),
    
    -- Constraint
    CONSTRAINT fk_log_alerts_tenant FOREIGN KEY (tenant_id) 
        REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Alertas baseados em logs para monitoramento';

-- Criar view para logs recentes por tenant
CREATE OR REPLACE VIEW v_recent_logs AS
SELECT 
    l.id,
    l.correlation_id,
    l.level,
    l.message,
    l.user_id,
    l.tenant_id,
    l.request_method,
    l.request_uri,
    l.response_status,
    l.duration_ms,
    l.created_at,
    CASE 
        WHEN l.level = 'ERROR' THEN 'danger'
        WHEN l.level = 'WARNING' THEN 'warning'
        WHEN l.level = 'INFO' THEN 'info'
        ELSE 'secondary'
    END as severity
FROM logs l
WHERE l.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
ORDER BY l.created_at DESC;

-- Criar view para erros por hora
CREATE OR REPLACE VIEW v_errors_by_hour AS
SELECT 
    DATE_FORMAT(l.created_at, '%Y-%m-%d %H:00:00') as hour,
    l.tenant_id,
    COUNT(*) as error_count,
    COUNT(DISTINCT l.user_id) as affected_users,
    COUNT(DISTINCT l.correlation_id) as affected_requests
FROM logs l
WHERE l.level IN ('ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY')
AND l.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
GROUP BY hour, l.tenant_id
ORDER BY hour DESC;

-- Criar view para performance
CREATE OR REPLACE VIEW v_slow_operations AS
SELECT 
    l.correlation_id,
    l.request_method,
    l.request_uri,
    l.duration_ms,
    l.user_id,
    l.tenant_id,
    l.created_at
FROM logs l
WHERE l.duration_ms > 1000
AND l.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
ORDER BY l.duration_ms DESC
LIMIT 100;

-- Índice para Elasticsearch (comentado, usar Logstash para sincronização)
-- CREATE INDEX voxel-logs-2026.07.21 ON logs;
