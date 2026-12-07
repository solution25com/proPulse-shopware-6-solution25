<?php declare(strict_types=1);

namespace solu1\StatHubs\Subscriber;

use solu1\StatHubs\Service\IntegrationProvisioner;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class ShopUrlSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly IntegrationProvisioner $provisioner)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => 'onRequest',
        ];
    }

    public function onRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest() || !$event->getRequest()->isMethod('GET')) {
            return;
        }

        $request = $event->getRequest();
        if ($request->getPathInfo() !== '/api/_action/system-config') {
            return;
        }

        $domain = (string) $request->query->get('domain', '');
        if (!str_starts_with($domain, 'solu1StatHubs.config')) {
            return;
        }

        $this->provisioner->syncShopUrl();
    }
}
