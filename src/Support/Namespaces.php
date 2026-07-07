<?php

declare(strict_types=1);

namespace Hugo0Vaz\DddTooling\Support;

/**
 * Resolve namespaces e paths configuráveis para os geradores DDD.
 *
 * Centraliza a leitura de `config('ddd-tooling.*')` e do namespace raiz da
 * aplicação — evita espalhar strings mágicas (`App\`, `App\SharedKernel`) pelos
 * comandos e torna o tooling reutilizável em apps com namespace customizado.
 */
final class Namespaces
{
    /**
     * Namespace raiz da aplicação (sem backslash final), lido do autoload PSR-4.
     *
     * Ex.: `App`, `Foo\Shop`.
     */
    public static function app(): string
    {
        return rtrim(app()->getNamespace(), '\\');
    }

    /**
     * Namespace do SharedKernel (sem backslash final).
     *
     * Ex.: `App\SharedKernel`.
     */
    public static function kernel(): string
    {
        return rtrim((string) config('ddd-tooling.kernel_namespace', 'App\\SharedKernel'), '\\');
    }

    /**
     * Path físico do SharedKernel (sem barra final).
     */
    public static function kernelPath(): string
    {
        return rtrim((string) (config('ddd-tooling.kernel_path') ?? app_path('SharedKernel')), DIRECTORY_SEPARATOR);
    }

    /**
     * Path físico do diretório de schemas de contrato.
     */
    public static function schemasPath(): string
    {
        return rtrim((string) (config('ddd-tooling.schemas_path') ?? base_path('contracts/schemas')), DIRECTORY_SEPARATOR);
    }
}
