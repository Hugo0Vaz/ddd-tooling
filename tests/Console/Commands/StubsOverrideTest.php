<?php

declare(strict_types=1);

namespace Hugo0Vaz\DddTooling\Tests\Console\Commands;

use Hugo0Vaz\DddTooling\Tests\TestCase;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Assert;

final class StubsOverrideTest extends TestCase
{
    public function test_stub_publicado_sobrepoe_o_do_pacote(): void
    {
        $files = new Filesystem;

        // Publica os stubs para stubs/ddd-tooling/.
        $this->artisan('vendor:publish', ['--tag' => 'ddd-tooling-stubs'])->assertSuccessful();

        $publishedStub = base_path('stubs/ddd-tooling/value-object.stub');
        Assert::assertFileExists($publishedStub);

        // Modifica o stub publicado — adiciona um marcador único.
        $files->put($publishedStub, "// CUSTOM-STUB-MARKER\n".$files->get($publishedStub));

        // Gera um VO e verifica que o marcador aparece no resultado.
        $this->artisan('ddd:value-object', ['name' => 'Email', '--context' => 'Sales', '--aggregate' => ''])
            ->assertSuccessful();

        $generated = file_get_contents(app_path('Sales/Domain/Email.php'));
        Assert::assertStringContainsString('CUSTOM-STUB-MARKER', $generated);
    }
}
