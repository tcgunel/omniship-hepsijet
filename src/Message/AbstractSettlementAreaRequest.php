<?php

declare(strict_types=1);

namespace Omniship\HepsiJet\Message;

use Omniship\Common\Message\ResponseInterface;

/**
 * The towns of a city, or the neighbourhoods of a town, HepsiJET serves for a
 * product: standard (1-41 desi) or, with xl, the TMH network.
 */
abstract class AbstractSettlementAreaRequest extends AbstractHepsiJetRequest
{
    abstract protected function path(int $id): string;

    protected function getEndpoint(): string
    {
        $data = $this->getData();
        $id = (int) $data['id'];
        unset($data['id']);

        return $this->path($id) . '?' . http_build_query($data, '', '&', PHP_QUERY_RFC3986);
    }

    protected function getHttpMethod(): string
    {
        return 'GET';
    }

    public function getProductCode(): string
    {
        return $this->getParameter('productCode') ?? CreateShipmentRequest::PRODUCT_STANDARD;
    }

    public function setProductCode(string $productCode): static
    {
        return $this->setParameter('productCode', $productCode);
    }

    public function getDeliveryType(): string
    {
        return $this->getParameter('deliveryType') ?? 'RETAIL';
    }

    public function setDeliveryType(string $deliveryType): static
    {
        return $this->setParameter('deliveryType', $deliveryType);
    }

    public function isXl(): bool
    {
        return (bool) $this->getParameter('xl');
    }

    public function setXl(bool $xl): static
    {
        return $this->setParameter('xl', $xl);
    }

    abstract protected function idParameter(): string;

    /**
     * serviceType is sent empty, not left out, for the standard network.
     *
     * @return array{id: int, productCode: string, serviceType: string, deliveryType: string}
     */
    public function getData(): array
    {
        $this->validate('username', 'password', $this->idParameter());

        return [
            'id' => (int) $this->getParameter($this->idParameter()),
            'productCode' => $this->getProductCode(),
            'serviceType' => $this->isXl() ? 'TMH' : '',
            'deliveryType' => $this->getDeliveryType(),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function createResponse(array $data): ResponseInterface
    {
        return $this->response = new SettlementResponse($this, $data);
    }
}
