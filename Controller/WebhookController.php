<?php

declare(strict_types=1);

namespace MauticPlugin\MauticBulkoBundle\Controller;

use Mautic\CoreBundle\Helper\CoreParametersHelper;
use Mautic\EmailBundle\Model\TransportCallback;
use MauticPlugin\MauticBulkoBundle\Webhook\EventMapper;
use MauticPlugin\MauticBulkoBundle\Webhook\SignatureVerifier;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Receives signed Bulko webhooks (https://bulko.io/en/webhooks/) and marks the contact "do not contact" in Mautic
 * for hard bounces, spam complaints and unsubscribes.
 *
 * Endpoint: POST https://YOUR-MAUTIC/bulko/webhook
 * Secret:   'bulko_webhook_secret' in config/local.php, or the BULKO_WEBHOOK_SECRET environment variable.
 */
final class WebhookController
{
    public function __construct(
        private CoreParametersHelper $parameters,
        private TransportCallback $transportCallback,
    ) {
    }

    public function receiveAction(Request $request): Response
    {
        $secret = $this->parameters->get('bulko_webhook_secret');
        if (!\is_string($secret) || '' === $secret) {
            $secret = getenv('BULKO_WEBHOOK_SECRET') ?: '';
        }
        if ('' === $secret) {
            return new Response('Bulko webhook secret is not configured.', Response::HTTP_SERVICE_UNAVAILABLE);
        }

        $body = $request->getContent();
        if (!SignatureVerifier::verify((string) $request->headers->get('Bulko-Signature', ''), $body, $secret)) {
            return new Response('Invalid signature.', Response::HTTP_UNAUTHORIZED);
        }

        $event = json_decode($body, true);
        if (!\is_array($event)) {
            return new Response('Invalid JSON.', Response::HTTP_BAD_REQUEST);
        }

        $action = EventMapper::map($event);
        if (null !== $action) {
            $this->transportCallback->addFailureByAddress($action['email'], $action['comment'], $action['reason']);
        }

        // Any 2xx tells Bulko the event is handled (ignored event types included), so it is not retried.
        return new Response('', Response::HTTP_NO_CONTENT);
    }
}
