<?php

declare(strict_types=1);

namespace Omniship\HepsiJet\Message;

use Omniship\Common\Enum\ShipmentStatus;
use Omniship\Common\Message\AbstractResponse;
use Omniship\Common\Message\TrackingResponse;
use Omniship\Common\TrackingEvent;
use Omniship\Common\TrackingInfo;

class GetTrackingStatusResponse extends AbstractResponse implements TrackingResponse
{
    /**
     * HepsiJet integrationStatus → ShipmentStatus mapping.
     */
    private const STATUS_MAP = [
        'NEO' => ShipmentStatus::PRE_TRANSIT,
        'ACCEPTED' => ShipmentStatus::PICKED_UP,
        'OUT_FOR_DELIVERY' => ShipmentStatus::OUT_FOR_DELIVERY,
        'DELIVERED' => ShipmentStatus::DELIVERED,
        'FAILED_ATTEMPT' => ShipmentStatus::FAILURE,
        'RETURNED' => ShipmentStatus::RETURNED,
        'CANCELLED' => ShipmentStatus::CANCELLED,
        'DELETED' => ShipmentStatus::CANCELLED,
    ];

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

    public function getTrackingInfo(): TrackingInfo
    {
        $deliveries = $this->getDeliveryList();

        if ($deliveries === []) {
            return new TrackingInfo(
                trackingNumber: '',
                status: ShipmentStatus::UNKNOWN,
                events: [],
                carrier: 'HepsiJet',
            );
        }

        $delivery = $deliveries[0];
        $trackingNumber = (string) ($delivery['barcode'] ?? '');
        $currentStatus = self::mapStatus((string) ($delivery['integrationStatus'] ?? ''));
        $events = $this->parseEvents($delivery);
        $signedBy = $this->findSignedBy($delivery);

        return new TrackingInfo(
            trackingNumber: $trackingNumber,
            status: $currentStatus,
            events: $events,
            carrier: 'HepsiJet',
            signedBy: $signedBy,
        );
    }

    public static function mapStatus(string $integrationStatus): ShipmentStatus
    {
        return self::STATUS_MAP[$integrationStatus] ?? ShipmentStatus::UNKNOWN;
    }

    /**
     * @param array<string, mixed> $delivery
     * @return TrackingEvent[]
     */
    private function parseEvents(array $delivery): array
    {
        if (!isset($delivery['details']) || !is_array($delivery['details'])) {
            return [];
        }

        $events = [];

        /** @var array<int, array<string, mixed>> $details */
        $details = $delivery['details'];

        foreach ($details as $detail) {
            $statusString = (string) ($detail['integrationStatus'] ?? '');
            $status = self::STATUS_MAP[$statusString] ?? ShipmentStatus::UNKNOWN;

            $dateTime = new \DateTimeImmutable();
            if (isset($detail['transactionDate']) && is_string($detail['transactionDate']) && $detail['transactionDate'] !== '') {
                try {
                    $dateTime = new \DateTimeImmutable($detail['transactionDate']);
                } catch (\Exception) {
                    // Keep default
                }
            }

            $location = null;
            if (isset($detail['transactionLocation']) && is_string($detail['transactionLocation']) && $detail['transactionLocation'] !== '') {
                $location = $detail['transactionLocation'];
            }

            $events[] = new TrackingEvent(
                status: $status,
                description: $statusString,
                occurredAt: $dateTime,
                location: $location,
            );
        }

        return $events;
    }

    /**
     * @param array<string, mixed> $delivery
     */
    private function findSignedBy(array $delivery): ?string
    {
        if (!isset($delivery['details']) || !is_array($delivery['details'])) {
            return null;
        }

        /** @var array<int, array<string, mixed>> $details */
        $details = $delivery['details'];

        foreach ($details as $detail) {
            if (isset($detail['deliveredPerson']) && is_string($detail['deliveredPerson']) && $detail['deliveredPerson'] !== '') {
                return $detail['deliveredPerson'];
            }
        }

        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getDeliveryList(): array
    {
        if (!is_array($this->data) || !isset($this->data['data'])) {
            return [];
        }

        if (!is_array($this->data['data'])) {
            return [];
        }

        /** @var array<int, array<string, mixed>> */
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
