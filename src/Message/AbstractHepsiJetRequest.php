<?php

declare(strict_types=1);

namespace Omniship\HepsiJet\Message;

use Omniship\Common\Exception\HttpException;
use Omniship\Common\Message\AbstractHttpRequest;
use Omniship\Common\Message\ResponseInterface;

abstract class AbstractHepsiJetRequest extends AbstractHttpRequest
{
    abstract protected function getEndpoint(): string;

    abstract protected function getHttpMethod(): string;

    public function getUsername(): string
    {
        return (string) $this->getParameter('username');
    }

    public function setUsername(string $username): static
    {
        return $this->setParameter('username', $username);
    }

    public function getPassword(): string
    {
        return (string) $this->getParameter('password');
    }

    public function setPassword(string $password): static
    {
        return $this->setParameter('password', $password);
    }

    public function getCompanyName(): string
    {
        return (string) $this->getParameter('companyName');
    }

    public function setCompanyName(string $companyName): static
    {
        return $this->setParameter('companyName', $companyName);
    }

    public function getAbbreviationCode(): string
    {
        return (string) $this->getParameter('abbreviationCode');
    }

    public function setAbbreviationCode(string $abbreviationCode): static
    {
        return $this->setParameter('abbreviationCode', $abbreviationCode);
    }

    public function getCompanyAddressId(): string
    {
        return (string) $this->getParameter('companyAddressId');
    }

    public function setCompanyAddressId(string $companyAddressId): static
    {
        return $this->setParameter('companyAddressId', $companyAddressId);
    }

    public function getCurrentXDockCode(): string
    {
        return (string) $this->getParameter('currentXDockCode');
    }

    public function setCurrentXDockCode(string $currentXDockCode): static
    {
        return $this->setParameter('currentXDockCode', $currentXDockCode);
    }

    protected function getBaseUrl(): string
    {
        return $this->getTestMode()
            ? 'https://integration-apitest.hepsijet.com'
            : 'https://integration.hepsijet.com';
    }

    /**
     * @param array<string, mixed> $data
     */
    public function sendData(array $data): ResponseInterface
    {
        $token = $this->fetchAuthToken();

        $url = $this->getBaseUrl() . '/' . $this->getEndpoint();
        $method = $this->getHttpMethod();

        $headers = [
            'X-Auth-Token' => $token,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];

        $body = $method === 'GET' ? null : json_encode($data, JSON_THROW_ON_ERROR);

        $response = $this->sendHttpRequest(
            method: $method,
            url: $url,
            headers: $headers,
            body: $body,
        );

        $responseBody = (string) $response->getBody();

        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($responseBody, true, 512, JSON_THROW_ON_ERROR);

        return $this->response = $this->createResponse($decoded);
    }

    /**
     * @param array<string, mixed> $data
     */
    abstract protected function createResponse(array $data): ResponseInterface;

    protected function fetchAuthToken(): string
    {
        $url = $this->getBaseUrl() . '/auth/getToken';
        $credentials = base64_encode($this->getUsername() . ':' . $this->getPassword());

        $response = $this->sendHttpRequest(
            method: 'GET',
            url: $url,
            headers: [
                'Authorization' => 'Basic ' . $credentials,
                'Accept' => 'application/json',
            ],
        );

        $body = (string) $response->getBody();

        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

        $status = $decoded['status'] ?? null;

        if ($status !== 'OK') {
            $message = $decoded['message'] ?? 'Authentication failed';
            throw new HttpException("HepsiJet authentication failed: {$message}");
        }

        /** @var array{token: string} $data */
        $data = $decoded['data'];

        return $data['token'];
    }
}
