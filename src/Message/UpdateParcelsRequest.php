<?php

declare(strict_types=1);

namespace Omniship\HepsiJet\Message;

use Omniship\Common\Exception\InvalidRequestException;
use Omniship\Common\Message\ResponseInterface;

/**
 * Changes a booked shipment's parcel count and each parcel's desi
 * (POST delivery-update, deliveryUpdateType TOTAL_PARCEL). The count can
 * change until the courier collects it; the desi until it is delivered. The
 * answer carries the new ZPL labels (with K-Barkod on, "_2", "_3" ... for the
 * extra parcels). For an XL shipment HepsiJET wants every parcel to carry
 * the total desi.
 */
class UpdateParcelsRequest extends AbstractHepsiJetRequest
{
    protected function getEndpoint(): string
    {
        return 'delivery-update';
    }

    protected function getHttpMethod(): string
    {
        return 'POST';
    }

    /**
     * @return list<float>
     */
    public function getParcelDesi(): array
    {
        $desi = $this->getParameter('parcelDesi');

        return is_array($desi) ? array_values(array_map('floatval', $desi)) : [];
    }

    /**
     * One desi per parcel; their count is the new parcel count.
     *
     * @param list<float|int> $desi
     */
    public function setParcelDesi(array $desi): static
    {
        return $this->setParameter('parcelDesi', $desi);
    }

    /**
     * @return array{deliveryUpdateType: string, customerDeliveryNo: string, totalParcelInfo: array{totalParcel: int, desi: list<float>}}
     */
    public function getData(): array
    {
        $this->validate('username', 'password');

        $barcode = (string) ($this->getTrackingNumber() ?? $this->getShipmentId() ?? '');

        if ($barcode === '') {
            throw new InvalidRequestException('Either trackingNumber or shipmentId is required.');
        }

        $desi = $this->getParcelDesi();

        if ($desi === [] || min($desi) <= 0) {
            throw new InvalidRequestException('Give a positive desi for each parcel.');
        }

        return [
            'deliveryUpdateType' => 'TOTAL_PARCEL',
            'customerDeliveryNo' => $barcode,
            'totalParcelInfo' => [
                'totalParcel' => count($desi),
                'desi' => $desi,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function createResponse(array $data): ResponseInterface
    {
        return $this->response = new UpdateParcelsResponse($this, $data);
    }
}
