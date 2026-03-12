<?php

declare(strict_types=1);

namespace Omniship\HepsiJet\Message;

use Omniship\Common\Address;
use Omniship\Common\Enum\PaymentType;
use Omniship\Common\Message\ResponseInterface;
use Omniship\Common\Package;

class CreateShipmentRequest extends AbstractHepsiJetRequest
{
    protected function getEndpoint(): string
    {
        return 'rest/delivery/sendDeliveryOrderEnhanced';
    }

    protected function getHttpMethod(): string
    {
        return 'POST';
    }

    public function getCustomerDeliveryNo(): ?string
    {
        return $this->getParameter('customerDeliveryNo');
    }

    public function setCustomerDeliveryNo(string $customerDeliveryNo): static
    {
        return $this->setParameter('customerDeliveryNo', $customerDeliveryNo);
    }

    public function getDeliveryType(): string
    {
        return $this->getParameter('deliveryType') ?? 'RETAIL';
    }

    public function setDeliveryType(string $deliveryType): static
    {
        return $this->setParameter('deliveryType', $deliveryType);
    }

    public function getProductCode(): string
    {
        return $this->getParameter('productCode') ?? 'HX_STD';
    }

    public function setProductCode(string $productCode): static
    {
        return $this->setParameter('productCode', $productCode);
    }

    public function getDeliverySlot(): int
    {
        return $this->getParameter('deliverySlot') ?? 0;
    }

    public function setDeliverySlot(int $slot): static
    {
        return $this->setParameter('deliverySlot', $slot);
    }

    public function getPaymentType(): ?PaymentType
    {
        return $this->getParameter('paymentType');
    }

    public function setPaymentType(PaymentType $paymentType): static
    {
        return $this->setParameter('paymentType', $paymentType);
    }

    /**
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        $this->validate('username', 'password', 'companyName', 'abbreviationCode', 'companyAddressId', 'currentXDockCode', 'customerDeliveryNo', 'shipTo');

        $shipTo = $this->getShipTo();
        assert($shipTo instanceof Address);

        $shipFrom = $this->getShipFrom();
        $packages = $this->getPackages() ?? [];

        $totalParcels = $this->calculateTotalParcels($packages);
        $totalWeight = $this->calculateTotalWeight($packages);
        $totalDesi = $this->calculateTotalDesi($packages);

        $delivery = [
            'customerDeliveryNo' => $this->getCustomerDeliveryNo(),
            'customerOrderId' => $this->getCustomerDeliveryNo(),
            'totalParcels' => $totalParcels,
            'desi' => $totalDesi,
            'weight' => $totalWeight,
            'width' => 0,
            'height' => 0,
            'length' => 0,
            'deliveryTotalPrice' => 0,
            'deliverySlotOriginal' => $this->getDeliverySlot(),
            'deliveryDateOriginal' => date('Y-m-d'),
            'deliveryType' => $this->getDeliveryType(),
            'recipientPerson' => $shipTo->name ?? '',
            'recipientPersonPhone1' => $this->normalizePhone($shipTo->phone ?? ''),
            'product' => [
                'productCode' => $this->getProductCode(),
            ],
            'receiver' => $this->buildReceiver($shipTo),
            'senderAddress' => $this->buildSenderAddress($shipFrom),
            'recipientAddress' => $this->buildRecipientAddress($shipTo),
        ];

        if ($packages !== []) {
            $delivery['deliveryContent'] = $this->buildDeliveryContent($packages);
            $firstPackage = $packages[0];
            $delivery['width'] = (int) ($firstPackage->width ?? 0);
            $delivery['height'] = (int) ($firstPackage->height ?? 0);
            $delivery['length'] = (int) ($firstPackage->length ?? 0);
        }

        $paymentType = $this->getPaymentType();
        if ($paymentType === PaymentType::RECEIVER) {
            $delivery['deliveryTotalPrice'] = $this->getParameter('codAmount') ?? 0;
        }

        return [
            'company' => [
                'name' => $this->getCompanyName(),
                'abbreviationCode' => $this->getAbbreviationCode(),
            ],
            'delivery' => $delivery,
            'currentXDock' => [
                'abbreviationCode' => $this->getCurrentXDockCode(),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function createResponse(array $data): ResponseInterface
    {
        return $this->response = new CreateShipmentResponse($this, $data);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReceiver(Address $address): array
    {
        $nameParts = $this->splitName($address->name ?? '');

        $receiver = [
            'firstName' => $nameParts[0],
            'lastName' => $nameParts[1],
            'phone1' => $this->normalizePhone($address->phone ?? ''),
        ];

        if ($address->email !== null) {
            $receiver['email'] = $address->email;
        }

        if ($address->company !== null && $address->company !== '') {
            $receiver['companyCustomerId'] = $address->company;
        }

        return $receiver;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSenderAddress(?Address $address): array
    {
        $senderAddress = [
            'companyAddressId' => $this->getCompanyAddressId(),
        ];

        if ($address !== null) {
            $senderAddress['addressLine1'] = $this->buildAddressLine($address);
            $senderAddress['country'] = ['name' => 'Türkiye'];
            $senderAddress['city'] = ['name' => $address->city ?? ''];
            $senderAddress['town'] = ['name' => $address->district ?? ''];
        }

        return $senderAddress;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildRecipientAddress(Address $address): array
    {
        return [
            'addressLine1' => $this->buildAddressLine($address),
            'country' => ['name' => 'Türkiye'],
            'city' => ['name' => $address->city ?? ''],
            'town' => ['name' => $address->district ?? ''],
        ];
    }

    /**
     * @param Package[] $packages
     * @return array<int, array<string, mixed>>
     */
    private function buildDeliveryContent(array $packages): array
    {
        $content = [];

        foreach ($packages as $index => $package) {
            for ($i = 0; $i < $package->quantity; $i++) {
                $content[] = [
                    'sku' => 'PKG-' . ($index + 1) . '-' . ($i + 1),
                    'description' => $package->description ?? '',
                    'quantity' => 1,
                ];
            }
        }

        return $content;
    }

    /**
     * @param Package[] $packages
     */
    private function calculateTotalParcels(array $packages): int
    {
        $total = 0;

        foreach ($packages as $package) {
            $total += $package->quantity;
        }

        return max($total, 1);
    }

    /**
     * @param Package[] $packages
     */
    private function calculateTotalWeight(array $packages): float
    {
        $total = 0.0;

        foreach ($packages as $package) {
            $total += $package->weight * $package->quantity;
        }

        return $total;
    }

    /**
     * @param Package[] $packages
     */
    private function calculateTotalDesi(array $packages): float
    {
        $total = 0.0;

        foreach ($packages as $package) {
            $desi = $package->getDesi() ?? 0.0;
            $total += $desi * $package->quantity;
        }

        return $total;
    }

    private function buildAddressLine(Address $address): string
    {
        $parts = array_filter([
            $address->street1,
            $address->street2,
            $address->district,
            $address->city,
        ]);

        return implode(' ', $parts);
    }

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[^\d]/', '', $phone) ?? '';

        if (str_starts_with($phone, '90') && strlen($phone) === 12) {
            $phone = substr($phone, 2);
        }

        return $phone;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function splitName(string $fullName): array
    {
        $parts = preg_split('/\s+/', trim($fullName), 2);
        if ($parts === false || count($parts) < 2) {
            return [$fullName, ''];
        }

        return [$parts[0], $parts[1]];
    }
}
