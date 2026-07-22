-- ============================================================
-- VOXEL Integration Center — Tabelas de Autorização (RBAC)
-- Data: 2026-07-21
-- Descrição: Cria tabelas para controle de acesso baseado em papéis
--            com suporte a permissões granulares e auditoria
-- ============================================================

-- ============================================================
-- Tabela: auth_permissions
-- Descrição: Permissões do sistema (recurso + ação)
-- ============================================================
CREATE TABLE IF NOT EXISTS auth_permissions (
  id                    INT(11) NOT NULL AUTO_INCREMENT,
  resource              VARCHAR(100) NOT NULL COMMENT 'Recurso (studies, users, reports, etc)',
  action                VARCHAR(50) NOT NULL COMMENT 'Ação (read, write, delete, admin, etc)',
  description           TEXT NULL COMMENT 'Descrição da permissão',
  created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Data de criação',
  PRIMARY KEY (id),
  UNIQUE INDEX idx_resource_action (resource, action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci COMMENT='Permissões do sistema (catálogo)';

-- ============================================================
-- Tabela: auth_role_permissions
-- Descrição: Associação entre roles e permissões
-- ============================================================
CREATE TABLE IF NOT EXISTS auth_role_permissions (
  id                    INT(11) NOT NULL AUTO_INCREMENT,
  role_id               INT(11) NOT NULL COMMENT 'ID do role',
  permission_id         INT(11) NOT NULL COMMENT 'ID da permissão',
  tenant_id             INT(11) NOT NULL COMMENT 'ID do tenant',
  granted_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Data de concessão',
  PRIMARY KEY (id),
  UNIQUE INDEX idx_role_permission_tenant (role_id, permission_id, tenant_id),
  INDEX idx_role_id (role_id),
  INDEX idx_permission_id (permission_id),
  INDEX idx_tenant_id (tenant_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci COMMENT='Associação entre roles e permissões';

-- ============================================================
-- Tabela: auth_authorization_log
-- Descrição: Log de auditoria de autorização
-- ============================================================
CREATE TABLE IF NOT EXISTS auth_authorization_log (
  id                    INT(11) NOT NULL AUTO_INCREMENT,
  tenant_id             INT(11) NOT NULL COMMENT 'ID do tenant',
  user_id               INT(11) NOT NULL COMMENT 'ID do usuário',
  resource              VARCHAR(100) NOT NULL COMMENT 'Recurso acessado',
  action                VARCHAR(50) NOT NULL COMMENT 'Ação tentada',
  status                ENUM('allowed', 'denied') NOT NULL COMMENT 'Resultado da autorização',
  reason                VARCHAR(255) NULL COMMENT 'Motivo da negação',
  context               TEXT NULL COMMENT 'Contexto adicional em JSON',
  ip_address            VARCHAR(45) NULL COMMENT 'IP de origem',
  user_agent            VARCHAR(500) NULL COMMENT 'User-Agent do cliente',
  created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Data do evento',
  PRIMARY KEY (id),
  INDEX idx_tenant_id (tenant_id),
  INDEX idx_user_id (user_id),
  INDEX idx_resource (resource),
  INDEX idx_action (action),
  INDEX idx_status (status),
  INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci COMMENT='Log de auditoria de autorização para compliance e segurança';

-- ============================================================
-- Tabela: auth_role_hierarchy
-- Descrição: Hierarquia de roles (para herança de permissões)
-- ============================================================
CREATE TABLE IF NOT EXISTS auth_role_hierarchy (
  id                    INT(11) NOT NULL AUTO_INCREMENT,
  parent_role_id        INT(11) NOT NULL COMMENT 'ID do role pai',
  child_role_id         INT(11) NOT NULL COMMENT 'ID do role filho',
  tenant_id             INT(11) NOT NULL COMMENT 'ID do tenant',
  created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Data de criação',
  PRIMARY KEY (id),
  UNIQUE INDEX idx_hierarchy_tenant (parent_role_id, child_role_id, tenant_id),
  INDEX idx_parent_role_id (parent_role_id),
  INDEX idx_child_role_id (child_role_id),
  INDEX idx_tenant_id (tenant_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci COMMENT='Hierarquia de roles para herança de permissões';

-- ============================================================
-- Inserir permissões padrão do sistema
-- ============================================================

-- Permissões para Studies (PACS)
INSERT INTO auth_permissions (resource, action, description) VALUES
('studies', 'read', 'Visualizar estudos'),
('studies', 'write', 'Criar/editar estudos'),
('studies', 'delete', 'Deletar estudos'),
('studies', 'admin', 'Administrar estudos');

-- Permissões para Users
INSERT INTO auth_permissions (resource, action, description) VALUES
('users', 'read', 'Visualizar usuários'),
('users', 'write', 'Criar/editar usuários'),
('users', 'delete', 'Deletar usuários'),
('users', 'admin', 'Administrar usuários');

-- Permissões para Reports (Copilot)
INSERT INTO auth_permissions (resource, action, description) VALUES
('reports', 'read', 'Visualizar laudos'),
('reports', 'write', 'Criar/editar laudos'),
('reports', 'delete', 'Deletar laudos'),
('reports', 'admin', 'Administrar laudos');

-- Permissões para Roles
INSERT INTO auth_permissions (resource, action, description) VALUES
('roles', 'read', 'Visualizar roles'),
('roles', 'write', 'Criar/editar roles'),
('roles', 'delete', 'Deletar roles'),
('roles', 'admin', 'Administrar roles');

-- Permissões para Audit
INSERT INTO auth_permissions (resource, action, description) VALUES
('audit', 'read', 'Visualizar logs de auditoria'),
('audit', 'admin', 'Administrar auditoria');

-- Permissões para System
INSERT INTO auth_permissions (resource, action, description) VALUES
('system', 'read', 'Visualizar configurações do sistema'),
('system', 'admin', 'Administrar sistema');

-- ============================================================
-- VALIDAÇÃO
-- ============================================================
SELECT 
  'auth_permissions' AS table_name, COUNT(*) AS total_records FROM auth_permissions
UNION ALL
SELECT 'auth_role_permissions', COUNT(*) FROM auth_role_permissions
UNION ALL
SELECT 'auth_authorization_log', COUNT(*) FROM auth_authorization_log
UNION ALL
SELECT 'auth_role_hierarchy', COUNT(*) FROM auth_role_hierarchy;

-- Verificar permissões inseridas
SELECT resource, action, COUNT(*) as count
FROM auth_permissions
GROUP BY resource, action
ORDER BY resource, action;

-- ============================================================
-- ROLLBACK (Execute se precisar desfazer)
-- ============================================================
-- DELETE FROM auth_role_hierarchy;
-- DELETE FROM auth_authorization_log;
-- DELETE FROM auth_role_permissions;
-- DELETE FROM auth_permissions;
-- DROP TABLE IF EXISTS auth_role_hierarchy;
-- DROP TABLE IF EXISTS auth_authorization_log;
-- DROP TABLE IF EXISTS auth_role_permissions;
-- DROP TABLE IF EXISTS auth_permissions;
