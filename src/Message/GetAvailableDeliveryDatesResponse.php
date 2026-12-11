<?php

declare(strict_types=1);

namespace Omniship\HepsiJet\Message;

use Omniship\Common\Message\AbstractResponse;

/**
 * {"status":"OK","data":[{"cityName","towns":[{"townName","xDock":[{"xDockName",
 * "days":[{"date","returnedLimit","tmhReturnedCapacity"}]}]}]}]}. A town can
 * be served by several hubs; a day is open when any of them has room.
 */
class GetAvailableDeliveryDatesResponse extends AbstractResponse
{
    public function isSuccessful(): bool
    {
        return is_array($this->data) && ($this->data['status'] ?? null) === 'OK';
    }

    public function getMessage(): ?string
    {
        $message = is_array($this->data) ? ($this->data['message'] ?? null) : null;

        return is_string($message) ? $message : null;
    }

    public function getCode(): ?string
    {
        $status = is_array($this->data) ? ($this->data['status'] ?? null) : null;

        return is_string($status) ? $status : null;
    }

    /**
     * The open days, sorted, as Y-m-d.
     *
     * @return list<string>
     */
    public function getDates(): array
    {
        $request = $this->getRequest();
        $capacityKey = $request instanceof GetAvailableDeliveryDatesRequest && $request->isXl()
            ? 'tmhReturnedCapacity'
            : 'returnedLimit';

        $dates = [];

        foreach ($this->list(is_array($this->data) ? ($this->data['data'] ?? null) : null) as $city) {
            foreach ($this->list($city['towns'] ?? null) as $town) {
                foreach ($this->list($town['xDock'] ?? null) as $hub) {
                    foreach ($this->list($hub['days'] ?? null) as $day) {
                        $date = $day['date'] ?? null;

                        if (is_string($date) && (int) ($day[$capacityKey] ?? 0) > 0) {
                            $dates[$date] = true;
                        }
                    }
                }
            }
        }

        $dates = array_keys($dates);
        sort($dates);

        return $dates;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function list(mixed $value): array
    {
        return is_array($value) ? array_values(array_filter($value, 'is_array')) : [];
    }
}
