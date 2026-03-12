<?php

declare(strict_types=1);

namespace Omniship\HepsiJet\Message;

use Omniship\Common\Exception\InvalidRequestException;
use Omniship\Common\Message\ResponseInterface;

class GetTrackingStatusRequest extends AbstractHepsiJetRequest
{
    protected function getEndpoint(): string
    {
        return 'rest/delivery/integration/track';
    }

    protected function getHttpMethod(): string
    {
        return 'POST';
    }

    public function getIsTrackAdded(): bool
    {
        return (bool) ($this->getParameter('isTrackAdded') ?? true);
    }

    public function setIsTrackAdded(bool $value): static
    {
        return $this->setParameter('isTrackAdded', $value);
    }

    /**
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        $this->validate('username', 'password');

        $trackingNumber = $this->getTrackingNumber();
        $shipmentId = $this->getShipmentId();

        $barcode = $trackingNumber ?? $shipmentId;

        if ($barcode === null) {
            throw new InvalidRequestException(
                'Either trackingNumber or shipmentId is required.',
            );
        }

        return [
            'barcodes' => [$barcode],
            'isTrackAdded' => $this->getIsTrackAdded(),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function createResponse(array $data): ResponseInterface
    {
        return $this->response = new GetTrackingStatusResponse($this, $data);
    }
}
