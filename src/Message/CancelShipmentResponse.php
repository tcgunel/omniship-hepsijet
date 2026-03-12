<?php

declare(strict_types=1);

namespace Omniship\HepsiJet\Message;

use Omniship\Common\Message\AbstractResponse;
use Omniship\Common\Message\CancelResponse;

class CancelShipmentResponse extends AbstractResponse implements CancelResponse
{
    public function isSuccessful(): bool
    {
        return $this->getStatus() === 'OK';
    }

    public function isCancelled(): bool
    {
        return $this->isSuccessful();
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

    private function getStatus(): ?string
    {
        if (!is_array($this->data) || !isset($this->data['status'])) {
            return null;
        }

        return (string) $this->data['status'];
    }
}
