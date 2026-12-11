<?php

declare(strict_types=1);

namespace Omniship\HepsiJet\Message;

use Omniship\Common\Exception\InvalidRequestException;
use Omniship\Common\Message\ResponseInterface;

/**
 * Calls a collected shipment back to the sender before it goes out for
 * delivery (POST deliveryReturn/externalRecallDeliveryOrder/{no}). Only
 * between ACCEPTED and DELIVERING, never for RETURNED or VENDOR shipments,
 * and only for accounts HepsiJET enabled it for; before collection, cancel
 * instead.
 */
class RecallShipmentRequest extends AbstractHepsiJetRequest
{
    protected function getEndpoint(): string
    {
        return 'deliveryReturn/externalRecallDeliveryOrder/' . rawurlencode((string) ($this->getTrackingNumber() ?? $this->getShipmentId() ?? ''));
    }

    protected function getHttpMethod(): string
    {
        return 'POST';
    }

    /**
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        $this->validate('username', 'password');

        if (($this->getTrackingNumber() ?? $this->getShipmentId() ?? '') === '') {
            throw new InvalidRequestException('Either trackingNumber or shipmentId is required.');
        }

        return [];
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function createResponse(array $data): ResponseInterface
    {
        return $this->response = new RecallShipmentResponse($this, $data);
    }
}
