<?php

declare(strict_types=1);

namespace Hugo0Vaz\DddTooling\Tests\Console\Commands;

use Hugo0Vaz\DddTooling\Tests\TestCase;
use PHPUnit\Framework\Assert;

final class MakeAggregateCommandTest extends TestCase
{
    public function test_gera_aggregate_e_id_com_namespace_correto(): void
    {
        $this->artisan('ddd:aggregate', ['context' => 'Sales', 'name' => 'Order'])
            ->assertSuccessful();

        $aggregate = app_path('Sales/Domain/Order/Order.php');
        $id = app_path('Sales/Domain/Order/OrderId.php');

        Assert::assertFileExists($aggregate);
        Assert::assertFileExists($id);

        $content = file_get_contents($aggregate);
        Assert::assertStringContainsString('namespace App\Sales\Domain\Order;', $content);
        Assert::assertStringContainsString('use App\SharedKernel\Domain\RecordsDomainEvents;', $content);
    }

    public function test_pula_arquivo_existente_sem_force(): void
    {
        $this->artisan('ddd:aggregate', ['context' => 'Sales', 'name' => 'Order'])->assertSuccessful();
        $this->artisan('ddd:aggregate', ['context' => 'Sales', 'name' => 'Order'])->assertSuccessful();
    }
}
