<?php

declare(strict_types=1);

namespace Omniship\HepsiJet\Message;

use Omniship\Common\Exception\InvalidRequestException;
use Omniship\Common\Message\ResponseInterface;

/**
 * Labels as PDF, PNG or JPEG for ordinary printers
 * (POST delivery/barcodes-label?format=..., {"barcodes": [...]}), for one
 * shipment or several at once.
 */
class GetLabelRequest extends AbstractHepsiJetRequest
{
    public const FORMATS = ['PDF', 'PNG', 'JPEG'];

    protected function getEndpoint(): string
    {
        return 'delivery/barcodes-label?format=' . $this->getFormat();
    }

    protected function getHttpMethod(): string
    {
        return 'POST';
    }

    public function getFormat(): string
    {
        return strtoupper((string) ($this->getParameter('format') ?? 'PDF'));
    }

    public function setFormat(string $format): static
    {
        return $this->setParameter('format', $format);
    }

    /**
     * @return list<string>
     */
    public function getBarcodes(): array
    {
        $barcodes = $this->getParameter('barcodes');

        if (!is_array($barcodes)) {
            $single = $this->getTrackingNumber() ?? $this->getShipmentId();
            $barcodes = $single === null ? [] : [$single];
        }

        return array_values(array_filter(array_map('strval', $barcodes), fn (string $barcode): bool => $barcode !== ''));
    }

    /**
     * @param list<string> $barcodes
     */
    public function setBarcodes(array $barcodes): static
    {
        return $this->setParameter('barcodes', $barcodes);
    }

    /**
     * @return array{barcodes: list<string>}
     */
    public function getData(): array
    {
        $this->validate('username', 'password');

        if (!in_array($this->getFormat(), self::FORMATS, true)) {
            throw new InvalidRequestException('The label format must be one of ' . implode(', ', self::FORMATS) . '.');
        }

        $barcodes = $this->getBarcodes();

        if ($barcodes === []) {
            throw new InvalidRequestException('At least one barcode (tracking number) is required.');
        }

        return ['barcodes' => $barcodes];
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function createResponse(array $data): ResponseInterface
    {
        return $this->response = new GetLabelResponse($this, $data);
    }
}
