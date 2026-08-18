<?php

declare(strict_types=1);

namespace Hugo0Vaz\DddTooling\Console\Commands;

use Hugo0Vaz\DddTooling\Support\Namespaces;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

/**
 * Publica o subsystem coeso de contratos na aplicação consumidora.
 *
 * Copia as classes de `contracts/` do pacote para `{kernel_path}/Infrastructure/Contracts/`,
 * substituindo `{{ kernel_namespace }}` pelo namespace configurado. Também cria
 * `contracts/README.md` e `contracts/schemas/.gitkeep`.
 *
 * Ao contrário de `vendor:publish`, este comando resolve placeholders no
 * conteúdo — o `publishes()` padrão copia arquivos as-is.
 */
final class PublishContractsCommand extends Command
{
    protected $signature = 'ddd:publish-contracts
                            {--force : Sobrescreve arquivos existentes}';

    protected $description = 'Publica o subsystem de contratos (SchemaRepository, SchemaValidator, ContractCompatibility, CheckContractsCommand) com o namespace configurado';

    private const STUBS = [
        'SchemaRepository.stub' => 'SchemaRepository.php',
        'SchemaValidator.stub' => 'SchemaValidator.php',
        'ContractCompatibility.stub' => 'ContractCompatibility.php',
        'CheckContractsCommand.stub' => 'CheckContractsCommand.php',
    ];

    public function handle(Filesystem $files): int
    {
        $kernelNs = Namespaces::kernel();
        $contractsNs = Namespaces::contracts();
        $contractsDir = Namespaces::contractsPath();
        $schemasPath = Namespaces::schemasPath();
        $stubsSource = dirname(__DIR__, 3).'/contracts';

        $this->components->info("Publicando subsystem de contratos em {$contractsDir}");

        $published = 0;
        $skipped = 0;

        foreach (self::STUBS as $stub => $target) {
            $path = "{$contractsDir}/{$target}";

            if ($files->exists($path) && ! $this->option('force')) {
                $this->components->twoColumnDetail($path, '<fg=yellow>já existe (use --force)</>');
                $skipped++;

                continue;
            }

            if (! $files->isDirectory(dirname($path))) {
                $files->makeDirectory(dirname($path), 0755, recursive: true);
            }

            $content = (string) $files->get("{$stubsSource}/{$stub}");
            $content = str_replace('{{ kernel_namespace }}', $kernelNs, $content);
            $content = str_replace('{{ contracts_namespace }}', $contractsNs, $content);
            $files->put($path, $content);
            $this->components->task($path, fn () => true);
            $published++;
        }

        // README.md dos contratos.
        $readmePath = base_path('contracts/README.md');
        if ($files->exists($readmePath) && ! $this->option('force')) {
            $this->components->twoColumnDetail($readmePath, '<fg=yellow>já existe (use --force)</>');
            $skipped++;
        } else {
            if (! $files->isDirectory(dirname($readmePath))) {
                $files->makeDirectory(dirname($readmePath), 0755, recursive: true);
            }
            $files->put($readmePath, (string) $files->get("{$stubsSource}/contracts-readme.stub"));
            $this->components->task($readmePath, fn () => true);
            $published++;
        }

        // schemas/.gitkeep.
        $gitkeepPath = "{$schemasPath}/.gitkeep";
        if (! $files->exists($gitkeepPath)) {
            if (! $files->isDirectory($schemasPath)) {
                $files->makeDirectory($schemasPath, 0755, recursive: true);
            }
            $files->put($gitkeepPath, '');
            $this->components->task($gitkeepPath, fn () => true);
            $published++;
        }

        $this->newLine();
        $this->components->info("Publicação concluída: {$published} arquivos criados, {$skipped} ignorados.");

        if ($skipped > 0) {
            $this->components->warn('Alguns arquivos já existiam. Use --force para sobrescrever.');
        }

        $this->newLine();
        $this->components->info('O comando `contracts:check` foi registrado automaticamente.');

        // Registra contracts:check imediatamente (wireContractsSubsystem do
        // ServiceProvider roda no boot, antes deste comando — precisamos
        // registrar agora para já ficar disponível nesta sessão).
        $checkContractsFqcn = Namespaces::contracts().'\\CheckContractsCommand';
        if (class_exists($checkContractsFqcn)) {
            $this->getApplication()?->add(new $checkContractsFqcn);
        }

        $this->line('  Adicione-o ao seu CI: <comment>php artisan contracts:check</comment>');

        return self::SUCCESS;
    }
}
