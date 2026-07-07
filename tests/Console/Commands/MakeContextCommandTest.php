<?php

declare(strict_types=1);

namespace Hugo0Vaz\DddTooling\Tests\Console\Commands;

use Hugo0Vaz\DddTooling\Tests\TestCase;
use PHPUnit\Framework\Assert;

final class MakeContextCommandTest extends TestCase
{
    public function test_cria_as_camadas_do_contexto(): void
    {
        $this->artisan('ddd:context', ['context' => 'Sales'])
            ->assertSuccessful();

        foreach (['Domain', 'Application', 'Infrastructure/Persistence', 'Infrastructure/Providers', 'Http/Controllers', 'Http/Requests', 'Http/Resources'] as $sub) {
            Assert::assertTrue(is_dir(app_path("Sales/{$sub}")), "Faltou app/Sales/{$sub}");
        }
    }

    public function test_idempotente_para_contexto_existente(): void
    {
        $this->artisan('ddd:context', ['context' => 'Sales'])->assertSuccessful();
        $this->artisan('ddd:context', ['context' => 'Sales'])->assertSuccessful();
    }
}
