<?php

declare(strict_types=1);

namespace Omniship\HepsiJet\Message;

use Omniship\Common\Enum\LabelFormat;
use Omniship\Common\Label;
use Omniship\Common\Message\AbstractResponse;
use Omniship\Common\Message\ShipmentResponse;

class CreateShipmentResponse extends AbstractResponse implements ShipmentResponse
{
    public function isSuccessful(): bool
    {
        return $this->getStatus() === 'OK';
    }

    /**
     * HepsiJET's message, with its detailStatus code (BARCODE_EXIST, …) when given.
     */
    public function getMessage(): ?string
    {
        if (!is_array($this->data)) {
            return null;
        }

        $message = is_string($this->data['message'] ?? null) ? $this->data['message'] : null;
        $detail = is_string($this->data['detailStatus'] ?? null) ? $this->data['detailStatus'] : null;

        if ($message !== null && $detail !== null) {
            return "{$message} ({$detail})";
        }

        return $message ?? $detail;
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

    /**
     * The ZPL labels sendDeliveryOrderEnhanced returns, one per parcel
     * (zplBarcodeDTOList[].zplBarcode), as one ZPL stream: each is its own
     * ^XA…^XZ block, so a printer prints them one after another.
     */
    public function getLabel(): ?Label
    {
        $payload = $this->getPayload();
        $labels = is_array($payload['zplBarcodeDTOList'] ?? null) ? $payload['zplBarcodeDTOList'] : [];

        $zpl = array_values(array_filter(array_map(
            fn (mixed $label): string => is_array($label) && is_string($label['zplBarcode'] ?? null) ? $label['zplBarcode'] : '',
            $labels,
        )));

        $trackingNumber = $this->getTrackingNumber();

        if ($zpl === [] || $trackingNumber === null) {
            return null;
        }

        return new Label(
            trackingNumber: $trackingNumber,
            content: implode("\n", $zpl),
            format: LabelFormat::ZPL,
            barcode: $trackingNumber,
            shipmentId: $trackingNumber,
        );
    }

    /**
     * The page HepsiJET shows the shipment on.
     */
    public function getTrackingUrl(): ?string
    {
        $labels = $this->getPayload()['zplBarcodeDTOList'] ?? null;
        $url = is_array($labels) && is_array($labels[0] ?? null) ? ($labels[0]['trackingUrl'] ?? null) : null;

        return is_string($url) && $url !== '' ? $url : null;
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
