<?php

declare(strict_types=1);

namespace Hugo0Vaz\DddTooling\Tests\Console\Commands;

use Hugo0Vaz\DddTooling\Tests\TestCase;
use Hugo0Vaz\DddTooling\Support\Namespaces;
use Illuminate\Console\Command;
use PHPUnit\Framework\Assert;

final class PublishContractsCommandTest extends TestCase
{
    public function test_publica_as_4_classes_com_namespace_correto(): void
    {
        $this->artisan('ddd:publish-contracts')
            ->assertSuccessful();

        $dir = Namespaces::contractsPath();
        Assert::assertFileExists("{$dir}/SchemaRepository.php");
        Assert::assertFileExists("{$dir}/SchemaValidator.php");
        Assert::assertFileExists("{$dir}/ContractCompatibility.php");
        Assert::assertFileExists("{$dir}/CheckContractsCommand.php");

        $expectedNs = Namespaces::contracts();
        $repo = file_get_contents("{$dir}/SchemaRepository.php");
        Assert::assertStringContainsString("namespace {$expectedNs};", $repo);
        Assert::assertStringNotContainsString('{{ contracts_namespace }}', $repo);
        Assert::assertStringNotContainsString('{{ kernel_namespace }}', $repo);

        $cmd = file_get_contents("{$dir}/CheckContractsCommand.php");
        Assert::assertStringContainsString("namespace {$expectedNs};", $cmd);
        Assert::assertStringContainsString("config('ddd-tooling.schemas_path')", $cmd);
    }

    public function test_publica_readme_e_gitkeep(): void
    {
        $this->artisan('ddd:publish-contracts')->assertSuccessful();

        Assert::assertFileExists(base_path('contracts/README.md'));
        Assert::assertFileExists(base_path('contracts/schemas/.gitkeep'));
    }

    public function test_idempotente_sem_force(): void
    {
        $this->artisan('ddd:publish-contracts')->assertSuccessful();
        $this->artisan('ddd:publish-contracts')->assertSuccessful();
    }

    public function test_sobrescreve_com_force(): void
    {
        $this->artisan('ddd:publish-contracts')->assertSuccessful();

        // Altera o arquivo publicado.
        $path = Namespaces::contractsPath().'/SchemaRepository.php';
        file_put_contents($path, '// modificado');

        // Re-publica com --force.
        $this->artisan('ddd:publish-contracts', ['--force' => true])->assertSuccessful();

        $content = file_get_contents($path);
        Assert::assertStringContainsString('class SchemaRepository', $content);
        Assert::assertStringNotContainsString('// modificado', $content);
    }

    public function test_classe_check_contracts_publicada_e_instanciavel(): void
    {
        $this->artisan('ddd:publish-contracts')->assertSuccessful();

        $fqcn = Namespaces::contracts().'\\CheckContractsCommand';
        Assert::assertTrue(class_exists($fqcn));

        $command = new $fqcn;
        Assert::assertInstanceOf(Command::class, $command);
    }
}
