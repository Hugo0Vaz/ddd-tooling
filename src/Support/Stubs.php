<?php

declare(strict_types=1);

namespace Hugo0Vaz\DddTooling\Support;

/**
 * Resolve o caminho de um stub de geração.
 *
 * Estabelece precedência: stubs publicados na aplicação (em
 * `stubs/ddd-tooling/`) sobrepõem os padrão do pacote. Permite customizar a
 * geração sem editar o pacote — basta publicar com
 * `php artisan vendor:publish --tag=ddd-tooling-stubs` e editar a cópia.
 */
final class Stubs
{
    /**
     * Retorna o caminho absoluto do stub, priorizando a cópia publicada.
     */
    public static function path(string $name): string
    {
        $published = base_path("stubs/ddd-tooling/{$name}");

        if (file_exists($published)) {
            return $published;
        }

        return dirname(__DIR__, 2)."/stubs/{$name}";
    }

    /**
     * Carrega e devolve o conteúdo de um stub.
     */
    public static function load(string $name): string
    {
        return (string) file_get_contents(self::path($name));
    }
}
