<?php

declare(strict_types=1);

namespace Hugo0Vaz\DddTooling\Console\Commands;

use Hugo0Vaz\DddTooling\Support\Namespaces;
use Hugo0Vaz\DddTooling\Support\Stubs;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Gera um Domain Event (evento interno a um contexto).
 *
 * Cria `app/<Contexto>/Domain/<Agregado>/Events/<Evento>.php` — uma classe
 * `final readonly` que implementa o marcador DomainEvent. Com `--listener`,
 * também cria um listener em `Application/Listeners/` (auto-registrado pelo
 * type-hint do `handle()`).
 */
final class MakeDomainEventCommand extends Command
{
    protected $signature = 'ddd:domain-event
                            {context? : Bounded context (ex.: Sales)}
                            {aggregate? : Agregado (ex.: Order)}
                            {event? : Nome do evento (ex.: OrderWasPlaced)}
                            {--listener : Também cria um listener em Application/Listeners/}
                            {--force : Sobrescreve arquivos existentes}';

    protected $description = 'Cria um Domain Event (e, opcionalmente, um listener)';

    public function handle(): int
    {
        $context = $this->resolveStudly($this->argument('context'), 'Qual o bounded context? (ex.: Sales)');
        $aggregate = $this->resolveStudly($this->argument('aggregate'), 'Qual o agregado? (ex.: Order)');
        $event = $this->resolveStudly($this->argument('event'), 'Qual o nome do evento? (ex.: OrderWasPlaced)');

        if ($context === '' || $aggregate === '' || $event === '') {
            $this->components->error('Contexto, agregado e evento são obrigatórios.');

            return self::FAILURE;
        }

        $eventsNamespace = Namespaces::app()."\\{$context}\\Domain\\{$aggregate}\\Events";

        $this->components->info("Gerando domain event {$event} em {$context}/{$aggregate}");

        $this->writeStub(
            app_path("{$context}/Domain/{$aggregate}/Events/{$event}.php"),
            'domain-event.stub',
            [
                '{{ namespace }}' => $eventsNamespace,
                '{{ class }}' => $event,
            ],
        );

        if ($this->option('listener')) {
            $this->writeStub(
                app_path("{$context}/Application/Listeners/On{$event}.php"),
                'domain-listener.stub',
                [
                    '{{ namespace }}' => Namespaces::app()."\\{$context}\\Application\\Listeners",
                    '{{ class }}' => "On{$event}",
                    '{{ event }}' => $event,
                    '{{ event_fqcn }}' => "{$eventsNamespace}\\{$event}",
                ],
            );
        }

        return self::SUCCESS;
    }

    private function resolveStudly(?string $value, string $question): string
    {
        if ($value === null || $value === '') {
            $value = (string) $this->ask($question);
        }

        return Str::studly(trim($value));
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
