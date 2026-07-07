<?php

declare(strict_types=1);

namespace Hugo0Vaz\DddTooling\Tests;

use Hugo0Vaz\DddTooling\DddToolingServiceProvider;
use Illuminate\Filesystem\Filesystem;
use Orchestra\Testbench\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [DddToolingServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('ddd-tooling.kernel_namespace', 'App\\SharedKernel');
        $app['config']->set('ddd-tooling.kernel_path', app_path('SharedKernel'));
        $app['config']->set('ddd-tooling.schemas_path', base_path('contracts/schemas'));
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Registra o PSR-4 para App\ apontando para o app/ do Testbench, para
        // que classes publicadas dinamicamente sejam autoloadáveis.
        $loader = require dirname(__DIR__).'/vendor/autoload.php';
        $loader->addPsr4('App\\', app_path().'/');

        $files = new Filesystem;
        $files->ensureDirectoryExists(base_path('contracts/schemas'));
        $files->ensureDirectoryExists(app_path('SharedKernel'));
    }

    protected function tearDown(): void
    {
        $files = new Filesystem;

        // Limpa arquivos gerados pelos make commands.
        foreach (glob(app_path('*'), GLOB_ONLYDIR) ?: [] as $dir) {
            $name = basename($dir);
            if ($name !== 'SharedKernel') {
                $files->deleteDirectory($dir);
            }
        }

        // Limpa todo o conteúdo do SharedKernel (gerado por publish-contracts e --shared),
        // mas preserva o diretório base.
        $sharedKernel = app_path('SharedKernel');
        if (is_dir($sharedKernel)) {
            foreach (glob($sharedKernel.'/*', GLOB_ONLYDIR) ?: [] as $sub) {
                $files->deleteDirectory($sub);
            }
        }

        // Limpa schemas de teste.
        $schemasDir = base_path('contracts/schemas');
        if (is_dir($schemasDir)) {
            $files->cleanDirectory($schemasDir);
        }

        // Limpa stubs publicados.
        $stubsDir = base_path('stubs/ddd-tooling');
        if (is_dir($stubsDir)) {
            $files->deleteDirectory($stubsDir);
        }

        parent::tearDown();
    }
}
