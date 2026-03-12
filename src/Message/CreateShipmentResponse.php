<?php

declare(strict_types=1);

namespace Omniship\HepsiJet\Message;

use Omniship\Common\Label;
use Omniship\Common\Message\AbstractResponse;
use Omniship\Common\Message\ShipmentResponse;

class CreateShipmentResponse extends AbstractResponse implements ShipmentResponse
{
    public function isSuccessful(): bool
    {
        return $this->getStatus() === 'OK';
    }

    public function getMessage(): ?string
    {
        if (!is_array($this->data) || !isset($this->data['message'])) {
            return null;
        }

        return is_string($this->data['message']) ? $this->data['message'] : null;
    }

    public function getCode(): ?string
    {
        return $this->getStatus();
    }

    public function getShipmentId(): ?string
    {
        $payload = $this->getPayload();

        if ($payload !== null && isset($payload['customerDeliveryNo'])) {
            return (string) $payload['customerDeliveryNo'];
        }

        return null;
    }

    public function getTrackingNumber(): ?string
    {
        return $this->getShipmentId();
    }

    public function getBarcode(): ?string
    {
        return $this->getShipmentId();
    }

    public function getLabel(): ?Label
    {
        return null;
    }

    public function getTotalCharge(): ?float
    {
        return null;
    }

    public function getCurrency(): ?string
    {
        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function getPayload(): ?array
    {
        if (!is_array($this->data) || !isset($this->data['data'])) {
            return null;
        }

        if (!is_array($this->data['data'])) {
            return null;
        }

        /** @var array<string, mixed> */
        return $this->data['data'];
    }

    private function getStatus(): ?string
    {
        if (!is_array($this->data) || !isset($this->data['status'])) {
            return null;
        }

        return (string) $this->data['status'];
    }
}
