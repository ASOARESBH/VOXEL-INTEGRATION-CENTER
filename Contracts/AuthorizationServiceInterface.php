<?php

namespace Voxel\IntegrationCenter\Contracts;

/**
 * Interface para o serviço de autorização centralizado (RBAC)
 * 
 * Define o contrato para controle de acesso baseado em papéis,
 * permissões granulares e auditoria de autorização.
 */
interface AuthorizationServiceInterface
{
    /**
     * Verificar se usuário tem permissão para ação
     * 
     * @param int $userId ID do usuário
     * @param int $tenantId ID do tenant
     * @param string $resource Recurso (ex: 'studies', 'users', 'reports')
     * @param string $action Ação (ex: 'read', 'write', 'delete', 'admin')
     * @return bool
     */
    public function hasPermission(int $userId, int $tenantId, string $resource, string $action): bool;

    /**
     * Verificar se usuário tem role específico
     * 
     * @param int $userId ID do usuário
     * @param int $tenantId ID do tenant
     * @param string $roleName Nome do role
     * @return bool
     */
    public function hasRole(int $userId, int $tenantId, string $roleName): bool;

    /**
     * Obter todas as permissões do usuário
     * 
     * @param int $userId ID do usuário
     * @param int $tenantId ID do tenant
     * @return array Lista de permissões [resource:action]
     */
    public function getPermissions(int $userId, int $tenantId): array;

    /**
     * Obter todos os roles do usuário
     * 
     * @param int $userId ID do usuário
     * @param int $tenantId ID do tenant
     * @return array Lista de roles
     */
    public function getRoles(int $userId, int $tenantId): array;

    /**
     * Atribuir role ao usuário
     * 
     * @param int $userId ID do usuário
     * @param int $tenantId ID do tenant
     * @param string $roleName Nome do role
     * @return bool
     */
    public function assignRole(int $userId, int $tenantId, string $roleName): bool;

    /**
     * Remover role do usuário
     * 
     * @param int $userId ID do usuário
     * @param int $tenantId ID do tenant
     * @param string $roleName Nome do role
     * @return bool
     */
    public function removeRole(int $userId, int $tenantId, string $roleName): bool;

    /**
     * Criar novo role
     * 
     * @param int $tenantId ID do tenant
     * @param string $roleName Nome do role
     * @param string $description Descrição do role
     * @return bool
     */
    public function createRole(int $tenantId, string $roleName, string $description = ''): bool;

    /**
     * Deletar role
     * 
     * @param int $tenantId ID do tenant
     * @param string $roleName Nome do role
     * @return bool
     */
    public function deleteRole(int $tenantId, string $roleName): bool;

    /**
     * Atribuir permissão a role
     * 
     * @param int $tenantId ID do tenant
     * @param string $roleName Nome do role
     * @param string $resource Recurso
     * @param string $action Ação
     * @return bool
     */
    public function grantPermission(int $tenantId, string $roleName, string $resource, string $action): bool;

    /**
     * Remover permissão de role
     * 
     * @param int $tenantId ID do tenant
     * @param string $roleName Nome do role
     * @param string $resource Recurso
     * @param string $action Ação
     * @return bool
     */
    public function revokePermission(int $tenantId, string $roleName, string $resource, string $action): bool;

    /**
     * Obter todas as permissões de um role
     * 
     * @param int $tenantId ID do tenant
     * @param string $roleName Nome do role
     * @return array Lista de permissões [resource:action]
     */
    public function getRolePermissions(int $tenantId, string $roleName): array;

    /**
     * Verificar se ação é permitida (com auditoria)
     * 
     * @param int $userId ID do usuário
     * @param int $tenantId ID do tenant
     * @param string $resource Recurso
     * @param string $action Ação
     * @param string $context Contexto adicional para auditoria
     * @return bool
     */
    public function authorize(int $userId, int $tenantId, string $resource, string $action, string $context = ''): bool;

    /**
     * Obter histórico de autorização (auditoria)
     * 
     * @param int $userId ID do usuário
     * @param int $tenantId ID do tenant
     * @param int $limit Número máximo de registros
     * @return array Histórico de autorizações
     */
    public function getAuthorizationHistory(int $userId, int $tenantId, int $limit = 100): array;
}
