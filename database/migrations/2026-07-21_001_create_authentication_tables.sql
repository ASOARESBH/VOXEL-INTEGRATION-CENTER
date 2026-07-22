-- ============================================================
-- VOXEL Integration Center — Tabelas de Autenticação
-- Data: 2026-07-21
-- Descrição: Cria tabelas para autenticação centralizada
--            com suporte a JWT, refresh tokens e auditoria
-- ============================================================

-- ============================================================
-- Tabela: users
-- Descrição: Usuários do sistema
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
  id                    INT(11) NOT NULL AUTO_INCREMENT,
  tenant_id             INT(11) NOT NULL COMMENT 'ID do tenant (multi-tenancy)',
  email                 VARCHAR(255) NOT NULL COMMENT 'Email único do usuário',
  password_hash         VARCHAR(255) NOT NULL COMMENT 'Hash bcrypt da senha',
  first_name            VARCHAR(100) NULL COMMENT 'Primeiro nome',
  last_name             VARCHAR(100) NULL COMMENT 'Sobrenome',
  status                ENUM('active', 'inactive', 'suspended', 'deleted') NOT NULL DEFAULT 'active' COMMENT 'Status do usuário',
  last_login_at         DATETIME NULL COMMENT 'Último login',
  last_login_ip         VARCHAR(45) NULL COMMENT 'IP do último login',
  password_changed_at   DATETIME NULL COMMENT 'Última alteração de senha',
  created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Data de criação',
  updated_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Data de atualização',
  PRIMARY KEY (id),
  UNIQUE INDEX idx_email_tenant (email, tenant_id),
  INDEX idx_tenant_id (tenant_id),
  INDEX idx_status (status),
  INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci COMMENT='Usuários do sistema com isolamento por tenant';

-- ============================================================
-- Tabela: auth_tokens
-- Descrição: Tokens JWT e refresh tokens
-- ============================================================
CREATE TABLE IF NOT EXISTS auth_tokens (
  id                    INT(11) NOT NULL AUTO_INCREMENT,
  user_id               INT(11) NOT NULL COMMENT 'ID do usuário',
  tenant_id             INT(11) NOT NULL COMMENT 'ID do tenant',
  token_type            ENUM('access', 'refresh') NOT NULL COMMENT 'Tipo de token',
  token_hash            VARCHAR(255) NOT NULL COMMENT 'Hash SHA256 do token',
  token_family          VARCHAR(36) NULL COMMENT 'UUID para rastreamento de família de tokens',
  expires_at            DATETIME NOT NULL COMMENT 'Data de expiração',
  revoked_at            DATETIME NULL COMMENT 'Data de revogação (se revogado)',
  revoke_reason         VARCHAR(255) NULL COMMENT 'Motivo da revogação',
  ip_address            VARCHAR(45) NULL COMMENT 'IP de origem',
  user_agent            VARCHAR(500) NULL COMMENT 'User-Agent do cliente',
  created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Data de criação',
  PRIMARY KEY (id),
  UNIQUE INDEX idx_token_hash (token_hash),
  INDEX idx_user_id (user_id),
  INDEX idx_tenant_id (tenant_id),
  INDEX idx_token_family (token_family),
  INDEX idx_expires_at (expires_at),
  INDEX idx_revoked_at (revoked_at),
  INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci COMMENT='Tokens JWT e refresh tokens com rastreamento';

-- ============================================================
-- Tabela: auth_sessions
-- Descrição: Sessões de autenticação ativas
-- ============================================================
CREATE TABLE IF NOT EXISTS auth_sessions (
  id                    INT(11) NOT NULL AUTO_INCREMENT,
  user_id               INT(11) NOT NULL COMMENT 'ID do usuário',
  tenant_id             INT(11) NOT NULL COMMENT 'ID do tenant',
  session_id            VARCHAR(36) NOT NULL COMMENT 'UUID da sessão',
  access_token_id       INT(11) NULL COMMENT 'ID do access token ativo',
  refresh_token_id      INT(11) NULL COMMENT 'ID do refresh token ativo',
  ip_address            VARCHAR(45) NULL COMMENT 'IP de origem',
  user_agent            VARCHAR(500) NULL COMMENT 'User-Agent do cliente',
  device_fingerprint    VARCHAR(255) NULL COMMENT 'Fingerprint do dispositivo',
  status                ENUM('active', 'expired', 'revoked') NOT NULL DEFAULT 'active' COMMENT 'Status da sessão',
  last_activity_at      DATETIME NOT NULL COMMENT 'Última atividade',
  expires_at            DATETIME NOT NULL COMMENT 'Data de expiração',
  created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Data de criação',
  updated_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Data de atualização',
  PRIMARY KEY (id),
  UNIQUE INDEX idx_session_id (session_id),
  INDEX idx_user_id (user_id),
  INDEX idx_tenant_id (tenant_id),
  INDEX idx_status (status),
  INDEX idx_expires_at (expires_at),
  INDEX idx_last_activity_at (last_activity_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci COMMENT='Sessões ativas com rastreamento de atividade';

-- ============================================================
-- Tabela: auth_audit_log
-- Descrição: Log de auditoria de autenticação
-- ============================================================
CREATE TABLE IF NOT EXISTS auth_audit_log (
  id                    INT(11) NOT NULL AUTO_INCREMENT,
  tenant_id             INT(11) NOT NULL COMMENT 'ID do tenant',
  user_id               INT(11) NULL COMMENT 'ID do usuário (NULL para tentativas falhadas)',
  event_type            VARCHAR(50) NOT NULL COMMENT 'Tipo de evento (login, logout, token_refresh, token_revoke, password_change, etc)',
  status                ENUM('success', 'failure') NOT NULL COMMENT 'Status do evento',
  ip_address            VARCHAR(45) NULL COMMENT 'IP de origem',
  user_agent            VARCHAR(500) NULL COMMENT 'User-Agent do cliente',
  error_message         VARCHAR(500) NULL COMMENT 'Mensagem de erro (se falhou)',
  metadata              TEXT NULL COMMENT 'Dados adicionais em JSON',
  created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Data do evento',
  PRIMARY KEY (id),
  INDEX idx_tenant_id (tenant_id),
  INDEX idx_user_id (user_id),
  INDEX idx_event_type (event_type),
  INDEX idx_status (status),
  INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci COMMENT='Log de auditoria de autenticação para segurança e compliance';

-- ============================================================
-- Tabela: auth_roles
-- Descrição: Roles/papéis do sistema (base para RBAC)
-- ============================================================
CREATE TABLE IF NOT EXISTS auth_roles (
  id                    INT(11) NOT NULL AUTO_INCREMENT,
  tenant_id             INT(11) NOT NULL COMMENT 'ID do tenant (roles por tenant)',
  name                  VARCHAR(100) NOT NULL COMMENT 'Nome do role',
  description           TEXT NULL COMMENT 'Descrição do role',
  is_system             TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Se é role do sistema (não pode ser deletado)',
  created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Data de criação',
  updated_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Data de atualização',
  PRIMARY KEY (id),
  UNIQUE INDEX idx_name_tenant (name, tenant_id),
  INDEX idx_tenant_id (tenant_id),
  INDEX idx_is_system (is_system)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci COMMENT='Roles para RBAC (Role-Based Access Control)';

-- ============================================================
-- Tabela: auth_user_roles
-- Descrição: Associação entre usuários e roles
-- ============================================================
CREATE TABLE IF NOT EXISTS auth_user_roles (
  id                    INT(11) NOT NULL AUTO_INCREMENT,
  user_id               INT(11) NOT NULL COMMENT 'ID do usuário',
  role_id               INT(11) NOT NULL COMMENT 'ID do role',
  tenant_id             INT(11) NOT NULL COMMENT 'ID do tenant',
  assigned_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Data de atribuição',
  PRIMARY KEY (id),
  UNIQUE INDEX idx_user_role_tenant (user_id, role_id, tenant_id),
  INDEX idx_user_id (user_id),
  INDEX idx_role_id (role_id),
  INDEX idx_tenant_id (tenant_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci COMMENT='Associação entre usuários e roles';

-- ============================================================
-- VALIDAÇÃO
-- ============================================================
SELECT 
  'users' AS table_name, COUNT(*) AS total_records FROM users
UNION ALL
SELECT 'auth_tokens', COUNT(*) FROM auth_tokens
UNION ALL
SELECT 'auth_sessions', COUNT(*) FROM auth_sessions
UNION ALL
SELECT 'auth_audit_log', COUNT(*) FROM auth_audit_log
UNION ALL
SELECT 'auth_roles', COUNT(*) FROM auth_roles
UNION ALL
SELECT 'auth_user_roles', COUNT(*) FROM auth_user_roles;

-- ============================================================
-- ROLLBACK (Execute se precisar desfazer)
-- ============================================================
-- DROP TABLE IF EXISTS auth_user_roles;
-- DROP TABLE IF EXISTS auth_roles;
-- DROP TABLE IF EXISTS auth_audit_log;
-- DROP TABLE IF EXISTS auth_sessions;
-- DROP TABLE IF EXISTS auth_tokens;
-- DROP TABLE IF EXISTS users;
