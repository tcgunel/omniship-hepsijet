<?php

declare(strict_types=1);

namespace Omniship\HepsiJet\Message;

use Omniship\Common\Message\ResponseInterface;

/**
 * findAvailableDeliveryDatesV2: the days HepsiJET can pick a return up from
 * an address ("Randevulu İade Tarih Sorgulama"). A return's
 * deliveryDateOriginal must be one of them.
 */
class GetAvailableDeliveryDatesRequest extends AbstractHepsiJetRequest
{
    protected function getEndpoint(): string
    {
        return 'delivery/findAvailableDeliveryDatesV2?' . http_build_query($this->getData(), '', '&', PHP_QUERY_RFC3986);
    }

    protected function getHttpMethod(): string
    {
        return 'GET';
    }

    public function getStartDate(): ?string
    {
        return $this->getParameter('startDate');
    }

    public function setStartDate(string $date): static
    {
        return $this->setParameter('startDate', $date);
    }

    public function getEndDate(): ?string
    {
        return $this->getParameter('endDate');
    }

    public function setEndDate(string $date): static
    {
        return $this->setParameter('endDate', $date);
    }

    public function getDeliveryType(): string
    {
        return $this->getParameter('deliveryType') ?? CreateShipmentRequest::DELIVERY_TYPE_RETURNED;
    }

    public function setDeliveryType(string $deliveryType): static
    {
        return $this->setParameter('deliveryType', $deliveryType);
    }

    public function getCity(): ?string
    {
        return $this->getParameter('city');
    }

    public function setCity(string $city): static
    {
        return $this->setParameter('city', $city);
    }

    public function getTown(): ?string
    {
        return $this->getParameter('town');
    }

    public function setTown(string $town): static
    {
        return $this->setParameter('town', $town);
    }

    /**
     * Asks for XL (TMH) capacity instead of the standard one.
     */
    public function isXl(): bool
    {
        return (bool) $this->getParameter('xl');
    }

    public function setXl(bool $xl): static
    {
        return $this->setParameter('xl', $xl);
    }

    /**
     * @return array{startDate: string, endDate: string, deliveryType: string, city: string, town: string}
     */
    public function getData(): array
    {
        $this->validate('username', 'password', 'city', 'town');

        $start = $this->getStartDate() ?? date('Y-m-d');

        return [
            'startDate' => $start,
            'endDate' => $this->getEndDate() ?? date('Y-m-d', (int) strtotime($start . ' +7 days')),
            'deliveryType' => $this->getDeliveryType(),
            'city' => (string) $this->getCity(),
            'town' => (string) $this->getTown(),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function createResponse(array $data): ResponseInterface
    {
        return $this->response = new GetAvailableDeliveryDatesResponse($this, $data);
    }
}
