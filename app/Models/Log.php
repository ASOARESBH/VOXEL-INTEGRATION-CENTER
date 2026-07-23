<?php

namespace Voxel\IntegrationCenter\Models;

use Voxel\IntegrationCenter\Core\Model;

/**
 * Modelo Log — Persistência de logs estruturados
 * 
 * Armazena logs estruturados no banco de dados para
 * auditoria, debugging e análise de performance.
 */
class Log extends Model
{
    protected string $table = 'logs';

    protected array $fillable = [
        'correlation_id',
        'level',
        'message',
        'context',
        'user_id',
        'tenant_id',
        'request_method',
        'request_uri',
        'request_ip',
        'response_status',
        'duration_ms',
        'memory_usage',
        'created_at',
    ];

    protected array $casts = [
        'context' => 'json',
        'duration_ms' => 'float',
        'memory_usage' => 'integer',
        'created_at' => 'datetime',
    ];

    /**
     * Obter logs por correlação
     * 
     * @param string $correlationId ID de correlação
     * @param int $limit Limite de resultados
     * @return array
     */
    public static function byCorrelation(string $correlationId, int $limit = 100): array
    {
        return self::query()
            ->where('correlation_id', '=', $correlationId)
            ->orderBy('created_at', 'ASC')
            ->limit($limit)
            ->get();
    }

    /**
     * Obter logs por usuário
     * 
     * @param int $userId ID do usuário
     * @param int $tenantId ID do tenant
     * @param int $limit Limite de resultados
     * @return array
     */
    public static function byUser(int $userId, int $tenantId, int $limit = 100): array
    {
        return self::query()
            ->where('user_id', '=', $userId)
            ->where('tenant_id', '=', $tenantId)
            ->orderBy('created_at', 'DESC')
            ->limit($limit)
            ->get();
    }

    /**
     * Obter logs por nível
     * 
     * @param string $level Nível de log
     * @param int $tenantId ID do tenant
     * @param int $limit Limite de resultados
     * @return array
     */
    public static function byLevel(string $level, int $tenantId, int $limit = 100): array
    {
        return self::query()
            ->where('level', '=', strtoupper($level))
            ->where('tenant_id', '=', $tenantId)
            ->orderBy('created_at', 'DESC')
            ->limit($limit)
            ->get();
    }

    /**
     * Obter logs de erro
     * 
     * @param int $tenantId ID do tenant
     * @param int $limit Limite de resultados
     * @return array
     */
    public static function errors(int $tenantId, int $limit = 100): array
    {
        return self::query()
            ->whereIn('level', ['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'])
            ->where('tenant_id', '=', $tenantId)
            ->orderBy('created_at', 'DESC')
            ->limit($limit)
            ->get();
    }

    /**
     * Obter logs de performance lenta
     * 
     * @param int $tenantId ID do tenant
     * @param int $thresholdMs Limiar em milissegundos
     * @param int $limit Limite de resultados
     * @return array
     */
    public static function slowQueries(int $tenantId, int $thresholdMs = 1000, int $limit = 100): array
    {
        return self::query()
            ->where('tenant_id', '=', $tenantId)
            ->where('duration_ms', '>', $thresholdMs)
            ->orderBy('duration_ms', 'DESC')
            ->limit($limit)
            ->get();
    }

    /**
     * Obter estatísticas de logs
     * 
     * @param int $tenantId ID do tenant
     * @param string $period Período (hour, day, week, month)
     * @return array
     */
    public static function statistics(int $tenantId, string $period = 'day'): array
    {
        $interval = match($period) {
            'hour' => 'HOUR',
            'day' => 'DAY',
            'week' => 'WEEK',
            'month' => 'MONTH',
            default => 'DAY',
        };

        $query = "
            SELECT 
                DATE_FORMAT(created_at, '%Y-%m-%d %H:00:00') as period,
                level,
                COUNT(*) as count,
                AVG(duration_ms) as avg_duration,
                MAX(duration_ms) as max_duration
            FROM logs
            WHERE tenant_id = ?
            AND created_at >= DATE_SUB(NOW(), INTERVAL 1 {$interval})
            GROUP BY period, level
            ORDER BY period DESC, level ASC
        ";

        return \DB::select($query, [$tenantId]);
    }

    /**
     * Limpar logs antigos
     * 
     * @param int $tenantId ID do tenant
     * @param int $daysOld Número de dias para manter
     * @return int Número de registros deletados
     */
    public static function cleanup(int $tenantId, int $daysOld = 30): int
    {
        return self::query()
            ->where('tenant_id', '=', $tenantId)
            ->where('created_at', '<', date('Y-m-d H:i:s', strtotime("-{$daysOld} days")))
            ->delete();
    }

    /**
     * Exportar logs para arquivo
     * 
     * @param int $tenantId ID do tenant
     * @param string $format Formato (json, csv)
     * @param int $limit Limite de resultados
     * @return string Conteúdo do arquivo
     */
    public static function export(int $tenantId, string $format = 'json', int $limit = 10000): string
    {
        $logs = self::query()
            ->where('tenant_id', '=', $tenantId)
            ->orderBy('created_at', 'DESC')
            ->limit($limit)
            ->get();

        if ($format === 'csv') {
            return self::toCsv($logs);
        }

        return json_encode($logs, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Converter logs para CSV
     * 
     * @param array $logs Logs
     * @return string Conteúdo CSV
     */
    private static function toCsv(array $logs): string
    {
        $csv = "Timestamp,Level,Message,User ID,Correlation ID,Duration (ms),Status\n";

        foreach ($logs as $log) {
            $csv .= sprintf(
                '"%s","%s","%s",%s,"%s",%s,%s' . "\n",
                $log['created_at'] ?? '',
                $log['level'] ?? '',
                str_replace('"', '""', $log['message'] ?? ''),
                $log['user_id'] ?? '',
                $log['correlation_id'] ?? '',
                $log['duration_ms'] ?? '',
                $log['response_status'] ?? ''
            );
        }

        return $csv;
    }
}
