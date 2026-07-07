<?php

declare(strict_types=1);

namespace Hugo0Vaz\DddTooling\Console\Commands;

use Hugo0Vaz\DddTooling\Support\Namespaces;
use Hugo0Vaz\DddTooling\Support\Stubs;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Gera o repositório de um agregado (seções 8.5, 8.7 e 8.8 do docs/ddd.md).
 *
 * Sempre cria a interface (o contrato vive no domínio):
 *  - app/<Contexto>/Domain/Repositories/<Agregado>Repository.php
 *
 * Opcionalmente (flag --eloquent ou confirmação interativa) gera a infraestrutura:
 *  - Persistence/Eloquent/<Agregado>Model.php       — Model Eloquent (tabela);
 *  - Persistence/Eloquent<Agregado>Repository.php   — implementação da interface;
 *  - Providers/<Contexto>ServiceProvider.php        — bind interface → implementação.
 *
 * O ServiceProvider é descoberto e registrado automaticamente pelo
 * ModuleServiceProvider (não é preciso editar bootstrap/providers.php).
 */
final class MakeRepositoryCommand extends Command
{
    protected $signature = 'ddd:repository
                            {context? : Bounded context (ex.: Sales)}
                            {aggregate? : Nome do agregado (ex.: Order)}
                            {--eloquent : Também gera a implementação Eloquent (Model, repositório e ServiceProvider)}
                            {--force : Sobrescreve arquivos existentes}';

    protected $description = 'Cria a interface de repositório de um agregado (e, opcionalmente, a implementação Eloquent)';

    public function handle(): int
    {
        $context = $this->resolveStudly(
            $this->argument('context'),
            'Qual o bounded context? (ex.: Sales)',
        );

        if ($context === '') {
            $this->components->error('O nome do contexto é inválido.');

            return self::FAILURE;
        }

        $aggregate = $this->resolveStudly(
            $this->argument('aggregate'),
            'Qual o agregado? (ex.: Order)',
        );

        if ($aggregate === '') {
            $this->components->error('O nome do agregado é inválido.');

            return self::FAILURE;
        }

        $this->components->info("Gerando repositório de {$aggregate} no contexto {$context}");

        $this->generateInterface($context, $aggregate);

        $eloquent = (bool) $this->option('eloquent')
            || $this->confirm('Gerar também a implementação Eloquent (Model + repositório + ServiceProvider)?', false);

        if ($eloquent) {
            $this->generateEloquent($context, $aggregate);
        }

        return self::SUCCESS;
    }

    /**
     * Gera a interface do repositório, na camada de domínio do contexto.
     */
    private function generateInterface(string $context, string $aggregate): void
    {
        $directory = app_path("{$context}/Domain/Repositories");
        $this->ensureDirectory($directory);

        $this->writeStub(
            "{$directory}/{$aggregate}Repository.php",
            'repository-interface.stub',
            [
                '{{ namespace }}' => Namespaces::app()."\\{$context}\\Domain\\Repositories",
                '{{ class }}' => "{$aggregate}Repository",
                '{{ aggregate_namespace }}' => Namespaces::app()."\\{$context}\\Domain\\{$aggregate}",
                '{{ aggregate }}' => $aggregate,
                '{{ id_class }}' => "{$aggregate}Id",
            ],
        );
    }

    /**
     * Gera Model Eloquent, implementação do repositório e ServiceProvider.
     */
    private function generateEloquent(string $context, string $aggregate): void
    {
        $interfaceFqcn = Namespaces::app()."\\{$context}\\Domain\\Repositories\\{$aggregate}Repository";
        $implementation = "Eloquent{$aggregate}Repository";
        $implementationFqcn = Namespaces::app()."\\{$context}\\Infrastructure\\Persistence\\{$implementation}";
        $model = "{$aggregate}Model";
        $provider = "{$context}ServiceProvider";

        // Model Eloquent.
        $modelDir = app_path("{$context}/Infrastructure/Persistence/Eloquent");
        $this->ensureDirectory($modelDir);
        $this->writeStub(
            "{$modelDir}/{$model}.php",
            'eloquent-model.stub',
            [
                '{{ namespace }}' => Namespaces::app()."\\{$context}\\Infrastructure\\Persistence\\Eloquent",
                '{{ class }}' => $model,
                '{{ table }}' => Str::snake(Str::pluralStudly($aggregate)),
            ],
        );

        // Implementação do repositório.
        $persistenceDir = app_path("{$context}/Infrastructure/Persistence");
        $this->writeStub(
            "{$persistenceDir}/{$implementation}.php",
            'eloquent-repository.stub',
            [
                '{{ namespace }}' => Namespaces::app()."\\{$context}\\Infrastructure\\Persistence",
                '{{ class }}' => $implementation,
                '{{ interface_fqcn }}' => $interfaceFqcn,
                '{{ interface }}' => "{$aggregate}Repository",
                '{{ aggregate_namespace }}' => Namespaces::app()."\\{$context}\\Domain\\{$aggregate}",
                '{{ aggregate }}' => $aggregate,
                '{{ id_class }}' => "{$aggregate}Id",
                '{{ model }}' => $model,
            ],
        );

        // ServiceProvider (bind interface → implementação).
        $providerDir = app_path("{$context}/Infrastructure/Providers");
        $this->ensureDirectory($providerDir);
        $providerPath = "{$providerDir}/{$provider}.php";

        $written = $this->writeStub(
            $providerPath,
            'service-provider.stub',
            [
                '{{ namespace }}' => Namespaces::app()."\\{$context}\\Infrastructure\\Providers",
                '{{ class }}' => $provider,
                '{{ interface_fqcn }}' => $interfaceFqcn,
                '{{ interface }}' => "{$aggregate}Repository",
                '{{ implementation_fqcn }}' => $implementationFqcn,
                '{{ implementation }}' => $implementation,
            ],
        );

        if ($written) {
            $this->newLine();
            $this->components->info("{$provider} criado — será registrado automaticamente pelo ModuleServiceProvider.");
        } else {
            // Provider já existia: não sobrescrevemos para não perder outros binds.
            $this->newLine();
            $this->components->warn("{$provider} já existe. Adicione o bind manualmente em register():");
            $this->line("    \$this->app->bind(\\{$interfaceFqcn}::class, \\{$implementationFqcn}::class);");
        }
    }

    /**
     * Resolve um argumento para StudlyCase, perguntando quando não informado.
     */
    private function resolveStudly(?string $value, string $question): string
    {
        if ($value === null || $value === '') {
            $value = (string) $this->ask($question);
        }

        return Str::studly(trim($value));
    }

    private function ensureDirectory(string $directory): void
    {
        if (! is_dir($directory)) {
            mkdir($directory, 0755, recursive: true);
        }
    }

    /**
     * Escreve um arquivo a partir de um stub. Pula (com aviso) quando já existe
     * e `--force` não foi usado.
     *
     * @param  array<string, string>  $replacements
     * @return bool true se o arquivo foi escrito; false se foi pulado.
     */
    private function writeStub(string $path, string $stub, array $replacements): bool
    {
        $relative = $this->relativePath($path);

        if (file_exists($path) && ! $this->option('force')) {
            $this->components->twoColumnDetail($relative, '<fg=yellow>já existe (use --force)</>');

            return false;
        }

        $content = Stubs::load($stub);
        $content = str_replace(array_keys($replacements), array_values($replacements), $content);

        file_put_contents($path, $content);
        $this->components->task($relative, fn () => true);

        return true;
    }

    /**
     * Converte um caminho absoluto em caminho relativo à raiz do projeto.
     */
    private function relativePath(string $path): string
    {
        $base = base_path().DIRECTORY_SEPARATOR;

        return str_replace('\\', '/', str_replace($base, '', $path));
    }
}
