<?php

declare(strict_types=1);

namespace Omniship\HepsiJet\Message;

use Omniship\Common\Exception\InvalidRequestException;
use Omniship\Common\Message\ResponseInterface;

/**
 * A booked shipment's ZPL labels again (delivery/generateZplBarcode/{no}/{parcels}),
 * for thermal printers.
 */
class GetZplLabelRequest extends AbstractHepsiJetRequest
{
    protected function getEndpoint(): string
    {
        return 'delivery/generateZplBarcode/' . rawurlencode($this->barcode()) . '/' . $this->getTotalParcels();
    }

    protected function getHttpMethod(): string
    {
        return 'GET';
    }

    public function getTotalParcels(): int
    {
        return max(1, (int) ($this->getParameter('totalParcels') ?? 1));
    }

    public function setTotalParcels(int $totalParcels): static
    {
        return $this->setParameter('totalParcels', $totalParcels);
    }

    private function barcode(): string
    {
        return (string) ($this->getTrackingNumber() ?? $this->getShipmentId() ?? '');
    }

    /**
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        $this->validate('username', 'password');

        if ($this->barcode() === '') {
            throw new InvalidRequestException('Either trackingNumber or shipmentId is required.');
        }

        return [];
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function createResponse(array $data): ResponseInterface
    {
        return $this->response = new GetZplLabelResponse($this, $data);
    }
}
