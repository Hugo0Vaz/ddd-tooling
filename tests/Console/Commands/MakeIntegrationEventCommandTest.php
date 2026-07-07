<?php

declare(strict_types=1);

namespace Hugo0Vaz\DddTooling\Tests\Console\Commands;

use Hugo0Vaz\DddTooling\Tests\TestCase;
use PHPUnit\Framework\Assert;

final class MakeIntegrationEventCommandTest extends TestCase
{
    public function test_gerar_schema_e_mapper_produtor(): void
    {
        $this->artisan('ddd:integration-event', [
            'context' => 'Sales',
            'type' => 'sales.order.placed',
        ])->assertSuccessful();

        Assert::assertFileExists(base_path('contracts/schemas/sales.order.placed.v1.json'));
        Assert::assertFileExists(app_path('Sales/Infrastructure/Integration/PublishSalesOrderPlaced.php'));

        $mapper = file_get_contents(app_path('Sales/Infrastructure/Integration/PublishSalesOrderPlaced.php'));
        Assert::assertStringContainsString('namespace App\Sales\Infrastructure\Integration;', $mapper);
        Assert::assertStringContainsString('use App\SharedKernel\Integration\IntegrationMapper;', $mapper);
    }

    public function test_gerar_subscriber_consumidor(): void
    {
        $this->artisan('ddd:integration-event', [
            'context' => 'Sales',
            'type' => 'sales.order.placed',
            '--subscriber' => true,
        ])->assertSuccessful();

        $path = app_path('Sales/Infrastructure/Integration/OnSalesOrderPlaced.php');
        Assert::assertFileExists($path);

        $content = file_get_contents($path);
        Assert::assertStringContainsString('use App\SharedKernel\Integration\IntegrationSubscriber;', $content);
    }
}
