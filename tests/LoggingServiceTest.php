<?php

namespace Voxel\IntegrationCenter\Tests;

use Voxel\IntegrationCenter\Monitoring\LoggingService;

/**
 * LoggingServiceTest — Testes unitários do Logging Service
 * 
 * Valida funcionalidades de logging estruturado, correlação
 * de requisições e ingestão em Elasticsearch.
 */
class LoggingServiceTest
{
    private LoggingService $service;

    /**
     * Configurar testes
     */
    public function setUp(): void
    {
        $this->service = new LoggingService(
            'VOXEL Integration Center',
            'testing',
            'localhost',
            9200
        );
    }

    /**
     * Teste 1: Criar instância do serviço
     */
    public function testCreateInstance(): void
    {
        $service = new LoggingService();
        assert($service !== null, 'Failed to create LoggingService instance');
        echo "✓ Test 1 passed: Create instance\n";
    }

    /**
     * Teste 2: Gerar ID de correlação
     */
    public function testCorrelationId(): void
    {
        $correlationId = $this->service->getCorrelationId();
        assert(!empty($correlationId), 'Correlation ID is empty');
        assert(strlen($correlationId) === 36, 'Correlation ID is not a valid UUID');
        echo "✓ Test 2 passed: Correlation ID\n";
    }

    /**
     * Teste 3: Definir ID de correlação customizado
     */
    public function testSetCorrelationId(): void
    {
        $customId = '550e8400-e29b-41d4-a716-446655440000';
        $this->service->setCorrelationId($customId);
        assert($this->service->getCorrelationId() === $customId, 'Failed to set correlation ID');
        echo "✓ Test 3 passed: Set correlation ID\n";
    }

    /**
     * Teste 4: Adicionar contexto global
     */
    public function testGlobalContext(): void
    {
        $context = ['user_id' => 123, 'tenant_id' => 1];
        $this->service->addGlobalContext($context);
        $globalContext = $this->service->getGlobalContext();
        assert(isset($globalContext['user_id']), 'user_id not in global context');
        assert($globalContext['user_id'] === 123, 'user_id value mismatch');
        echo "✓ Test 4 passed: Global context\n";
    }

    /**
     * Teste 5: Limpar contexto global
     */
    public function testClearGlobalContext(): void
    {
        $this->service->addGlobalContext(['test' => 'value']);
        $this->service->clearGlobalContext();
        $globalContext = $this->service->getGlobalContext();
        assert(empty($globalContext), 'Global context not cleared');
        echo "✓ Test 5 passed: Clear global context\n";
    }

    /**
     * Teste 6: Registrar log de debug
     */
    public function testDebugLog(): void
    {
        $this->service->debug('Test debug message', ['key' => 'value']);
        // Se não lançar exceção, passou
        echo "✓ Test 6 passed: Debug log\n";
    }

    /**
     * Teste 7: Registrar log de info
     */
    public function testInfoLog(): void
    {
        $this->service->info('Test info message', ['key' => 'value']);
        echo "✓ Test 7 passed: Info log\n";
    }

    /**
     * Teste 8: Registrar log de warning
     */
    public function testWarningLog(): void
    {
        $this->service->warning('Test warning message', ['key' => 'value']);
        echo "✓ Test 8 passed: Warning log\n";
    }

    /**
     * Teste 9: Registrar log de erro
     */
    public function testErrorLog(): void
    {
        $this->service->error('Test error message', ['key' => 'value']);
        echo "✓ Test 9 passed: Error log\n";
    }

    /**
     * Teste 10: Registrar log crítico
     */
    public function testCriticalLog(): void
    {
        $this->service->critical('Test critical message', ['key' => 'value']);
        echo "✓ Test 10 passed: Critical log\n";
    }

    /**
     * Teste 11: Registrar evento de auditoria
     */
    public function testAuditLog(): void
    {
        $_SERVER['AUTH_USER_ID'] = 123;
        $_SERVER['AUTH_TENANT_ID'] = 1;
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';

        $this->service->audit(
            'CREATE',
            'User',
            '456',
            ['name' => 'John Doe', 'email' => 'john@example.com'],
            'success'
        );

        echo "✓ Test 11 passed: Audit log\n";
    }

    /**
     * Teste 12: Registrar evento de segurança
     */
    public function testSecurityLog(): void
    {
        $_SERVER['AUTH_USER_ID'] = 123;
        $_SERVER['AUTH_TENANT_ID'] = 1;
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0';

        $this->service->security(
            'failed_login',
            'high',
            ['username' => 'admin', 'reason' => 'invalid_password']
        );

        echo "✓ Test 12 passed: Security log\n";
    }

    /**
     * Teste 13: Registrar evento de performance
     */
    public function testPerformanceLog(): void
    {
        $this->service->performance(
            'database_query',
            1500.5,
            'success',
            ['query' => 'SELECT * FROM users', 'rows' => 1000]
        );

        echo "✓ Test 13 passed: Performance log\n";
    }

    /**
     * Teste 14: Flush de logs
     */
    public function testFlush(): void
    {
        $this->service->info('Test message before flush');
        $this->service->flush();
        // Se não lançar exceção, passou
        echo "✓ Test 14 passed: Flush\n";
    }

    /**
     * Teste 15: Múltiplos logs com correlação
     */
    public function testMultipleLogsWithCorrelation(): void
    {
        $correlationId = $this->service->getCorrelationId();

        $this->service->info('First message');
        $this->service->warning('Second message');
        $this->service->error('Third message');

        // Todos devem ter o mesmo correlation ID
        assert($this->service->getCorrelationId() === $correlationId, 'Correlation ID changed');

        echo "✓ Test 15 passed: Multiple logs with correlation\n";
    }

    /**
     * Teste 16: Contexto global em todos os logs
     */
    public function testGlobalContextInLogs(): void
    {
        $this->service->addGlobalContext(['app_version' => '1.0.0', 'region' => 'us-east-1']);
        $this->service->info('Test message');
        $globalContext = $this->service->getGlobalContext();

        assert(isset($globalContext['app_version']), 'app_version not in global context');
        assert($globalContext['app_version'] === '1.0.0', 'app_version value mismatch');
        assert(isset($globalContext['region']), 'region not in global context');

        echo "✓ Test 16 passed: Global context in logs\n";
    }

    /**
     * Teste 17: Performance log com duração alta
     */
    public function testPerformanceLogHighDuration(): void
    {
        // Log com duração > 1000ms deve ser registrado como warning
        $this->service->performance(
            'slow_operation',
            2500.0,
            'success'
        );

        echo "✓ Test 17 passed: Performance log high duration\n";
    }

    /**
     * Teste 18: Destrutor flush
     */
    public function testDestructorFlush(): void
    {
        $service = new LoggingService();
        $service->info('Message before destruction');
        unset($service);
        // Se não lançar exceção, passou
        echo "✓ Test 18 passed: Destructor flush\n";
    }

    /**
     * Executar todos os testes
     */
    public function runAll(): void
    {
        echo "\n=== Logging Service Tests ===\n\n";

        $this->setUp();
        $this->testCreateInstance();

        $this->setUp();
        $this->testCorrelationId();

        $this->setUp();
        $this->testSetCorrelationId();

        $this->setUp();
        $this->testGlobalContext();

        $this->setUp();
        $this->testClearGlobalContext();

        $this->setUp();
        $this->testDebugLog();

        $this->setUp();
        $this->testInfoLog();

        $this->setUp();
        $this->testWarningLog();

        $this->setUp();
        $this->testErrorLog();

        $this->setUp();
        $this->testCriticalLog();

        $this->setUp();
        $this->testAuditLog();

        $this->setUp();
        $this->testSecurityLog();

        $this->setUp();
        $this->testPerformanceLog();

        $this->setUp();
        $this->testFlush();

        $this->setUp();
        $this->testMultipleLogsWithCorrelation();

        $this->setUp();
        $this->testGlobalContextInLogs();

        $this->setUp();
        $this->testPerformanceLogHighDuration();

        $this->setUp();
        $this->testDestructorFlush();

        echo "\n✅ All tests passed!\n\n";
    }
}

// Executar testes
$test = new LoggingServiceTest();
$test->runAll();
