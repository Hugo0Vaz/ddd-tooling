<?php

declare(strict_types=1);

namespace Hugo0Vaz\DddTooling\Tests\Console\Commands;

use Hugo0Vaz\DddTooling\Tests\TestCase;
use PHPUnit\Framework\Assert;

final class MakeValueObjectCommandTest extends TestCase
{
    public function test_gera_vo_no_contexto(): void
    {
        $this->artisan('ddd:value-object', ['name' => 'Email', '--context' => 'Sales', '--aggregate' => ''])
            ->assertSuccessful();

        Assert::assertFileExists(app_path('Sales/Domain/Email.php'));
        $content = file_get_contents(app_path('Sales/Domain/Email.php'));
        Assert::assertStringContainsString('namespace App\Sales\Domain;', $content);
    }

    public function test_gera_vo_dentro_de_agregado(): void
    {
        $this->artisan('ddd:value-object', ['name' => 'Cpf', '--context' => 'Sales', '--aggregate' => 'Order'])
            ->assertSuccessful();

        Assert::assertFileExists(app_path('Sales/Domain/Order/Cpf.php'));
    }

    public function test_gera_vo_no_shared_kernel(): void
    {
        $this->artisan('ddd:value-object', ['name' => 'Email'])
            ->expectsChoice('Onde fica o Value Object?', 'SharedKernel', ['Contexto', 'SharedKernel'])
            ->assertSuccessful();

        $path = app_path('SharedKernel/Domain/Email.php');
        Assert::assertFileExists($path);
        $content = file_get_contents($path);
        Assert::assertStringContainsString('namespace App\SharedKernel\Domain;', $content);
    }
}
