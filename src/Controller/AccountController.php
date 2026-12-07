<?php declare(strict_types=1);

namespace solu1\StatHubs\Controller;

use Shopware\Core\Framework\Routing\ApiRouteScope;
use Shopware\Core\PlatformRequest;
use solu1\StatHubs\Service\AccountStatus;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route(defaults: [PlatformRequest::ATTRIBUTE_ROUTE_SCOPE => [ApiRouteScope::ID]])]
class AccountController
{
    public function __construct(private readonly AccountStatus $accountStatus)
    {
    }

    #[Route(path: '/api/_action/solu1-stathubs/account', name: 'api.action.solu1_stathubs.account', methods: ['GET'])]
    public function status(): JsonResponse
    {
        return new JsonResponse($this->accountStatus->current());
    }
}
