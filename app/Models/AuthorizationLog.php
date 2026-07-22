<?php

namespace Voxel\IntegrationCenter\Models;

use Voxel\IntegrationCenter\Core\Model;

/**
 * Modelo AuthorizationLog — Log de auditoria de autorização
 * 
 * Registra todas as tentativas de acesso (permitidas e negadas)
 * para auditoria, compliance e análise de segurança.
 */
class AuthorizationLog extends Model
{
    protected string $table = 'auth_authorization_log';
    protected array $fillable = [
        'tenant_id',
        'user_id',
        'resource',
        'action',
        'status',
        'reason',
        'context',
        'ip_address',
        'user_agent',
    ];
    protected array $casts = [
        'id' => 'int',
        'tenant_id' => 'int',
        'user_id' => 'int',
        'created_at' => 'datetime',
    ];

    /**
     * Registrar tentativa de autorização permitida
     * 
     * @param int $userId ID do usuário
     * @param int $tenantId ID do tenant
     * @param string $resource Recurso
     * @param string $action Ação
     * @param string $context Contexto adicional
     * @return bool
     */
    public static function logAllowed(
        int $userId,
        int $tenantId,
        string $resource,
        string $action,
        string $context = ''
    ): bool {
        return static::log($userId, $tenantId, $resource, $action, 'allowed', null, $context);
    }

    /**
     * Registrar tentativa de autorização negada
     * 
     * @param int $userId ID do usuário
     * @param int $tenantId ID do tenant
     * @param string $resource Recurso
     * @param string $action Ação
     * @param string $reason Motivo da negação
     * @param string $context Contexto adicional
     * @return bool
     */
    public static function logDenied(
        int $userId,
        int $tenantId,
        string $resource,
        string $action,
        string $reason = 'Permission denied',
        string $context = ''
    ): bool {
        return static::log($userId, $tenantId, $resource, $action, 'denied', $reason, $context);
    }

    /**
     * Registrar evento de autorização
     * 
     * @param int $userId ID do usuário
     * @param int $tenantId ID do tenant
     * @param string $resource Recurso
     * @param string $action Ação
     * @param string $status Status (allowed/denied)
     * @param string|null $reason Motivo (se negado)
     * @param string $context Contexto adicional
     * @return bool
     */
    private static function log(
        int $userId,
        int $tenantId,
        string $resource,
        string $action,
        string $status,
        ?string $reason = null,
        string $context = ''
    ): bool {
        try {
            \DB::insert(
                'INSERT INTO auth_authorization_log 
                 (tenant_id, user_id, resource, action, status, reason, context, ip_address, user_agent) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $tenantId,
                    $userId,
                    $resource,
                    $action,
                    $status,
                    $reason,
                    $context,
                    $_SERVER['REMOTE_ADDR'] ?? '',
                    $_SERVER['HTTP_USER_AGENT'] ?? '',
                ]
            );
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Obter histórico de autorização de um usuário
     * 
     * @param int $userId ID do usuário
     * @param int $tenantId ID do tenant
     * @param int $limit Número máximo de registros
     * @return array
     */
    public static function getHistory(int $userId, int $tenantId, int $limit = 100): array
    {
        return \DB::select(
            'SELECT * FROM auth_authorization_log
             WHERE user_id = ? AND tenant_id = ?
             ORDER BY created_at DESC
             LIMIT ?',
            [$userId, $tenantId, $limit]
        );
    }

    /**
     * Obter histórico de negações de um usuário
     * 
     * @param int $userId ID do usuário
     * @param int $tenantId ID do tenant
     * @param int $limit Número máximo de registros
     * @return array
     */
    public static function getDenialHistory(int $userId, int $tenantId, int $limit = 50): array
    {
        return \DB::select(
            'SELECT * FROM auth_authorization_log
             WHERE user_id = ? AND tenant_id = ? AND status = ?
             ORDER BY created_at DESC
             LIMIT ?',
            [$userId, $tenantId, 'denied', $limit]
        );
    }

    /**
     * Obter estatísticas de autorização
     * 
     * @param int $tenantId ID do tenant
     * @return array
     */
    public static function getStatistics(int $tenantId): array
    {
        $stats = \DB::selectOne(
            'SELECT 
                COUNT(*) as total_attempts,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as allowed_count,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as denied_count
             FROM auth_authorization_log
             WHERE tenant_id = ?',
            ['allowed', 'denied', $tenantId]
        );

        return (array) $stats;
    }

    /**
     * Obter recursos mais acessados
     * 
     * @param int $tenantId ID do tenant
     * @param int $limit Número máximo de resultados
     * @return array
     */
    public static function getTopResources(int $tenantId, int $limit = 10): array
    {
        return \DB::select(
            'SELECT resource, COUNT(*) as access_count
             FROM auth_authorization_log
             WHERE tenant_id = ?
             GROUP BY resource
             ORDER BY access_count DESC
             LIMIT ?',
            [$tenantId, $limit]
        );
    }

    /**
     * Obter usuários com mais tentativas de acesso negado
     * 
     * @param int $tenantId ID do tenant
     * @param int $limit Número máximo de resultados
     * @return array
     */
    public static function getTopDeniedUsers(int $tenantId, int $limit = 10): array
    {
        return \DB::select(
            'SELECT user_id, COUNT(*) as denial_count
             FROM auth_authorization_log
             WHERE tenant_id = ? AND status = ?
             GROUP BY user_id
             ORDER BY denial_count DESC
             LIMIT ?',
            [$tenantId, 'denied', $limit]
        );
    }

    /**
     * Limpar logs antigos (housekeeping)
     * 
     * @param int $daysOld Deletar logs com mais de X dias
     * @return int Número de registros deletados
     */
    public static function cleanup(int $daysOld = 90): int
    {
        $cutoffDate = date('Y-m-d H:i:s', strtotime("-{$daysOld} days"));

        return \DB::delete(
            'DELETE FROM auth_authorization_log WHERE created_at < ?',
            [$cutoffDate]
        );
    }
}
