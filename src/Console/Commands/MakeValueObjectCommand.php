<?php

declare(strict_types=1);

namespace Hugo0Vaz\DddTooling\Console\Commands;

use Hugo0Vaz\DddTooling\Support\Namespaces;
use Hugo0Vaz\DddTooling\Support\Stubs;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Gera o esqueleto idiomático de um Value Object.
 *
 * O VO é imutável: construtor privado, factory estática `fromString()`,
 * `equals()` e validação de invariante no construtor (estilo da seção 8 do
 * docs/ddd.md). O conteúdo concreto fica a cargo de quem edita depois.
 *
 * Destino (resolvido por opções ou interativamente quando faltar):
 *  - SharedKernel:        app/SharedKernel/Domain/<Nome>.php
 *  - Contexto:            app/<Contexto>/Domain/<Nome>.php
 *  - Dentro de agregado:  app/<Contexto>/Domain/<Agregado>/<Nome>.php
 */
final class MakeValueObjectCommand extends Command
{
    protected $signature = 'ddd:value-object
                            {name? : Nome do Value Object (ex.: Email, Cpf)}
                            {--context= : Bounded context onde o VO vive (ex.: Sales)}
                            {--aggregate= : Agregado dentro do contexto (opcional)}
                            {--shared : Coloca o VO no SharedKernel (compartilhado entre contextos)}
                            {--force : Sobrescreve o arquivo se já existir}';

    protected $description = 'Cria o esqueleto idiomático de um Value Object';

    public function handle(): int
    {
        $location = $this->resolveLocation();

        if ($location === null) {
            return self::FAILURE;
        }

        [$namespace, $directory] = $location;

        $name = $this->resolveName();

        if ($name === '') {
            $this->components->error('O nome do Value Object é inválido.');

            return self::FAILURE;
        }

        $path = $directory.DIRECTORY_SEPARATOR.$name.'.php';
        $relative = $this->relativePath($path);

        if (file_exists($path) && ! $this->option('force')) {
            $this->components->error("Já existe: {$relative} (use --force para sobrescrever).");

            return self::FAILURE;
        }

        if (! is_dir($directory)) {
            mkdir($directory, 0755, recursive: true);
        }

        file_put_contents($path, $this->buildClass($namespace, $name));

        $this->components->info("Value Object criado: {$relative}");

        return self::SUCCESS;
    }

    /**
     * Resolve o namespace e o diretório de destino do Value Object.
     *
     * @return array{0: string, 1: string}|null Par [namespace, diretório] ou null em caso de erro.
     */
    private function resolveLocation(): ?array
    {
        $shared = (bool) $this->option('shared');
        $context = (string) ($this->option('context') ?? '');

        // Sem --shared e sem --context: pergunta onde o VO vive.
        if (! $shared && $context === '') {
            $shared = $this->choice(
                'Onde fica o Value Object?',
                ['Contexto', 'SharedKernel'],
                'Contexto',
            ) === 'SharedKernel';
        }

        if ($shared) {
            return [Namespaces::kernel().'\\Domain', Namespaces::kernelPath().'/Domain'];
        }

        if ($context === '') {
            $context = (string) $this->ask('Qual o bounded context? (ex.: Sales)');
        }

        $context = Str::studly(trim($context));

        if ($context === '') {
            $this->components->error('O nome do contexto é inválido.');

            return null;
        }

        $aggregate = $this->option('aggregate');

        if ($aggregate === null) {
            $aggregate = $this->ask('Qual o agregado? (deixe em branco para o domínio do contexto)');
        }

        $aggregate = Str::studly(trim((string) $aggregate));

        $namespace = Namespaces::app()."\\{$context}\\Domain";
        $relative = "{$context}/Domain";

        if ($aggregate !== '') {
            $namespace .= "\\{$aggregate}";
            $relative .= "/{$aggregate}";
        }

        return [$namespace, app_path($relative)];
    }

    /**
     * Resolve o nome do Value Object, perguntando quando não informado.
     */
    private function resolveName(): string
    {
        $name = $this->argument('name');

        if ($name === null || $name === '') {
            $name = $this->ask('Qual o nome do Value Object? (ex.: Email)');
        }

        return Str::studly(trim((string) $name));
    }

    /**
     * Monta o conteúdo da classe a partir do stub.
     */
    private function buildClass(string $namespace, string $class): string
    {
        $stub = Stubs::load('value-object.stub');

        return str_replace(
            ['{{ namespace }}', '{{ class }}'],
            [$namespace, $class],
            $stub,
        );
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
