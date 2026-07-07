<?php

declare(strict_types=1);

namespace Hugo0Vaz\DddTooling\Console\Commands;

use Hugo0Vaz\DddTooling\Support\Namespaces;
use Hugo0Vaz\DddTooling\Support\Stubs;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Gera o esqueleto idiomático de um Aggregate Root e seu Value Object de identidade.
 *
 * Segue a seção 8 do docs/ddd.md. Cria, dentro de `app/<Contexto>/Domain/<Agregado>/`:
 *  - <Agregado>.php    — raiz do agregado (factory create(), reconstitute(),
 *                        acúmulo/liberação de eventos de domínio);
 *  - <Agregado>Id.php  — VO de identidade (generate() via UUID, fromString(), equals()).
 *
 * Não gera regras de negócio nem o repositório — esses ficam para edição manual
 * e para o gerador `ddd:repository`.
 */
final class MakeAggregateCommand extends Command
{
    protected $signature = 'ddd:aggregate
                            {context? : Bounded context (ex.: Sales)}
                            {name? : Nome do agregado (ex.: Order)}
                            {--force : Sobrescreve arquivos existentes}';

    protected $description = 'Cria o esqueleto de um Aggregate Root e seu Value Object de identidade';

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

        $name = $this->resolveStudly(
            $this->argument('name'),
            'Qual o nome do agregado? (ex.: Order)',
        );

        if ($name === '') {
            $this->components->error('O nome do agregado é inválido.');

            return self::FAILURE;
        }

        $namespace = Namespaces::app()."\\{$context}\\Domain\\{$name}";
        $directory = app_path("{$context}/Domain/{$name}");
        $idClass = "{$name}Id";

        if (! is_dir($directory)) {
            mkdir($directory, 0755, recursive: true);
        }

        $this->components->info("Gerando agregado {$name} no contexto {$context}");

        $this->writeStub(
            "{$directory}/{$name}.php",
            'aggregate.stub',
            [
                '{{ namespace }}' => $namespace,
                '{{ class }}' => $name,
                '{{ id_class }}' => $idClass,
            ],
        );

        $this->writeStub(
            "{$directory}/{$idClass}.php",
            'aggregate-id.stub',
            [
                '{{ namespace }}' => $namespace,
                '{{ class }}' => $idClass,
            ],
        );

        return self::SUCCESS;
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

    /**
     * Escreve um arquivo a partir de um stub. Pula (com aviso) quando já existe
     * e `--force` não foi usado.
     *
     * @param  array<string, string>  $replacements
     */
    private function writeStub(string $path, string $stub, array $replacements): void
    {
        $relative = $this->relativePath($path);

        if (file_exists($path) && ! $this->option('force')) {
            $this->components->twoColumnDetail($relative, '<fg=yellow>já existe (use --force)</>');

            return;
        }

        $content = Stubs::load($stub);
        $content = str_replace(array_keys($replacements), array_values($replacements), $content);
        $content = str_replace('{{ kernel_namespace }}', Namespaces::kernel(), $content);

        file_put_contents($path, $content);
        $this->components->task($relative, fn () => true);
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
