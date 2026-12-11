<?php

declare(strict_types=1);

namespace Omniship\HepsiJet\Message;

use Omniship\Common\Message\AbstractResponse;

/**
 * A {"status": "OK"|"FAIL", "message", "data"} answer.
 */
abstract class HepsiJetResponse extends AbstractResponse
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

    protected function payload(): mixed
    {
        return is_array($this->data) ? ($this->data['data'] ?? null) : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function rows(mixed $value): array
    {
        return is_array($value) ? array_values(array_filter($value, 'is_array')) : [];
    }

    /**
     * The ZPL of each parcel in a list of label rows ({zplBarcode, barcodeNo,
     * ...}), as one stream: each is its own ^XA…^XZ block, so a printer prints
     * them one after another.
     *
     * @param list<array<string, mixed>> $rows
     */
    protected function zplLabel(array $rows, ?string $trackingNumber): ?\Omniship\Common\Label
    {
        $zpl = array_values(array_filter(array_map(
            fn (array $row): string => is_string($row['zplBarcode'] ?? null) ? $row['zplBarcode'] : '',
            $rows,
        )));

        $trackingNumber ??= is_string($rows[0]['barcodeNo'] ?? null) ? $rows[0]['barcodeNo'] : null;

        if ($zpl === [] || $trackingNumber === null || $trackingNumber === '') {
            return null;
        }

        return new \Omniship\Common\Label(
            trackingNumber: $trackingNumber,
            content: implode("\n", $zpl),
            format: \Omniship\Common\Enum\LabelFormat::ZPL,
            barcode: $trackingNumber,
            shipmentId: $trackingNumber,
        );
    }
}
