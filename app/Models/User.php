<?php

namespace Voxel\IntegrationCenter\Models;

use Voxel\IntegrationCenter\Core\Model;

/**
 * Modelo User — Usuários do sistema
 * 
 * Representa um usuário do Integration Center com suporte
 * a isolamento por tenant, status e auditoria.
 */
class User extends Model
{
    protected string $table = 'users';
    protected array $fillable = [
        'tenant_id',
        'email',
        'password_hash',
        'first_name',
        'last_name',
        'status',
    ];
    protected array $hidden = ['password_hash'];
    protected array $casts = [
        'id' => 'int',
        'tenant_id' => 'int',
        'last_login_at' => 'datetime',
        'password_changed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Validar credenciais do usuário
     * 
     * @param string $email Email do usuário
     * @param string $password Senha em texto plano
     * @param int $tenantId ID do tenant
     * @return User|null Usuário se credenciais válidas, null caso contrário
     */
    public static function validateCredentials(string $email, string $password, int $tenantId): ?User
    {
        $user = static::query()
            ->where('email', $email)
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->first();

        if (!$user) {
            return null;
        }

        if (!password_verify($password, $user->password_hash)) {
            return null;
        }

        return $user;
    }

    /**
     * Atualizar último login
     * 
     * @param string $ipAddress IP do cliente
     * @param string $userAgent User-Agent do cliente
     * @return bool
     */
    public function recordLogin(string $ipAddress, string $userAgent): bool
    {
        return $this->update([
            'last_login_at' => now(),
            'last_login_ip' => $ipAddress,
        ]);
    }

    /**
     * Verificar se usuário está ativo
     * 
     * @return bool
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Verificar se usuário está suspenso
     * 
     * @return bool
     */
    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    /**
     * Obter nome completo
     * 
     * @return string
     */
    public function getFullName(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    /**
     * Obter roles do usuário
     * 
     * @return array
     */
    public function getRoles(): array
    {
        $roles = \DB::select(
            'SELECT r.name FROM auth_user_roles ur 
             JOIN auth_roles r ON ur.role_id = r.id 
             WHERE ur.user_id = ? AND ur.tenant_id = ?',
            [$this->id, $this->tenant_id]
        );

        return array_map(fn($role) => $role->name, $roles);
    }

    /**
     * Verificar se usuário tem role específico
     * 
     * @param string $roleName Nome do role
     * @return bool
     */
    public function hasRole(string $roleName): bool
    {
        return in_array($roleName, $this->getRoles());
    }

    /**
     * Atribuir role ao usuário
     * 
     * @param string $roleName Nome do role
     * @return bool
     */
    public function assignRole(string $roleName): bool
    {
        $role = \DB::selectOne(
            'SELECT id FROM auth_roles WHERE name = ? AND tenant_id = ?',
            [$roleName, $this->tenant_id]
        );

        if (!$role) {
            return false;
        }

        try {
            \DB::insert(
                'INSERT INTO auth_user_roles (user_id, role_id, tenant_id) VALUES (?, ?, ?)',
                [$this->id, $role->id, $this->tenant_id]
            );
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Remover role do usuário
     * 
     * @param string $roleName Nome do role
     * @return bool
     */
    public function removeRole(string $roleName): bool
    {
        $role = \DB::selectOne(
            'SELECT id FROM auth_roles WHERE name = ? AND tenant_id = ?',
            [$roleName, $this->tenant_id]
        );

        if (!$role) {
            return false;
        }

        \DB::delete(
            'DELETE FROM auth_user_roles WHERE user_id = ? AND role_id = ? AND tenant_id = ?',
            [$this->id, $role->id, $this->tenant_id]
        );

        return true;
    }

    /**
     * Obter todas as sessões ativas
     * 
     * @return array
     */
    public function getActiveSessions(): array
    {
        return \DB::select(
            'SELECT * FROM auth_sessions 
             WHERE user_id = ? AND tenant_id = ? AND status = ? AND expires_at > NOW()',
            [$this->id, $this->tenant_id, 'active']
        );
    }

    /**
     * Revogar todas as sessões
     * 
     * @param string $reason Motivo da revogação
     * @return int Número de sessões revogadas
     */
    public function revokeAllSessions(string $reason = 'User logout'): int
    {
        return \DB::update(
            'UPDATE auth_sessions SET status = ?, updated_at = NOW() 
             WHERE user_id = ? AND tenant_id = ? AND status = ?',
            ['revoked', $this->id, $this->tenant_id, 'active']
        );
    }
}
