<?php

declare(strict_types=1);

/**
 * Configuracao do tooling DDD (hugo0vaz/ddd-tooling).
 *
 * - `kernel_namespace`: namespace do SharedKernel da aplicacao consumidora
 *   (para onde os stubs apontam `use ...DomainEvent`, `RecordsDomainEvents`
 *   etc.). Default `App\SharedKernel`.
 * - `kernel_path`: path fisico do SharedKernel (usado pela opcao `--shared`
 *   de `ddd:value-object`). Default `app_path('SharedKernel')`.
 * - `schemas_path`: diretorio dos schemas JSON de contrato (consumido pelo
 *   `SchemaRepository` publicado pela tag `ddd-tooling-contracts`).
 *   Default `base_path('contracts/schemas')`.
 * - `contracts_namespace`: namespace do subsystem de contratos
 *   (SchemaRepository, SchemaValidator, etc.). Default
 *   `{kernel_namespace}\Infrastructure\Contracts`.
 * - `contracts_path`: path fisico do subsystem de contratos
 *   (para onde `ddd:publish-contracts` copia os arquivos). Default
 *   `{kernel_path}/Infrastructure/Contracts`.
 */
return [
    'kernel_namespace' => 'App\\SharedKernel',

    'kernel_path' => app_path('SharedKernel'),

    'schemas_path' => base_path('contracts/schemas'),

    'contracts_namespace' => null,

    'contracts_path' => null,
];
