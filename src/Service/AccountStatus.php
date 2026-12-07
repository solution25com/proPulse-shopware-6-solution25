<?php declare(strict_types=1);

namespace solu1\StatHubs\Service;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Shopware\Core\System\SystemConfig\SystemConfigService;

class AccountStatus
{
    public function __construct(private readonly SystemConfigService $systemConfig)
    {
    }

    /**
     * Credentials to show on the plugin page. Asks StatHubs whether the provisioned user
     * still exists and forgets only that account. The shop URL, access key and secret stay.
     *
     * @return array{managed: bool, email: string, password: string}
     */
    public function current(): array
    {
        $email = $this->systemConfig->getString(IntegrationProvisioner::ACCOUNT_EMAIL);
        $password = $this->systemConfig->getString(IntegrationProvisioner::ACCOUNT_PASSWORD);
        $shown = [
            'managed' => $this->systemConfig->getBool(IntegrationProvisioner::MANAGED_SHOP) && $email !== '',
            'email' => $email,
            'password' => $password,
        ];

        if (!$shown['managed']) {
            return ['managed' => false, 'email' => '', 'password' => ''];
        }

        $apiUrl = $this->apiUrl();
        $shopUrl = $this->systemConfig->getString(IntegrationProvisioner::SHOP_URL);
        $accessKey = $this->systemConfig->getString(IntegrationProvisioner::ACCESS_KEY);
        $secretKey = $this->systemConfig->getString(IntegrationProvisioner::SECRET_KEY);
        if ($apiUrl === '' || $shopUrl === '' || $accessKey === '' || $secretKey === '') {
            return $shown;
        }

        try {
            $response = (new Client(['timeout' => 5, 'http_errors' => false]))
                ->post($apiUrl . '/shopware/account', [
                    'json' => [
                        'shop_url' => $shopUrl,
                        'email' => $email,
                        'access_key' => $accessKey,
                        'secret_key' => $secretKey,
                    ],
                    'headers' => ['Accept' => 'application/json'],
                ]);
        } catch (GuzzleException) {
            return $shown;
        }

        if ($response->getStatusCode() !== 200) {
            return $shown;
        }

        $body = json_decode((string) $response->getBody(), true);
        $status = \is_array($body) ? ($body['status'] ?? null) : null;
        if ($status !== 'missing') {
            return $shown;
        }

        $this->systemConfig->delete(IntegrationProvisioner::MANAGED_SHOP);
        $this->systemConfig->delete(IntegrationProvisioner::ACCOUNT_EMAIL);
        $this->systemConfig->delete(IntegrationProvisioner::ACCOUNT_PASSWORD);
        $this->systemConfig->delete(IntegrationProvisioner::API_URL);

        return ['managed' => false, 'email' => '', 'password' => ''];
    }

    private function apiUrl(): string
    {
        $stored = rtrim($this->systemConfig->getString(IntegrationProvisioner::API_URL), '/');
        if ($stored !== '') {
            return $stored;
        }

        $env = $_SERVER['STATHUBS_API_URL'] ?? $_ENV['STATHUBS_API_URL'] ?? getenv('STATHUBS_API_URL');

        return \is_string($env) ? rtrim($env, '/') : '';
    }
}
