<?php

declare(strict_types=1);

namespace Omniship\HepsiJet\Message;

use Omniship\Common\Message\ResponseInterface;

class CancelShipmentRequest extends AbstractHepsiJetRequest
{
    protected function getEndpoint(): string
    {
        $barcode = $this->getTrackingNumber() ?? $this->getShipmentId() ?? '';

        return 'rest/delivery/deleteDeliveryOrder/' . rawurlencode($barcode);
    }

    protected function getHttpMethod(): string
    {
        return 'POST';
    }

    public function getDeleteReason(): string
    {
        return $this->getParameter('deleteReason') ?? 'IPTAL';
    }

    public function setDeleteReason(string $reason): static
    {
        return $this->setParameter('deleteReason', $reason);
    }

    /**
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        $this->validate('username', 'password');

        $trackingNumber = $this->getTrackingNumber();
        $shipmentId = $this->getShipmentId();

        if ($trackingNumber === null && $shipmentId === null) {
            throw new \Omniship\Common\Exception\InvalidRequestException(
                'Either trackingNumber or shipmentId is required.',
            );
        }

        return [
            'deleteReason' => $this->getDeleteReason(),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function createResponse(array $data): ResponseInterface
    {
        return $this->response = new CancelShipmentResponse($this, $data);
    }
}
