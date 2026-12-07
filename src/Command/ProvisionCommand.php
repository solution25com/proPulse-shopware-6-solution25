<?php declare(strict_types=1);

namespace solu1\StatHubs\Command;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Shopware\Core\Framework\Context;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use solu1\StatHubs\Service\IntegrationProvisioner;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'stathubs:provision',
    description: 'Creates the StatHubs account for this shop. Only for shops created by the StatHubs platform.',
)]
class ProvisionCommand extends Command
{
    private const DEFAULT_API_URL = 'https://backend.live.stathubs.com/api/v1';

    public function __construct(
        private readonly IntegrationProvisioner $provisioner,
        private readonly SystemConfigService $systemConfig,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('token', null, InputOption::VALUE_REQUIRED, 'Platform provisioning token (or set STATHUBS_PROVISION_TOKEN)')
            ->addOption('api-url', null, InputOption::VALUE_REQUIRED, 'StatHubs API base URL (or set STATHUBS_API_URL)')
            ->addOption('language', null, InputOption::VALUE_REQUIRED, 'Account language: en, us or de');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $token = $this->option($input, 'token', 'STATHUBS_PROVISION_TOKEN');
        if ($token === '') {
            $output->writeln('<error>Missing provisioning token. Pass --token or set STATHUBS_PROVISION_TOKEN.</error>');

            return self::FAILURE;
        }

        $this->provisioner->ensure(Context::createCLIContext());

        $ownerEmail = strtolower(trim($this->systemConfig->getString('core.basicInformation.email')));
        if ($ownerEmail === '' || $ownerEmail === 'donotreply@localhost' || filter_var($ownerEmail, \FILTER_VALIDATE_EMAIL) === false) {
            $output->writeln('<error>Shopware has no shop owner email. Set it under Settings, Shop, Basic information.</error>');

            return self::FAILURE;
        }

        $payload = [
            'token' => $token,
            'shop_url' => $this->systemConfig->getString(IntegrationProvisioner::SHOP_URL),
            'shop_name' => $this->systemConfig->getString('core.basicInformation.shopName'),
            'email' => $ownerEmail,
            'access_key' => $this->systemConfig->getString(IntegrationProvisioner::ACCESS_KEY),
            'secret_key' => $this->systemConfig->getString(IntegrationProvisioner::SECRET_KEY),
        ];
        $language = (string) $input->getOption('language');
        if ($language !== '') {
            $payload['language'] = $language;
        }

        if ($payload['shop_url'] === '') {
            $output->writeln('<error>APP_URL is not set, so the shop URL is unknown.</error>');

            return self::FAILURE;
        }

        $apiUrl = rtrim($this->option($input, 'api-url', 'STATHUBS_API_URL') ?: self::DEFAULT_API_URL, '/');

        try {
            $response = (new Client(['timeout' => 60, 'http_errors' => false]))
                ->post($apiUrl . '/shopware/provision', [
                    'json' => $payload,
                    'headers' => ['Accept' => 'application/json'],
                ]);
        } catch (GuzzleException $e) {
            $output->writeln(\sprintf('<error>Could not reach StatHubs at %s: %s</error>', $apiUrl, $e->getMessage()));

            return self::FAILURE;
        }

        $body = json_decode((string) $response->getBody(), true);
        $account = \is_array($body) ? ($body['account'] ?? null) : null;

        if ($response->getStatusCode() !== 200 || !\is_array($account) || !isset($account['email'], $account['password'])) {
            $code = \is_array($body) ? (string) ($body['error_code'] ?? '') : '';
            $message = \is_array($body) ? (string) ($body['message'] ?? '') : '';
            $output->writeln(\sprintf(
                '<error>StatHubs provisioning failed (HTTP %d) %s %s</error>',
                $response->getStatusCode(),
                $code,
                $message
            ));

            return self::FAILURE;
        }

        $this->systemConfig->set(IntegrationProvisioner::MANAGED_SHOP, true);
        $this->systemConfig->set(IntegrationProvisioner::ACCOUNT_EMAIL, (string) $account['email']);
        $this->systemConfig->set(IntegrationProvisioner::ACCOUNT_PASSWORD, (string) $account['password']);
        $this->systemConfig->set(IntegrationProvisioner::API_URL, $apiUrl);

        $output->writeln(\sprintf('<info>StatHubs account ready: %s</info>', $account['email']));

        return self::SUCCESS;
    }

    private function option(InputInterface $input, string $name, string $envName): string
    {
        $value = $input->getOption($name);
        if (\is_string($value) && $value !== '') {
            return $value;
        }

        $env = $_SERVER[$envName] ?? $_ENV[$envName] ?? getenv($envName);

        return \is_string($env) ? $env : '';
    }
}
