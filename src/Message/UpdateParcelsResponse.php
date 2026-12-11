<?php

declare(strict_types=1);

namespace Omniship\HepsiJet\Message;

use Omniship\Common\Label;

/**
 * {"status":"OK","data":{"customerDeliveryNo","zplBarcodeDTOList":[...]}}
 */
class UpdateParcelsResponse extends HepsiJetResponse
{
    /**
     * The new labels, one ZPL block per parcel.
     */
    public function getLabel(): ?Label
    {
        $payload = $this->payload();

        if (!is_array($payload)) {
            return null;
        }

        $trackingNumber = is_string($payload['customerDeliveryNo'] ?? null) ? $payload['customerDeliveryNo'] : null;

        return $this->zplLabel($this->rows($payload['zplBarcodeDTOList'] ?? null), $trackingNumber);
    }
}
