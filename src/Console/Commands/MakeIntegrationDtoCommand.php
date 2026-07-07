<?php

declare(strict_types=1);

namespace Hugo0Vaz\DddTooling\Console\Commands;

use Hugo0Vaz\DddTooling\Support\Namespaces;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

/**
 * Gera um DTO PHP `readonly` derivado de um schema de contrato.
 *
 * Lê `contracts/schemas/<type>.v<N>.json` e cria, no contexto produtor, um DTO
 * com propriedades tipadas + `fromArray()`/`toArray()` — ergonomia tipada no
 * boundary. Regenere (com --force) quando o schema mudar.
 */
final class MakeIntegrationDtoCommand extends Command
{
    protected $signature = 'ddd:integration-dto
                            {context? : Bounded context (ex.: Sales)}
                            {type? : Tipo do contrato (ex.: sales.order.placed)}
                            {--schema-version=1 : Versão do schema}
                            {--force : Sobrescreve o arquivo existente}';

    protected $description = 'Gera um DTO tipado a partir de um schema de contrato';

    public function handle(): int
    {
        $context = $this->resolveStudly($this->argument('context'), 'Qual o bounded context? (ex.: Sales)');
        $type = $this->resolveType($this->argument('type'));
        $version = (int) $this->option('schema-version');

        if ($context === '' || $type === '') {
            $this->components->error('Contexto e type são obrigatórios.');

            return self::FAILURE;
        }

        $schemaRepositoryFqcn = Namespaces::kernel().'\\Infrastructure\\Contracts\\SchemaRepository';

        if (! interface_exists($schemaRepositoryFqcn) && ! class_exists($schemaRepositoryFqcn)) {
            $this->components->error("Classe {$schemaRepositoryFqcn} não encontrada. Publique o subsystem de contratos com: php artisan ddd:publish-contracts");

            return self::FAILURE;
        }

        try {
            $schemas = new $schemaRepositoryFqcn(Namespaces::schemasPath());
            $schema = $schemas->load($type, $version);
        } catch (Throwable $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $class = Str::studly(str_replace('.', ' ', $type)).'Payload';
        $namespace = Namespaces::app()."\\{$context}\\Infrastructure\\Integration";
        $path = app_path("{$context}/Infrastructure/Integration/{$class}.php");
        $relative = $this->relativePath($path);

        if (file_exists($path) && ! $this->option('force')) {
            $this->components->error("Já existe: {$relative} (use --force).");

            return self::FAILURE;
        }

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, recursive: true);
        }

        file_put_contents($path, $this->buildDto($namespace, $class, $type, $version, $schema));
        $this->components->info("DTO gerado: {$relative}");

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $schema
     */
    private function buildDto(string $namespace, string $class, string $type, int $version, array $schema): string
    {
        $fields = (array) ($schema['payload'] ?? []);
        $required = (array) ($schema['required'] ?? []);

        // Obrigatórios primeiro (sem default); opcionais depois (= null).
        $names = array_keys($fields);
        usort($names, fn ($a, $b) => (int) ! in_array($a, $required, true) <=> (int) ! in_array($b, $required, true));

        $params = [];
        $fromArgs = [];
        $toItems = [];

        foreach ($names as $name) {
            $phpType = $this->phpType((string) (((array) $fields[$name])['type'] ?? 'mixed'));

            if (in_array($name, $required, true)) {
                $params[] = "        public {$phpType} \${$name},";
                $fromArgs[] = "            {$name}: \$data['{$name}'],";
            } else {
                $nullable = $phpType === 'mixed' ? 'mixed' : "?{$phpType}";
                $params[] = "        public {$nullable} \${$name} = null,";
                $fromArgs[] = "            {$name}: \$data['{$name}'] ?? null,";
            }

            $toItems[] = "            '{$name}' => \$this->{$name},";
        }

        $constructor = $params === []
            ? '    public function __construct() {}'
            : "    public function __construct(\n".implode("\n", $params)."\n    ) {}";

        $from = $fromArgs === []
            ? '        return new self();'
            : "        return new self(\n".implode("\n", $fromArgs)."\n        );";

        $to = $toItems === []
            ? '        return [];'
            : "        return [\n".implode("\n", $toItems)."\n        ];";

        return <<<PHP
        <?php

        declare(strict_types=1);

        namespace {$namespace};

        /**
         * DTO do contrato {$type} v{$version}. Gerado a partir de
         * contracts/schemas/{$type}.v{$version}.json — regenere quando o schema mudar.
         */
        final readonly class {$class}
        {
        {$constructor}

            /**
             * @param  array<string, mixed>  \$data
             */
            public static function fromArray(array \$data): self
            {
        {$from}
            }

            /**
             * @return array<string, mixed>
             */
            public function toArray(): array
            {
        {$to}
            }
        }

        PHP;
    }

    private function phpType(string $schemaType): string
    {
        return match ($schemaType) {
            'string' => 'string',
            'integer' => 'int',
            'number' => 'float',
            'boolean' => 'bool',
            'array', 'object' => 'array',
            default => 'mixed',
        };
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

    private function relativePath(string $path): string
    {
        return str_replace('\\', '/', str_replace(base_path().DIRECTORY_SEPARATOR, '', $path));
    }
}
