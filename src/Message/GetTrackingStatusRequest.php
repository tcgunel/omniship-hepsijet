<?php

declare(strict_types=1);

namespace Omniship\HepsiJet\Message;

use Omniship\Common\Exception\InvalidRequestException;
use Omniship\Common\Message\ResponseInterface;

class GetTrackingStatusRequest extends AbstractHepsiJetRequest
{
    protected function getEndpoint(): string
    {
        // The history service (the documentation's "Kargo Takip Servisi").
        // delivery/integration/track, used before, only echoes a tracking
        // link for any barcode, known to HepsiJET or not.
        return 'deliveryTransaction/getDeliveryTracking';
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

        $trackingNumber = $this->getTrackingNumber();
        $shipmentId = $this->getShipmentId();

        $barcode = $trackingNumber ?? $shipmentId;

        if ($barcode === null) {
            throw new InvalidRequestException(
                'Either trackingNumber or shipmentId is required.',
            );
        }

        return [
            'deliveries' => [['customerDeliveryNo' => $barcode]],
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
