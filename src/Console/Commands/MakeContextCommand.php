<?php

declare(strict_types=1);

namespace Hugo0Vaz\DddTooling\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Gera o scaffolding de um bounded context inteiro.
 *
 * Segue a estrutura "contexto na raiz" da seção 7.2 do docs/ddd.md: cria as
 * pastas convencionais das quatro camadas em `app/<Contexto>/` — sem gerar
 * artefatos (agregados, value objects, eventos, controllers etc.). Esses são
 * responsabilidade de geradores específicos (ex.: `ddd:aggregate`,
 * `ddd:value-object`, `ddd:event`, `ddd:repository`).
 *
 * O SharedKernel não é tocado por este comando.
 */
final class MakeContextCommand extends Command
{
    /**
     * Pastas convencionais criadas dentro de `app/<Contexto>/`.
     *
     * Cada caminho recebe um `.gitkeep` para ser versionado no git.
     *
     * @var list<string>
     */
    private const SUBDIRECTORIES = [
        'Domain',
        'Application',
        'Infrastructure/Persistence',
        'Infrastructure/Providers',
        'Http/Controllers',
        'Http/Requests',
        'Http/Resources',
    ];

    protected $signature = 'ddd:context
                            {context : Nome do bounded context (ex.: Sales)}';

    protected $description = 'Cria o scaffolding das camadas de um bounded context';

    public function handle(): int
    {
        $context = $this->normalizeContext($this->argument('context'));

        if ($context === '') {
            $this->components->error('O nome do contexto é inválido.');

            return self::FAILURE;
        }

        $contextPath = app_path($context);

        $this->components->info("Gerando scaffolding do contexto: {$context}");

        foreach (self::SUBDIRECTORIES as $subdirectory) {
            $this->createDirectory("{$contextPath}/{$subdirectory}");
        }

        $this->newLine();
        $this->components->info("Contexto '{$context}' pronto em app/{$context}.");

        return self::SUCCESS;
    }

    /**
     * Normaliza o nome do contexto para StudlyCase (ex.: "sales" -> "Sales").
     */
    private function normalizeContext(string $context): string
    {
        return Str::studly(trim($context));
    }

    /**
     * Cria a pasta (se não existir) e um `.gitkeep` para versioná-la no git.
     *
     * Operação idempotente: pastas já existentes são preservadas.
     */
    private function createDirectory(string $path): void
    {
        $relative = $this->relativePath($path);

        if (! is_dir($path)) {
            mkdir($path, 0755, recursive: true);
            $this->components->task("Pasta {$relative}", fn () => true);
        } else {
            $this->components->twoColumnDetail("Pasta {$relative}", '<fg=yellow>já existe</>');
        }

        $gitkeep = "{$path}/.gitkeep";

        if (! file_exists($gitkeep)) {
            file_put_contents($gitkeep, '');
        }
    }

    /**
     * Converte um caminho absoluto em caminho relativo à raiz do projeto.
     */
    private function relativePath(string $path): string
    {
        $base = base_path().DIRECTORY_SEPARATOR;
        $normalized = str_replace('\\', '/', str_replace($base, '', $path));

        return str_replace('\\', '/', $normalized);
    }
}
