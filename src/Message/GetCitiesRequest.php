<?php

declare(strict_types=1);

namespace Omniship\HepsiJet\Message;

use Omniship\Common\Message\ResponseInterface;

/**
 * The cities HepsiJET serves (settlement/cities).
 */
class GetCitiesRequest extends AbstractHepsiJetRequest
{
    protected function getEndpoint(): string
    {
        return 'settlement/cities';
    }

    protected function getHttpMethod(): string
    {
        return 'GET';
    }

    /**
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        $this->validate('username', 'password');

        return [];
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function createResponse(array $data): ResponseInterface
    {
        return $this->response = new SettlementResponse($this, $data);
    }
}
