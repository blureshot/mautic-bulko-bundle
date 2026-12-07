<?php

declare(strict_types=1);

namespace MauticPlugin\MauticBulkoBundle\Integration;

use Mautic\IntegrationsBundle\Integration\BasicIntegration;
use Mautic\IntegrationsBundle\Integration\Interfaces\BasicInterface;

class BulkoIntegration extends BasicIntegration implements BasicInterface
{
    public const NAME = 'Bulko';

    public function getName(): string
    {
        return self::NAME;
    }

    public function getDisplayName(): string
    {
        return 'Bulko SMTP';
    }

    public function getIcon(): string
    {
        return 'plugins/MauticBulkoBundle/Assets/img/bulko.png';
    }
}
