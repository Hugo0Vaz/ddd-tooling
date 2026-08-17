<?php

declare(strict_types=1);

namespace Hugo0Vaz\DddTooling;

use Hugo0Vaz\DddTooling\Console\Commands\MakeAggregateCommand;
use Hugo0Vaz\DddTooling\Console\Commands\MakeContextCommand;
use Hugo0Vaz\DddTooling\Console\Commands\MakeDomainEventCommand;
use Hugo0Vaz\DddTooling\Console\Commands\MakeIntegrationDtoCommand;
use Hugo0Vaz\DddTooling\Console\Commands\MakeIntegrationEventCommand;
use Hugo0Vaz\DddTooling\Console\Commands\MakeRepositoryCommand;
use Hugo0Vaz\DddTooling\Console\Commands\MakeValueObjectCommand;
use Hugo0Vaz\DddTooling\Console\Commands\PublishContractsCommand;
use Hugo0Vaz\DddTooling\Support\Namespaces;
use Illuminate\Support\ServiceProvider;

/**
 * Provedor do pacote hugo0vaz/ddd-tooling.
 *
 * - Registra os 8 comandos de geração de boilerplate DDD.
 * - Auto-wira o subsystem de contratos (SchemaRepository/Validator/CheckContracts)
 *   se as classes publicadas existirem na aplicação consumidora.
 * - Expõe três tags de publicação:
 *   `ddd-tooling-config`, `ddd-tooling-stubs`, `ddd-tooling-contracts`.
 */
final class DddToolingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->registerMakeCommands();
        $this->wireContractsSubsystem();
        $this->offerPublishing();
    }

    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__).'/config/ddd-tooling.php', 'ddd-tooling');
    }

    /**
     * Registra os 7 comandos de geração (`ddd:context`, `ddd:aggregate`, ...).
     */
    private function registerMakeCommands(): void
    {
        $this->commands([
            MakeContextCommand::class,
            MakeAggregateCommand::class,
            MakeValueObjectCommand::class,
            MakeDomainEventCommand::class,
            MakeRepositoryCommand::class,
            MakeIntegrationEventCommand::class,
            MakeIntegrationDtoCommand::class,
            PublishContractsCommand::class,
        ]);
    }

    /**
     * Auto-wira o subsystem de contratos publicado, se presente.
     *
     * Se a aplicação publicou as classes de Contracts (via
     * `vendor:publish --tag=ddd-tooling-contracts`), binda SchemaRepository
     * com o path configurado e registra `contracts:check`. Assim o subsystem
     * funciona out-of-thebox sem o usuário escrever um ServiceProvider.
     */
    private function wireContractsSubsystem(): void
    {
        $contractsNs = Namespaces::kernel().'\\Infrastructure\\Contracts';
        $schemaRepoFqcn = $contractsNs.'\\SchemaRepository';

        if (! class_exists($schemaRepoFqcn)) {
            return;
        }

        $this->app->singleton($schemaRepoFqcn, function () use ($schemaRepoFqcn): object {
            return new $schemaRepoFqcn(Namespaces::schemasPath());
        });

        $checkContractsFqcn = $contractsNs.'\\CheckContractsCommand';

        if (class_exists($checkContractsFqcn)) {
            $this->commands([$checkContractsFqcn]);
        }
    }

    /**
     * Define as três tags de publicação (config, stubs, contracts).
     */
    private function offerPublishing(): void
    {
        $this->publishes([
            dirname(__DIR__).'/config/ddd-tooling.php' => config_path('ddd-tooling.php'),
        ], 'ddd-tooling-config');

        $this->publishes([
            dirname(__DIR__).'/stubs' => base_path('stubs/ddd-tooling'),
        ], 'ddd-tooling-stubs');
    }
}
