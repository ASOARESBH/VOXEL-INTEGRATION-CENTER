<?php

namespace Voxel\IntegrationCenter\Tests;

use Voxel\IntegrationCenter\Auth\AuthorizationService;
use Voxel\IntegrationCenter\Models\Permission;
use Voxel\IntegrationCenter\Models\RolePermission;
use Voxel\IntegrationCenter\Models\AuthorizationLog;
use Voxel\IntegrationCenter\Core\Logger;

/**
 * AuthorizationServiceTest — Testes unitários do Authorization Service
 * 
 * Valida funcionalidades de RBAC, permissões e auditoria.
 */
class AuthorizationServiceTest
{
    private AuthorizationService $service;
    private Logger $logger;
    private int $testTenantId = 1;
    private int $testUserId = 1;

    /**
     * Configurar testes
     */
    public function setUp(): void
    {
        $this->logger = new Logger();
        $this->service = new AuthorizationService($this->logger);
    }

    /**
     * Teste 1: Criar role
     */
    public function testCreateRole(): void
    {
        $result = $this->service->createRole(
            $this->testTenantId,
            'test_role',
            'Test Role Description'
        );

        assert($result === true, 'Failed to create role');
        echo "✓ Test 1 passed: Create role\n";
    }

    /**
     * Teste 2: Verificar se role foi criado
     */
    public function testRoleExists(): void
    {
        $this->service->createRole(
            $this->testTenantId,
            'test_role_2',
            'Test Role 2'
        );

        $roles = \DB::select(
            'SELECT name FROM auth_roles WHERE name = ? AND tenant_id = ?',
            ['test_role_2', $this->testTenantId]
        );

        assert(count($roles) > 0, 'Role not found');
        echo "✓ Test 2 passed: Role exists\n";
    }

    /**
     * Teste 3: Atribuir permissão a role
     */
    public function testGrantPermission(): void
    {
        $this->service->createRole(
            $this->testTenantId,
            'test_role_3',
            'Test Role 3'
        );

        $result = $this->service->grantPermission(
            $this->testTenantId,
            'test_role_3',
            'studies',
            'read'
        );

        assert($result === true, 'Failed to grant permission');
        echo "✓ Test 3 passed: Grant permission\n";
    }

    /**
     * Teste 4: Obter permissões de role
     */
    public function testGetRolePermissions(): void
    {
        $this->service->createRole(
            $this->testTenantId,
            'test_role_4',
            'Test Role 4'
        );

        $this->service->grantPermission(
            $this->testTenantId,
            'test_role_4',
            'studies',
            'read'
        );

        $this->service->grantPermission(
            $this->testTenantId,
            'test_role_4',
            'users',
            'write'
        );

        $permissions = $this->service->getRolePermissions('test_role_4', $this->testTenantId);

        assert(count($permissions) >= 2, 'Permissions not found');
        assert(in_array('studies:read', $permissions), 'studies:read not found');
        assert(in_array('users:write', $permissions), 'users:write not found');
        echo "✓ Test 4 passed: Get role permissions\n";
    }

    /**
     * Teste 5: Revogar permissão de role
     */
    public function testRevokePermission(): void
    {
        $this->service->createRole(
            $this->testTenantId,
            'test_role_5',
            'Test Role 5'
        );

        $this->service->grantPermission(
            $this->testTenantId,
            'test_role_5',
            'studies',
            'read'
        );

        $result = $this->service->revokePermission(
            $this->testTenantId,
            'test_role_5',
            'studies',
            'read'
        );

        assert($result === true, 'Failed to revoke permission');
        echo "✓ Test 5 passed: Revoke permission\n";
    }

    /**
     * Teste 6: Atribuir role a usuário
     */
    public function testAssignRole(): void
    {
        $this->service->createRole(
            $this->testTenantId,
            'test_role_6',
            'Test Role 6'
        );

        $result = $this->service->assignRole(
            $this->testUserId,
            $this->testTenantId,
            'test_role_6'
        );

        assert($result === true, 'Failed to assign role');
        echo "✓ Test 6 passed: Assign role\n";
    }

    /**
     * Teste 7: Verificar se usuário tem role
     */
    public function testHasRole(): void
    {
        $this->service->createRole(
            $this->testTenantId,
            'test_role_7',
            'Test Role 7'
        );

        $this->service->assignRole(
            $this->testUserId,
            $this->testTenantId,
            'test_role_7'
        );

        $result = $this->service->hasRole(
            $this->testUserId,
            $this->testTenantId,
            'test_role_7'
        );

        assert($result === true, 'User does not have role');
        echo "✓ Test 7 passed: Has role\n";
    }

    /**
     * Teste 8: Obter roles do usuário
     */
    public function testGetUserRoles(): void
    {
        $this->service->createRole(
            $this->testTenantId,
            'test_role_8a',
            'Test Role 8A'
        );

        $this->service->createRole(
            $this->testTenantId,
            'test_role_8b',
            'Test Role 8B'
        );

        $this->service->assignRole(
            $this->testUserId,
            $this->testTenantId,
            'test_role_8a'
        );

        $this->service->assignRole(
            $this->testUserId,
            $this->testTenantId,
            'test_role_8b'
        );

        $roles = $this->service->getRoles($this->testUserId, $this->testTenantId);

        assert(count($roles) >= 2, 'Roles not found');
        echo "✓ Test 8 passed: Get user roles\n";
    }

    /**
     * Teste 9: Verificar permissão do usuário
     */
    public function testHasPermission(): void
    {
        $this->service->createRole(
            $this->testTenantId,
            'test_role_9',
            'Test Role 9'
        );

        $this->service->grantPermission(
            $this->testTenantId,
            'test_role_9',
            'studies',
            'read'
        );

        $this->service->assignRole(
            $this->testUserId,
            $this->testTenantId,
            'test_role_9'
        );

        $result = $this->service->hasPermission(
            $this->testUserId,
            $this->testTenantId,
            'studies',
            'read'
        );

        assert($result === true, 'User does not have permission');
        echo "✓ Test 9 passed: Has permission\n";
    }

    /**
     * Teste 10: Auditoria de autorização
     */
    public function testAuthorizationAudit(): void
    {
        $this->service->createRole(
            $this->testTenantId,
            'test_role_10',
            'Test Role 10'
        );

        $this->service->grantPermission(
            $this->testTenantId,
            'test_role_10',
            'studies',
            'read'
        );

        $this->service->assignRole(
            $this->testUserId,
            $this->testTenantId,
            'test_role_10'
        );

        $this->service->authorize(
            $this->testUserId,
            $this->testTenantId,
            'studies',
            'read',
            'Test context'
        );

        $history = $this->service->getAuthorizationHistory(
            $this->testUserId,
            $this->testTenantId,
            10
        );

        assert(count($history) > 0, 'Authorization history not found');
        echo "✓ Test 10 passed: Authorization audit\n";
    }

    /**
     * Teste 11: Remover role do usuário
     */
    public function testRemoveRole(): void
    {
        $this->service->createRole(
            $this->testTenantId,
            'test_role_11',
            'Test Role 11'
        );

        $this->service->assignRole(
            $this->testUserId,
            $this->testTenantId,
            'test_role_11'
        );

        $result = $this->service->removeRole(
            $this->testUserId,
            $this->testTenantId,
            'test_role_11'
        );

        assert($result === true, 'Failed to remove role');
        echo "✓ Test 11 passed: Remove role\n";
    }

    /**
     * Teste 12: Deletar role
     */
    public function testDeleteRole(): void
    {
        $this->service->createRole(
            $this->testTenantId,
            'test_role_12',
            'Test Role 12'
        );

        $result = $this->service->deleteRole(
            $this->testTenantId,
            'test_role_12'
        );

        assert($result === true, 'Failed to delete role');
        echo "✓ Test 12 passed: Delete role\n";
    }

    /**
     * Executar todos os testes
     */
    public function runAll(): void
    {
        echo "\n=== Authorization Service Tests ===\n\n";

        $this->setUp();
        $this->testCreateRole();

        $this->setUp();
        $this->testRoleExists();

        $this->setUp();
        $this->testGrantPermission();

        $this->setUp();
        $this->testGetRolePermissions();

        $this->setUp();
        $this->testRevokePermission();

        $this->setUp();
        $this->testAssignRole();

        $this->setUp();
        $this->testHasRole();

        $this->setUp();
        $this->testGetUserRoles();

        $this->setUp();
        $this->testHasPermission();

        $this->setUp();
        $this->testAuthorizationAudit();

        $this->setUp();
        $this->testRemoveRole();

        $this->setUp();
        $this->testDeleteRole();

        echo "\n✅ All tests passed!\n\n";
    }
}

// Executar testes
$test = new AuthorizationServiceTest();
$test->runAll();
