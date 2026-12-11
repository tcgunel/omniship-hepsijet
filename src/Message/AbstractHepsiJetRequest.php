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
     * Headers HepsiJet requires on every integration call, the token request
     * included. The documentation's table spells the client header X-ClientId
     * and its cURL samples X-Client-Id, so both are sent.
     *
     * @return array<string, string>
     */
    protected function integrationHeaders(): array
    {
        return [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'X-Origin' => 'integration',
            'X-ClientId' => 'hj-integration',
            'X-Client-Id' => 'hj-integration',
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public function sendData(array $data): ResponseInterface
    {
        $token = $this->fetchAuthToken();

        $method = $this->getHttpMethod();

        $response = $this->sendHttpRequest(
            method: $method,
            url: $this->getBaseUrl() . '/' . $this->getEndpoint(),
            headers: ['X-Auth-Token' => $token] + $this->integrationHeaders(),
            body: $method === 'GET' ? null : json_encode($data === [] ? new \stdClass() : $data, JSON_THROW_ON_ERROR),
        );

        return $this->response = $this->createResponse($this->decode((string) $response->getBody()));
    }

    /**
     * @param array<string, mixed> $data
     */
    abstract protected function createResponse(array $data): ResponseInterface;

    /**
     * POST /auth/token with the credentials as JSON (the documented flow; the
     * old GET /auth/getToken with Basic auth is refused on production). The
     * token lives 60 minutes; one is fetched per call.
     */
    protected function fetchAuthToken(): string
    {
        $response = $this->sendHttpRequest(
            method: 'POST',
            url: $this->getBaseUrl() . '/auth/token',
            headers: $this->integrationHeaders(),
            body: json_encode([
                'username' => $this->getUsername(),
                'password' => $this->getPassword(),
            ], JSON_THROW_ON_ERROR),
        );

        $decoded = $this->decode((string) $response->getBody());

        $token = $decoded['data']['token'] ?? null;

        if (($decoded['status'] ?? null) !== 'OK' || !is_string($token) || $token === '') {
            $message = $decoded['message'] ?? 'Authentication failed';
            throw new HttpException('HepsiJet authentication failed: ' . (is_string($message) ? $message : 'Authentication failed'));
        }

        return $token;
    }

    /**
     * A non-JSON answer ("404 page not found", a gateway page) becomes a
     * FAIL with that text instead of a JsonException.
     *
     * @return array<string, mixed>
     */
    private function decode(string $body): array
    {
        $decoded = json_decode($body, true);

        if (is_array($decoded)) {
            /** @var array<string, mixed> $decoded */
            return $decoded;
        }

        return ['status' => 'FAIL', 'message' => trim(mb_substr($body, 0, 200)) ?: 'Empty response'];
    }
}
