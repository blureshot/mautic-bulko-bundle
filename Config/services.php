<?php

declare(strict_types=1);

use MauticPlugin\MauticBulkoBundle\Command\CheckConnectionCommand;
use MauticPlugin\MauticBulkoBundle\Controller\WebhookController;
use MauticPlugin\MauticBulkoBundle\Integration\BulkoIntegration;
use MauticPlugin\MauticBulkoBundle\Mailer\BulkoTransportFactory;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return function (ContainerConfigurator $configurator): void {
    $services = $configurator->services()
        ->defaults()
        ->autowire()
        ->autoconfigure()
        ->public();

    // Picked up by Symfony's mailer, which Mautic uses to build the transport from the mailer_dsn setting.
    $services->set(BulkoTransportFactory::class)
        ->tag('mailer.transport_factory');

    $services->set(BulkoIntegration::class);
    $services->alias('mautic.integration.bulko', BulkoIntegration::class);

    $services->set(WebhookController::class)
        ->tag('controller.service_arguments');

    $services->set(CheckConnectionCommand::class)
        ->arg('$configuredDsn', '%mautic.mailer_dsn%')
        ->tag('console.command');
};
