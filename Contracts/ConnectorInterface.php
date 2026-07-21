<?php

namespace Voxel\IntegrationCenter\Contracts;

/**
 * Interface para todos os conectores do Integration Center
 * 
 * Define o contrato que todos os conectores devem implementar
 * para garantir consistência e interoperabilidade.
 */
interface ConnectorInterface
{
    /**
     * Autenticar com o serviço externo
     * 
     * @return bool True se autenticação foi bem-sucedida
     * @throws \Exception Se falhar na autenticação
     */
    public function authenticate(): bool;

    /**
     * Testar conexão com o serviço externo
     * 
     * @return array ['success' => bool, 'message' => string, 'data' => mixed]
     */
    public function test(): array;

    /**
     * Executar operação no serviço externo
     * 
     * @param string $operation Nome da operação
     * @param array $params Parâmetros da operação
     * @return array ['success' => bool, 'data' => mixed, 'error' => string]
     */
    public function execute(string $operation, array $params = []): array;

    /**
     * Obter configuração do conector
     * 
     * @return array Configuração atual
     */
    public function getConfig(): array;

    /**
     * Atualizar configuração do conector
     * 
     * @param array $config Nova configuração
     * @return bool True se atualização foi bem-sucedida
     */
    public function updateConfig(array $config): bool;

    /**
     * Obter status do conector
     * 
     * @return array ['status' => string, 'last_check' => datetime, 'error' => string]
     */
    public function getStatus(): array;

    /**
     * Obter nome do conector
     * 
     * @return string
     */
    public function getName(): string;

    /**
     * Obter versão do conector
     * 
     * @return string
     */
    public function getVersion(): string;
}
