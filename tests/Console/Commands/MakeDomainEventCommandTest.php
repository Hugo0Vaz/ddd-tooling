<?php

declare(strict_types=1);

namespace Hugo0Vaz\DddTooling\Tests\Console\Commands;

use Hugo0Vaz\DddTooling\Tests\TestCase;
use PHPUnit\Framework\Assert;

final class MakeDomainEventCommandTest extends TestCase
{
    public function test_gera_event_no_agregado(): void
    {
        $this->artisan('ddd:domain-event', [
            'context' => 'Sales',
            'aggregate' => 'Order',
            'event' => 'OrderWasPlaced',
        ])->assertSuccessful();

        $path = app_path('Sales/Domain/Order/Events/OrderWasPlaced.php');
        Assert::assertFileExists($path);
        $content = file_get_contents($path);
        Assert::assertStringContainsString('namespace App\Sales\Domain\Order\Events;', $content);
        Assert::assertStringContainsString('use App\SharedKernel\Domain\DomainEvent;', $content);
    }

    public function test_gera_event_com_listener(): void
    {
        $this->artisan('ddd:domain-event', [
            'context' => 'Sales',
            'aggregate' => 'Order',
            'event' => 'OrderWasPlaced',
            '--listener' => true,
        ])->assertSuccessful();

        Assert::assertFileExists(app_path('Sales/Domain/Order/Events/OrderWasPlaced.php'));
        Assert::assertFileExists(app_path('Sales/Application/Listeners/OnOrderWasPlaced.php'));
    }
}
