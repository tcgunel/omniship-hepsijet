<?php

declare(strict_types=1);

namespace Omniship\HepsiJet\Message;

use Omniship\Common\Enum\LabelFormat;
use Omniship\Common\Label;

/**
 * {"status":"OK","data":{"labels":["data:application/pdf;base64,..."]}}, one
 * data URI per barcode asked for, in order.
 */
class GetLabelResponse extends HepsiJetResponse
{
    /**
     * The decoded files, in the order the barcodes were asked for.
     *
     * @return list<array{mime: string, content: string}>
     */
    public function getFiles(): array
    {
        $payload = $this->payload();
        $labels = is_array($payload) && is_array($payload['labels'] ?? null) ? $payload['labels'] : [];
        $files = [];

        foreach ($labels as $label) {
            if (is_string($label) && preg_match('#^data:([^;,]+);base64,(.*)$#s', $label, $match) === 1) {
                $content = base64_decode($match[2], true);

                if ($content !== false) {
                    $files[] = ['mime' => $match[1], 'content' => $content];
                }
            }
        }

        return $files;
    }

    /**
     * The first label, when it is a PDF or PNG (omniship has no JPEG label;
     * read a JPEG from getFiles()).
     */
    public function getLabel(): ?Label
    {
        $file = $this->getFiles()[0] ?? null;
        $format = match ($file['mime'] ?? null) {
            'application/pdf' => LabelFormat::PDF,
            'image/png' => LabelFormat::PNG,
            default => null,
        };

        $request = $this->getRequest();
        $trackingNumber = $request instanceof GetLabelRequest ? ($request->getBarcodes()[0] ?? null) : null;

        if ($file === null || $format === null || $trackingNumber === null) {
            return null;
        }

        return new Label(
            trackingNumber: $trackingNumber,
            content: $file['content'],
            format: $format,
            barcode: $trackingNumber,
            shipmentId: $trackingNumber,
        );
    }
}
