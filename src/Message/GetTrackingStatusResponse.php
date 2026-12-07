<?php

declare(strict_types=1);

namespace Omniship\HepsiJet\Message;

use Omniship\Common\Enum\ShipmentStatus;
use Omniship\Common\Message\AbstractResponse;
use Omniship\Common\Message\TrackingResponse;
use Omniship\Common\TrackingEvent;
use Omniship\Common\TrackingInfo;

/**
 * The answer of deliveryTransaction/getDeliveryTracking.
 *
 * Until a courier scans the parcel HepsiJET answers a bare {"status":"OK"}.
 * From then on each delivery carries its overall `deliveryStatus` and a
 * `transactions` list, one entry per scan:
 * {deliveryStatus, operationStatus, transactionType, transactionDateTime,
 * location, transaction, deliveredPerson?}. A barcode HepsiJET does not know
 * is a FAIL with detailStatus DELIVERY_BARCODE_NOT_FOUND.
 */
class GetTrackingStatusResponse extends AbstractResponse implements TrackingResponse
{
    /**
     * HepsiJet deliveryStatus → ShipmentStatus.
     */
    private const STATUS_MAP = [
        'NEO' => ShipmentStatus::PRE_TRANSIT,
        'CREATED' => ShipmentStatus::PRE_TRANSIT,
        'ACCEPTED' => ShipmentStatus::PICKED_UP,
        'COLLECTED' => ShipmentStatus::PICKED_UP,
        'TRANSFERRING_COLLECT' => ShipmentStatus::IN_TRANSIT,
        'TRANSFERRING' => ShipmentStatus::IN_TRANSIT,
        'IN_TRANSIT' => ShipmentStatus::IN_TRANSIT,
        'READY' => ShipmentStatus::IN_TRANSIT,
        'WAITING_FOR_DISPATCH' => ShipmentStatus::IN_TRANSIT,
        'DELIVERING' => ShipmentStatus::OUT_FOR_DELIVERY,
        'OUT_FOR_DELIVERY' => ShipmentStatus::OUT_FOR_DELIVERY,
        'DELIVERED' => ShipmentStatus::DELIVERED,
        'UNDELIVERED' => ShipmentStatus::FAILURE,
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
        if (is_array($this->data) && isset($this->data['detailStatus']) && is_string($this->data['detailStatus'])) {
            return $this->data['detailStatus'];
        }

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

        return new TrackingInfo(
            trackingNumber: self::string($delivery['barcode'] ?? null) ?? self::string($delivery['customerDeliveryNo'] ?? null) ?? '',
            status: self::mapStatus(self::string($delivery['deliveryStatus'] ?? null) ?? ''),
            events: $this->parseEvents($delivery),
            carrier: 'HepsiJet',
            serviceName: self::string($delivery['productName'] ?? null),
            estimatedDelivery: self::date($delivery['deliveryDatePromised'] ?? null),
            signedBy: $this->findSignedBy($delivery),
        );
    }

    public static function mapStatus(string $deliveryStatus): ShipmentStatus
    {
        return self::STATUS_MAP[$deliveryStatus] ?? ShipmentStatus::UNKNOWN;
    }

    /**
     * A scan without a readable time is left out: dating it "now" would make
     * it a new event on every lookup.
     *
     * @param array<string, mixed> $delivery
     * @return TrackingEvent[]
     */
    private function parseEvents(array $delivery): array
    {
        if (!isset($delivery['transactions']) || !is_array($delivery['transactions'])) {
            return [];
        }

        $events = [];

        foreach ($delivery['transactions'] as $transaction) {
            if (!is_array($transaction)) {
                continue;
            }

            $occurredAt = self::date($transaction['transactionDateTime'] ?? null);

            if ($occurredAt === null) {
                continue;
            }

            $statusCode = self::string($transaction['deliveryStatus'] ?? null) ?? '';

            $events[] = new TrackingEvent(
                status: self::mapStatus($statusCode),
                description: self::string($transaction['transaction'] ?? null) ?? $statusCode,
                occurredAt: $occurredAt,
                location: self::string($transaction['location'] ?? null),
            );
        }

        usort($events, static fn (TrackingEvent $a, TrackingEvent $b): int => $a->occurredAt <=> $b->occurredAt);

        return $events;
    }

    /**
     * @param array<string, mixed> $delivery
     */
    private function findSignedBy(array $delivery): ?string
    {
        $signedBy = self::string($delivery['deliveredPerson'] ?? null);

        if ($signedBy !== null || !isset($delivery['transactions']) || !is_array($delivery['transactions'])) {
            return $signedBy;
        }

        foreach ($delivery['transactions'] as $transaction) {
            if (is_array($transaction) && ($person = self::string($transaction['deliveredPerson'] ?? null)) !== null) {
                return $person;
            }
        }

        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getDeliveryList(): array
    {
        if (!is_array($this->data) || !isset($this->data['data']) || !is_array($this->data['data'])) {
            return [];
        }

        /** @var array<int, array<string, mixed>> */
        return array_values(array_filter($this->data['data'], 'is_array'));
    }

    private function getStatus(): ?string
    {
        if (!is_array($this->data) || !isset($this->data['status'])) {
            return null;
        }

        return (string) $this->data['status'];
    }

    private static function string(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    private static function date(mixed $value): ?\DateTimeImmutable
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return new \DateTimeImmutable($value);
        } catch (\Exception) {
            return null;
        }
    }
}
