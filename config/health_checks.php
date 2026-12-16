<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Tmonier\SyliusB2bMcpPlugin\Audit\DbalToolCallCounter;
use Tmonier\SyliusB2bMcpPlugin\Health\ToolErrorsCheck;

/*
 * The probe of the plugin, apart from its other services: the extension loads this file only when the health plugin
 * is installed. The autoconfiguration of the health plugin gives it its tag, never tag it by hand.
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->set('tmonier_b2b_mcp.audit.tool_call_counter', DbalToolCallCounter::class)->args([service('database_connection')]);
    $services
        ->set('tmonier_b2b_mcp.health.tool_errors', ToolErrorsCheck::class)
        ->args([service('tmonier_b2b_mcp.audit.tool_call_counter'), service('clock')])
        ->autoconfigure()
    ;
};
