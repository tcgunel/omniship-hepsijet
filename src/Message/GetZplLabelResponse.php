<?php

declare(strict_types=1);

namespace Omniship\HepsiJet\Message;

use Omniship\Common\Label;

/**
 * {"status":"OK","data":[{"barcodeNo","parcelNo","totalParcels","desiSize","zplBarcode",...}]}
 */
class GetZplLabelResponse extends HepsiJetResponse
{
    public function getLabel(): ?Label
    {
        $request = $this->getRequest();

        return $this->zplLabel(
            $this->rows($this->payload()),
            $request instanceof GetZplLabelRequest ? ($request->getTrackingNumber() ?? $request->getShipmentId()) : null,
        );
    }
}
