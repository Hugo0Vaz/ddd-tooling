<?php

declare(strict_types=1);

namespace Hugo0Vaz\DddTooling\Console\Commands;

use Hugo0Vaz\DddTooling\Support\Namespaces;
use Hugo0Vaz\DddTooling\Support\Stubs;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Gera um Integration Event (contrato público entre contextos).
 *
 * Padrão (lado produtor): cria o schema `contracts/schemas/<type>.v1.json`
 * (fonte da verdade) e um IntegrationMapper em `Infrastructure/Integration/`.
 *
 * Com `--subscriber` (lado consumidor): cria apenas um IntegrationSubscriber
 * para consumir um contrato existente — não recria o schema.
 *
 * Mappers e subscribers são auto-registrados pelo ModuleServiceProvider.
 */
final class MakeIntegrationEventCommand extends Command
{
    protected $signature = 'ddd:integration-event
                            {context? : Bounded context (ex.: Sales)}
                            {type? : Tipo canônico do contrato (ex.: sales.order.placed)}
                            {--subscriber : Gera um subscriber (consumidor) em vez de schema + mapper}
                            {--force : Sobrescreve arquivos existentes}';

    protected $description = 'Cria um Integration Event: schema + mapper (produtor) ou subscriber (consumidor)';

    private const VERSION = 1;

    public function handle(): int
    {
        $context = $this->resolveStudly($this->argument('context'), 'Qual o bounded context? (ex.: Sales)');
        $type = $this->resolveType($this->argument('type'));

        if ($context === '' || $type === '') {
            $this->components->error('Contexto e type são obrigatórios.');

            return self::FAILURE;
        }

        $name = Str::studly(str_replace('.', ' ', $type));
        $integrationNamespace = Namespaces::app()."\\{$context}\\Infrastructure\\Integration";

        if ($this->option('subscriber')) {
            $this->components->info("Gerando subscriber para {$type} em {$context}");

            $this->writeStub(
                app_path("{$context}/Infrastructure/Integration/On{$name}.php"),
                'integration-subscriber.stub',
                [
                    '{{ namespace }}' => $integrationNamespace,
                    '{{ class }}' => "On{$name}",
                    '{{ type }}' => $type,
                ],
            );

            return self::SUCCESS;
        }

        $this->components->info("Gerando contrato {$type} (schema + mapper) em {$context}");

        $this->writeStub(
            Namespaces::schemasPath().'/'.$type.'.v'.self::VERSION.'.json',
            'integration-schema.json.stub',
            [
                '{{ type }}' => $type,
                '{{ version }}' => (string) self::VERSION,
            ],
        );

        $this->writeStub(
            app_path("{$context}/Infrastructure/Integration/Publish{$name}.php"),
            'integration-mapper.stub',
            [
                '{{ namespace }}' => $integrationNamespace,
                '{{ class }}' => "Publish{$name}",
                '{{ type }}' => $type,
                '{{ version }}' => (string) self::VERSION,
            ],
        );

        return self::SUCCESS;
    }

    private function resolveStudly(?string $value, string $question): string
    {
        if ($value === null || $value === '') {
            $value = (string) $this->ask($question);
        }

        return Str::studly(trim($value));
    }

    private function resolveType(?string $value): string
    {
        if ($value === null || $value === '') {
            $value = (string) $this->ask('Qual o type do contrato? (ex.: sales.order.placed)');
        }

        return Str::lower(trim($value));
    }

    /**
     * @param  array<string, string>  $replacements
     */
    private function writeStub(string $path, string $stub, array $replacements): void
    {
        $relative = $this->relativePath($path);

        if (file_exists($path) && ! $this->option('force')) {
            $this->components->twoColumnDetail($relative, '<fg=yellow>já existe (use --force)</>');

            return;
        }

        $directory = dirname($path);

        if (! is_dir($directory)) {
            mkdir($directory, 0755, recursive: true);
        }

        $content = Stubs::load($stub);
        $content = str_replace(array_keys($replacements), array_values($replacements), $content);
        $content = str_replace('{{ kernel_namespace }}', Namespaces::kernel(), $content);
        file_put_contents($path, $content);
        $this->components->task($relative, fn () => true);
    }

    private function relativePath(string $path): string
    {
        return str_replace('\\', '/', str_replace(base_path().DIRECTORY_SEPARATOR, '', $path));
    }
}
