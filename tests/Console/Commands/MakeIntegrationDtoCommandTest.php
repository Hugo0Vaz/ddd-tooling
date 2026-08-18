<?php

declare(strict_types=1);

namespace Hugo0Vaz\DddTooling\Tests\Console\Commands;

use Hugo0Vaz\DddTooling\Support\Namespaces;
use Hugo0Vaz\DddTooling\Tests\TestCase;
use PHPUnit\Framework\Assert;

final class MakeIntegrationDtoCommandTest extends TestCase
{
    public function test_gera_dto_a_partir_de_schema_publicado(): void
    {
        // Publicar o subsystem de contratos.
        $this->artisan('ddd:publish-contracts')->assertSuccessful();

        Assert::assertFileExists(Namespaces::contractsPath().'/SchemaRepository.php');

        // Criar um schema de teste.
        $schema = json_encode([
            'type' => 'sales.order.placed',
            'version' => 1,
            'payload' => [
                'order_id' => ['type' => 'string', 'format' => 'uuid'],
                'note' => ['type' => 'string'],
            ],
            'required' => ['order_id'],
        ], JSON_PRETTY_PRINT);

        file_put_contents(base_path('contracts/schemas/sales.order.placed.v1.json'), $schema);

        $repoFile = Namespaces::contractsPath().'/SchemaRepository.php';
        require_once $repoFile;
        Assert::assertTrue(class_exists(Namespaces::contracts().'\\SchemaRepository'));

        // Verifica que o schema está no path esperado.
        $schemaFile = base_path('contracts/schemas/sales.order.placed.v1.json');
        Assert::assertFileExists($schemaFile, 'Schema file não encontrado');

        $exitCode = $this->artisan('ddd:integration-dto', [
            'context' => 'Sales',
            'type' => 'sales.order.placed',
            '--schema-version' => 1,
        ])->execute();
        Assert::assertSame(0, $exitCode, 'ddd:integration-dto failed');

        $path = app_path('Sales/Infrastructure/Integration/SalesOrderPlacedPayload.php');
        Assert::assertFileExists($path);

        $content = file_get_contents($path);
        Assert::assertStringContainsString('namespace App\Sales\Infrastructure\Integration;', $content);
        Assert::assertStringContainsString('public string $order_id,', $content);
        Assert::assertStringContainsString('?string $note = null', $content);
    }

    public function test_falha_se_subsystem_nao_publicado(): void
    {
        $this->artisan('ddd:integration-dto', [
            'context' => 'Sales',
            'type' => 'nonexistent',
        ])->assertFailed();
    }
}
