<?php

declare(strict_types=1);

namespace Hugo0Vaz\DddTooling\Tests\Console\Commands;

use Hugo0Vaz\DddTooling\Tests\TestCase;
use PHPUnit\Framework\Assert;

final class MakeRepositoryCommandTest extends TestCase
{
    public function test_gera_interface_do_repositorio(): void
    {
        $this->artisan('ddd:repository', ['context' => 'Sales', 'aggregate' => 'Order'])
            ->expectsConfirmation('Gerar também a implementação Eloquent (Model + repositório + ServiceProvider)?', 'no')
            ->assertSuccessful();

        $path = app_path('Sales/Domain/Repositories/OrderRepository.php');
        Assert::assertFileExists($path);
        $content = file_get_contents($path);
        Assert::assertStringContainsString('namespace App\Sales\Domain\Repositories;', $content);
        Assert::assertStringContainsString('interface OrderRepository', $content);
    }

    public function test_gera_implementacao_eloquent_com_provider(): void
    {
        $this->artisan('ddd:repository', [
            'context' => 'Sales',
            'aggregate' => 'Order',
            '--eloquent' => true,
        ])->assertSuccessful();

        Assert::assertFileExists(app_path('Sales/Domain/Repositories/OrderRepository.php'));
        Assert::assertFileExists(app_path('Sales/Infrastructure/Persistence/Eloquent/OrderModel.php'));
        Assert::assertFileExists(app_path('Sales/Infrastructure/Persistence/EloquentOrderRepository.php'));
        Assert::assertFileExists(app_path('Sales/Infrastructure/Providers/SalesServiceProvider.php'));

        $provider = file_get_contents(app_path('Sales/Infrastructure/Providers/SalesServiceProvider.php'));
        Assert::assertStringContainsString('OrderRepository::class', $provider);
        Assert::assertStringContainsString('EloquentOrderRepository::class', $provider);
    }
}
