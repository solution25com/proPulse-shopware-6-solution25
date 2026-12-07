<?php declare(strict_types=1);

namespace solu1\StatHubs;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\Plugin;
use Shopware\Core\Framework\Plugin\Context\ActivateContext;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;
use Shopware\Core\Framework\Plugin\Context\UpdateContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use solu1\StatHubs\Service\IntegrationProvisioner;

class solu1StatHubs extends Plugin
{
    public function activate(ActivateContext $activateContext): void
    {
        $this->provisioner()->ensure($activateContext->getContext());
    }

    public function update(UpdateContext $updateContext): void
    {
        $this->provisioner()->ensure($updateContext->getContext());
    }

    public function uninstall(UninstallContext $uninstallContext): void
    {
        if ($uninstallContext->keepUserData()) {
            return;
        }

        $this->provisioner()->remove($uninstallContext->getContext());
    }

    private function provisioner(): IntegrationProvisioner
    {
        if ($this->container->has(IntegrationProvisioner::class)) {
            $provisioner = $this->container->get(IntegrationProvisioner::class);
            \assert($provisioner instanceof IntegrationProvisioner);

            return $provisioner;
        }

        // Uninstall runs after the plugin is deactivated, so its own service is no longer registered.
        /** @var EntityRepository<\Shopware\Core\System\Integration\IntegrationCollection> $integrationRepository */
        $integrationRepository = $this->container->get('integration.repository');
        /** @var EntityRepository<\Shopware\Core\Framework\Api\Acl\Role\AclRoleCollection> $aclRoleRepository */
        $aclRoleRepository = $this->container->get('acl_role.repository');
        $systemConfig = $this->container->get(SystemConfigService::class);
        \assert($systemConfig instanceof SystemConfigService);
        $connection = $this->container->get(Connection::class);
        \assert($connection instanceof Connection);

        return new IntegrationProvisioner(
            $integrationRepository,
            $aclRoleRepository,
            $systemConfig,
            $connection,
            $this->shopUrl(),
        );
    }

    private function shopUrl(): string
    {
        $url = $_SERVER['APP_URL'] ?? $_ENV['APP_URL'] ?? '';

        return \is_string($url) ? $url : '';
    }
}
