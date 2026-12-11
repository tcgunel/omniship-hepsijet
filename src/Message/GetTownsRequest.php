<?php

declare(strict_types=1);

namespace Omniship\HepsiJet\Message;

/**
 * The towns of a city (its HepsiJET id, from GetCitiesRequest) HepsiJET serves.
 */
class GetTownsRequest extends AbstractSettlementAreaRequest
{
    protected function idParameter(): string
    {
        return 'cityId';
    }

    protected function path(int $id): string
    {
        return 'settlement/city/' . $id . '/towns';
    }

    public function getCityId(): ?int
    {
        $id = $this->getParameter('cityId');

        return $id === null ? null : (int) $id;
    }

    public function setCityId(int $cityId): static
    {
        return $this->setParameter('cityId', $cityId);
    }
}
