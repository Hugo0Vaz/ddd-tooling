<?php

declare(strict_types=1);

/**
 * Configuração do tooling DDD (hugo0vaz/ddd-tooling).
 *
 * - `kernel_namespace`: namespace do SharedKernel da aplicação consumidora
 *   (para onde os stubs apontam `use ...DomainEvent`, `RecordsDomainEvents`
 *   etc.). Default `App\SharedKernel`.
 * - `kernel_path`: path físico do SharedKernel (usado pela opção `--shared`
 *   de `ddd:value-object`). Default `app_path('SharedKernel')`.
 * - `schemas_path`: diretório dos schemas JSON de contrato (consumido pelo
 *   `SchemaRepository` publicado pela tag `ddd-tooling-contracts`).
 *   Default `base_path('contracts/schemas')`.
 */
return [
    'kernel_namespace' => 'App\\SharedKernel',

    'kernel_path' => app_path('SharedKernel'),

    'schemas_path' => base_path('contracts/schemas'),
];
