<?php declare(strict_types=1);

namespace solu1\StatHubs\Service;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Api\Util\AccessKeyHelper;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\Integration\IntegrationEntity;
use Shopware\Core\System\SystemConfig\SystemConfigService;

class IntegrationProvisioner
{
    public const SHOP_URL = 'solu1StatHubs.config.shopUrl';
    public const ACCESS_KEY = 'solu1StatHubs.config.accessKey';
    public const SECRET_KEY = 'solu1StatHubs.config.secretKey';
    public const INTEGRATION_ID = 'solu1StatHubs.config.integrationId';
    public const ROLE_ID = 'solu1StatHubs.config.roleId';
    public const MANAGED_SHOP = 'solu1StatHubs.config.managedShop';
    public const ACCOUNT_EMAIL = 'solu1StatHubs.config.accountEmail';
    public const ACCOUNT_PASSWORD = 'solu1StatHubs.config.accountPassword';
    public const API_URL = 'solu1StatHubs.config.apiUrl';

    private const DISPLAY_NAME = 'proPulse';
    private const ROLE_DESCRIPTION = 'View access used by proPulse.';

    /**
     * @var list<string>
     */
    private const PRIVILEGES = [
        'order:read',
        'order_delivery:read',
        'order_transaction:read',
        'payment_method:read',
        'state_machine:read',
        'state_machine_state:read',
        'currency:read',
        'customer:read',
        'customer_group:read',
        'order_customer:read',
    ];

    /**
     * @param EntityRepository<\Shopware\Core\System\Integration\IntegrationCollection> $integrationRepository
     * @param EntityRepository<\Shopware\Core\Framework\Api\Acl\Role\AclRoleCollection> $aclRoleRepository
     */
    public function __construct(
        private readonly EntityRepository $integrationRepository,
        private readonly EntityRepository $aclRoleRepository,
        private readonly SystemConfigService $systemConfig,
        private readonly Connection $connection,
        private readonly string $shopUrl,
    ) {
    }

    public function ensure(Context $context): void
    {
        $integrationId = $this->configured(self::INTEGRATION_ID);
        $roleId = $this->configured(self::ROLE_ID);
        $accessKey = $this->configured(self::ACCESS_KEY);
        $secret = $this->configured(self::SECRET_KEY);

        $context->scope(Context::SYSTEM_SCOPE, function (Context $scoped) use (&$integrationId, &$roleId, &$accessKey, &$secret): void {
            $this->removeLegacyIntegration($scoped);
            $roleId = $this->ensureRole($roleId, $scoped);

            if ($integrationId !== '' && $this->integrationExists($integrationId, $scoped)) {
                $this->integrationRepository->update([[
                    'id' => $integrationId,
                    'label' => self::DISPLAY_NAME,
                ]], $scoped);
                $this->assignRole($integrationId, $roleId, $scoped);
                $accessKey = $this->accessKey($integrationId, $accessKey, $scoped);
                if ($secret === '') {
                    $secret = AccessKeyHelper::generateSecretAccessKey();
                    $this->integrationRepository->update([[
                        'id' => $integrationId,
                        'secretAccessKey' => $secret,
                    ]], $scoped);
                }

                return;
            }

            $integrationId = Uuid::randomHex();
            $accessKey = AccessKeyHelper::generateAccessKey('integration');
            $secret = AccessKeyHelper::generateSecretAccessKey();
            $this->integrationRepository->create([[
                'id' => $integrationId,
                'label' => self::DISPLAY_NAME,
                'accessKey' => $accessKey,
                'secretAccessKey' => $secret,
                'aclRoles' => [
                    ['id' => $roleId],
                ],
            ]], $scoped);
        });

        $this->systemConfig->set(self::ACCESS_KEY, $accessKey);
        $this->systemConfig->set(self::SECRET_KEY, $secret);
        $this->systemConfig->set(self::INTEGRATION_ID, $integrationId);
        $this->systemConfig->set(self::ROLE_ID, $roleId);
        $this->syncShopUrl();
    }

    public function syncShopUrl(): void
    {
        $shopUrl = rtrim(trim($this->shopUrl), '/');
        if ($shopUrl === '' || $this->configured(self::SHOP_URL) === $shopUrl) {
            return;
        }

        $this->systemConfig->set(self::SHOP_URL, $shopUrl);
    }

    public function remove(Context $context): void
    {
        $integrationId = $this->configured(self::INTEGRATION_ID);
        $roleId = $this->configured(self::ROLE_ID);

        $context->scope(Context::SYSTEM_SCOPE, function (Context $scoped) use ($integrationId, $roleId): void {
            if ($integrationId !== '' && $this->integrationExists($integrationId, $scoped)) {
                $this->integrationRepository->delete([['id' => $integrationId]], $scoped);
            }
            if ($roleId !== '' && $this->roleExists($roleId, $scoped)) {
                $this->aclRoleRepository->delete([['id' => $roleId]], $scoped);
            }
        });

        $this->connection->executeStatement(
            'DELETE FROM system_config WHERE configuration_key LIKE :prefix',
            ['prefix' => 'solu1StatHubs.config.%']
        );
    }

    private function removeLegacyIntegration(Context $context): void
    {
        $criteria = (new Criteria())
            ->addFilter(new EqualsFilter('customFields.app_access_key_installed', true));

        $ids = $this->integrationRepository->searchIds($criteria, $context)->getIds();
        if ($ids === []) {
            return;
        }

        $this->integrationRepository->delete(array_map(
            static fn (string $id): array => ['id' => $id],
            $ids
        ), $context);
    }

    private function ensureRole(string $roleId, Context $context): string
    {
        if ($roleId !== '' && $this->roleExists($roleId, $context)) {
            $this->aclRoleRepository->update([[
                'id' => $roleId,
                'name' => self::DISPLAY_NAME,
                'description' => self::ROLE_DESCRIPTION,
                'privileges' => self::PRIVILEGES,
            ]], $context);

            return $roleId;
        }

        $roleId = Uuid::randomHex();
        $this->aclRoleRepository->create([[
            'id' => $roleId,
            'name' => self::DISPLAY_NAME,
            'description' => self::ROLE_DESCRIPTION,
            'privileges' => self::PRIVILEGES,
        ]], $context);

        return $roleId;
    }

    private function assignRole(string $integrationId, string $roleId, Context $context): void
    {
        $criteria = new Criteria([$integrationId]);
        $criteria->addAssociation('aclRoles');
        $integration = $this->integrationRepository->search($criteria, $context)->getEntities()->get($integrationId);
        if (!$integration instanceof IntegrationEntity) {
            return;
        }

        foreach ($integration->getAclRoles() ?? [] as $role) {
            if ($role->getId() === $roleId) {
                return;
            }
        }

        $this->integrationRepository->update([[
            'id' => $integrationId,
            'aclRoles' => [
                ['id' => $roleId],
            ],
        ]], $context);
    }

    private function accessKey(string $integrationId, string $configured, Context $context): string
    {
        if ($configured !== '') {
            return $configured;
        }

        $integration = $this->integrationRepository->search(new Criteria([$integrationId]), $context)->getEntities()->get($integrationId);

        return $integration instanceof IntegrationEntity ? $integration->getAccessKey() : '';
    }

    private function integrationExists(string $id, Context $context): bool
    {
        return Uuid::isValid($id)
            && $this->integrationRepository->search(new Criteria([$id]), $context)->getEntities()->has($id);
    }

    private function roleExists(string $id, Context $context): bool
    {
        return Uuid::isValid($id)
            && $this->aclRoleRepository->search(new Criteria([$id]), $context)->getEntities()->has($id);
    }

    private function configured(string $key): string
    {
        $value = $this->systemConfig->get($key);
        if (\is_string($value) && $value !== '') {
            return $value;
        }

        // Shopware hides a deactivated plugin's config, which is the state during uninstall.
        $raw = $this->connection->fetchOne(
            'SELECT configuration_value FROM system_config WHERE configuration_key = :key AND sales_channel_id IS NULL',
            ['key' => $key]
        );
        if (!\is_string($raw) || $raw === '') {
            return '';
        }

        $decoded = json_decode($raw, true);
        $stored = \is_array($decoded) ? ($decoded['_value'] ?? null) : null;

        return \is_string($stored) ? $stored : '';
    }
}
