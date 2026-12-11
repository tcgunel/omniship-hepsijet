<?php

declare(strict_types=1);

namespace Omniship\HepsiJet\Message;

/**
 * The neighbourhoods (mahalle) of a town (its HepsiJET id, from GetTownsRequest)
 * HepsiJET serves.
 */
class GetDistrictsRequest extends AbstractSettlementAreaRequest
{
    protected function idParameter(): string
    {
        return 'townId';
    }

    protected function path(int $id): string
    {
        return 'settlement/town/' . $id . '/districts';
    }

    public function getTownId(): ?int
    {
        $id = $this->getParameter('townId');

        return $id === null ? null : (int) $id;
    }

    public function setTownId(int $townId): static
    {
        return $this->setParameter('townId', $townId);
    }
}
