<?php

namespace Voxel\IntegrationCenter\Models;

use Voxel\IntegrationCenter\Core\Model;

/**
 * Modelo AuthToken — Tokens JWT e Refresh Tokens
 * 
 * Gerencia tokens de acesso e refresh com rastreamento
 * de família de tokens para detecção de token reuse.
 */
class AuthToken extends Model
{
    protected string $table = 'auth_tokens';
    protected array $fillable = [
        'user_id',
        'tenant_id',
        'token_type',
        'token_hash',
        'token_family',
        'expires_at',
        'ip_address',
        'user_agent',
    ];
    protected array $casts = [
        'id' => 'int',
        'user_id' => 'int',
        'tenant_id' => 'int',
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    /**
     * Verificar se token está válido (não expirado e não revogado)
     * 
     * @return bool
     */
    public function isValid(): bool
    {
        return $this->revoked_at === null && 
               $this->expires_at > now();
    }

    /**
     * Verificar se token está expirado
     * 
     * @return bool
     */
    public function isExpired(): bool
    {
        return $this->expires_at <= now();
    }

    /**
     * Verificar se token foi revogado
     * 
     * @return bool
     */
    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    /**
     * Revogar token
     * 
     * @param string $reason Motivo da revogação
     * @return bool
     */
    public function revoke(string $reason = 'User logout'): bool
    {
        return $this->update([
            'revoked_at' => now(),
            'revoke_reason' => $reason,
        ]);
    }

    /**
     * Encontrar token por hash
     * 
     * @param string $tokenHash Hash SHA256 do token
     * @return AuthToken|null
     */
    public static function findByHash(string $tokenHash): ?AuthToken
    {
        return static::query()
            ->where('token_hash', $tokenHash)
            ->first();
    }

    /**
     * Encontrar tokens válidos de um usuário
     * 
     * @param int $userId ID do usuário
     * @param int $tenantId ID do tenant
     * @param string $tokenType Tipo de token (access, refresh)
     * @return array
     */
    public static function findValidTokens(int $userId, int $tenantId, string $tokenType = 'access'): array
    {
        return static::query()
            ->where('user_id', $userId)
            ->where('tenant_id', $tenantId)
            ->where('token_type', $tokenType)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->get()
            ->toArray();
    }

    /**
     * Revogar todos os tokens de um usuário
     * 
     * @param int $userId ID do usuário
     * @param int $tenantId ID do tenant
     * @param string $reason Motivo da revogação
     * @return int Número de tokens revogados
     */
    public static function revokeAllUserTokens(int $userId, int $tenantId, string $reason = 'Security event'): int
    {
        return \DB::update(
            'UPDATE auth_tokens SET revoked_at = NOW(), revoke_reason = ? 
             WHERE user_id = ? AND tenant_id = ? AND revoked_at IS NULL',
            [$reason, $userId, $tenantId]
        );
    }

    /**
     * Detectar token reuse (segurança contra replay attacks)
     * 
     * @param string $tokenFamily UUID da família de tokens
     * @param int $userId ID do usuário
     * @return bool True se detectado reuse
     */
    public static function detectTokenReuse(string $tokenFamily, int $userId): bool
    {
        $revokedCount = \DB::selectOne(
            'SELECT COUNT(*) as count FROM auth_tokens 
             WHERE token_family = ? AND user_id = ? AND revoked_at IS NOT NULL',
            [$tokenFamily, $userId]
        );

        return $revokedCount->count > 0;
    }

    /**
     * Limpar tokens expirados (housekeeping)
     * 
     * @param int $daysOld Deletar tokens com mais de X dias
     * @return int Número de tokens deletados
     */
    public static function cleanupExpiredTokens(int $daysOld = 30): int
    {
        $cutoffDate = now()->subDays($daysOld);

        return \DB::delete(
            'DELETE FROM auth_tokens WHERE expires_at < ?',
            [$cutoffDate->format('Y-m-d H:i:s')]
        );
    }

    /**
     * Obter estatísticas de tokens
     * 
     * @param int $tenantId ID do tenant
     * @return array
     */
    public static function getStatistics(int $tenantId): array
    {
        $stats = \DB::selectOne(
            'SELECT 
                COUNT(*) as total_tokens,
                SUM(CASE WHEN revoked_at IS NULL AND expires_at > NOW() THEN 1 ELSE 0 END) as active_tokens,
                SUM(CASE WHEN revoked_at IS NOT NULL THEN 1 ELSE 0 END) as revoked_tokens,
                SUM(CASE WHEN expires_at <= NOW() THEN 1 ELSE 0 END) as expired_tokens
             FROM auth_tokens 
             WHERE tenant_id = ?',
            [$tenantId]
        );

        return (array) $stats;
    }
}
