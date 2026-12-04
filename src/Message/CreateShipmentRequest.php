<?php

declare(strict_types=1);

namespace Omniship\HepsiJet\Message;

use Omniship\Common\Address;
use Omniship\Common\Enum\PaymentType;
use Omniship\Common\Exception\InvalidRequestException;
use Omniship\Common\Message\ResponseInterface;
use Omniship\Common\Package;

/**
 * sendDeliveryOrderEnhanced: creates the delivery and answers with its ZPL
 * labels. Built to HepsiJET's RETAIL documentation (Postman "RETAIL TR
 * Documentation"):
 *
 *  - deliveryContent sits at the root, one line per product, and is required;
 *  - receiver.companyCustomerId and recipientAddress.companyAddressId are a new
 *    random UUID on every order (a reused id sends the parcel to the old
 *    address);
 *  - optional fields go as "" rather than being left out;
 *  - cash on delivery adds serviceType ["POD"] and deliveryAmountList (in
 *    kuruş, at most 7.000 TL) and leaves currentXDock out;
 *  - over 41 desi is XL: serviceType ["TMH"].
 */
class CreateShipmentRequest extends AbstractHepsiJetRequest
{
    public const MAX_COD_AMOUNT = 7000.0;

    public const MAX_STANDARD_DESI = 41.0;

    public const MAX_CUSTOMER_ORDER_ID_LENGTH = 25;

    protected function getEndpoint(): string
    {
        return 'delivery/sendDeliveryOrderEnhanced';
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

    /**
     * Printed on the label: the merchant's own order or invoice number.
     */
    public function getCustomerOrderId(): ?string
    {
        return $this->getParameter('customerOrderId');
    }

    public function setCustomerOrderId(string $customerOrderId): static
    {
        return $this->setParameter('customerOrderId', $customerOrderId);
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

    /**
     * 0 for standard, XL, POD and returns; 1–3 for same/next day slots.
     */
    public function getDeliverySlot(): int
    {
        return (int) ($this->getParameter('deliverySlot') ?? 0);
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
     * The amount to collect at the door, in lira.
     */
    public function getCodAmount(): float
    {
        return (float) ($this->getParameter('codAmount') ?? 0);
    }

    public function setCodAmount(float|int|string $amount): static
    {
        return $this->setParameter('codAmount', (float) $amount);
    }

    /**
     * What is in the parcel, one entry per product.
     *
     * @return list<array{sku: string, description: string, quantity: int, desi?: float|null, indivisibleQuantity?: bool}>|null
     */
    public function getContents(): ?array
    {
        return $this->getParameter('contents');
    }

    /**
     * @param list<array{sku: string, description: string, quantity: int, desi?: float|null, indivisibleQuantity?: bool}> $contents
     */
    public function setContents(array $contents): static
    {
        return $this->setParameter('contents', $contents);
    }

    /**
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        $this->validate('username', 'password', 'companyName', 'abbreviationCode', 'companyAddressId', 'customerDeliveryNo', 'shipTo');

        $shipTo = $this->getShipTo();
        assert($shipTo instanceof Address);

        $packages = $this->getPackages() ?? [];
        $desi = max(1.0, $this->calculateTotalDesi($packages));
        $isCod = $this->getPaymentType() === PaymentType::RECEIVER || (bool) $this->getParameter('cashOnDelivery');

        if (!$isCod) {
            $this->validate('currentXDockCode');
        }

        $serviceType = [];

        if ($isCod) {
            $serviceType[] = 'POD';
        }

        if ($desi > self::MAX_STANDARD_DESI) {
            $serviceType[] = 'TMH';
        }

        $customerDeliveryNo = (string) $this->getCustomerDeliveryNo();
        $phone = $this->normalizePhone($shipTo->phone ?? '');
        [$firstName, $lastName] = $this->splitName($shipTo->name ?? '');

        $data = [
            'company' => [
                'name' => $this->getCompanyName(),
                'abbreviationCode' => $this->getAbbreviationCode(),
            ],
        ];

        if ($serviceType !== []) {
            $data['serviceType'] = $serviceType;
        }

        $data['delivery'] = [
            'customerDeliveryNo' => $customerDeliveryNo,
            'customerOrderId' => mb_substr($this->getCustomerOrderId() ?? $customerDeliveryNo, 0, self::MAX_CUSTOMER_ORDER_ID_LENGTH),
            'deliveryDateOriginal' => date('Y-m-d'),
            'totalParcels' => (string) $this->calculateTotalParcels($packages),
            'desi' => $this->formatDesi($desi),
            'deliverySlotOriginal' => (string) $this->getDeliverySlot(),
            'deliveryType' => $this->getDeliveryType(),
            'product' => [
                'productCode' => $this->getProductCode(),
            ],
            'senderAddress' => $this->buildSenderAddress($this->getShipFrom()),
            'receiver' => [
                'companyCustomerId' => self::uuid(),
                'firstName' => $firstName,
                'lastName' => $lastName,
                'phone1' => $phone,
                'phone2' => '',
                'email' => (string) ($shipTo->email ?? ''),
            ],
            'recipientAddress' => [
                'companyAddressId' => self::uuid(),
                'country' => ['name' => 'Türkiye'],
                'city' => ['name' => (string) ($shipTo->city ?? '')],
                'town' => ['name' => (string) ($shipTo->district ?? '')],
                'district' => ['name' => ''],
                'addressLine1' => $this->buildAddressLine($shipTo),
            ],
            'recipientPerson' => trim($shipTo->name ?? ''),
            'recipientPersonPhone1' => $phone,
        ];

        if ($isCod) {
            $data['deliveryAmountList'] = $this->buildDeliveryAmountList();
        } else {
            $data['currentXDock'] = [
                'abbreviationCode' => $this->getCurrentXDockCode(),
            ];
        }

        $data['deliveryContent'] = $this->buildDeliveryContent($packages, $customerDeliveryNo, $desi);

        return $data;
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function createResponse(array $data): ResponseInterface
    {
        return $this->response = new CreateShipmentResponse($this, $data);
    }

    /**
     * The collection point HepsiJET assigned (companyAddressId); its address
     * fields go as "" when unknown, never left out.
     *
     * @return array<string, mixed>
     */
    private function buildSenderAddress(?Address $address): array
    {
        return [
            'companyAddressId' => $this->getCompanyAddressId(),
            'country' => ['name' => 'Türkiye'],
            'city' => ['name' => (string) ($address?->city ?? '')],
            'town' => ['name' => (string) ($address?->district ?? '')],
            'district' => ['name' => ''],
            'addressLine1' => $address !== null ? $this->buildAddressLine($address) : '',
        ];
    }

    /**
     * Amounts in kuruş, as strings: 299.90 TL is "29990".
     *
     * @return list<array{amount: string, description: string, type: string, currency: string}>
     */
    private function buildDeliveryAmountList(): array
    {
        $amount = $this->getCodAmount();

        if ($amount <= 0) {
            throw new InvalidRequestException('HepsiJet: kapıda ödeme tutarı bulunamadı.');
        }

        if ($amount > self::MAX_COD_AMOUNT) {
            throw new InvalidRequestException(sprintf(
                'HepsiJet kapıda ödemede en fazla %s TL tahsil eder; bu gönderi %s TL.',
                number_format(self::MAX_COD_AMOUNT, 2, ',', '.'),
                number_format($amount, 2, ',', '.'),
            ));
        }

        return [[
            'amount' => (string) (int) round($amount * 100),
            'description' => 'Ürün Bedeli',
            'type' => 'PRODUCT_AMOUNT',
            'currency' => 'TRY',
        ]];
    }

    /**
     * One line per product from `contents`; without it a single line for the
     * whole parcel, since the block is required on every outgoing delivery.
     *
     * @param Package[] $packages
     * @return list<array{sku: string, description: string, desi: float, quantity: int, indivisibleQuantity: bool}>
     */
    private function buildDeliveryContent(array $packages, string $customerDeliveryNo, float $totalDesi): array
    {
        $contents = $this->getContents() ?? [];

        if ($contents === []) {
            $description = $packages[0]->description ?? null;

            return [[
                'sku' => $customerDeliveryNo,
                'description' => $description !== null && $description !== '' ? $description : 'Ürün',
                'desi' => $totalDesi,
                'quantity' => 1,
                'indivisibleQuantity' => false,
            ]];
        }

        $units = array_sum(array_map(fn (array $line): int => max(1, (int) $line['quantity']), $contents));

        return array_map(function (array $line) use ($totalDesi, $units): array {
            $desi = isset($line['desi']) && $line['desi'] > 0 ? (float) $line['desi'] : $totalDesi / max(1, $units);

            return [
                'sku' => (string) $line['sku'],
                'description' => (string) $line['description'],
                'desi' => round($desi, 2),
                'quantity' => max(1, (int) $line['quantity']),
                'indivisibleQuantity' => (bool) ($line['indivisibleQuantity'] ?? false),
            ];
        }, array_values($contents));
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
    private function calculateTotalDesi(array $packages): float
    {
        $total = 0.0;

        foreach ($packages as $package) {
            $total += ($package->getDesi() ?? 0.0) * $package->quantity;
        }

        return $total;
    }

    private function formatDesi(float $desi): string
    {
        return rtrim(rtrim(number_format($desi, 2, '.', ''), '0'), '.');
    }

    private function buildAddressLine(Address $address): string
    {
        return implode(' ', array_filter([$address->street1, $address->street2]));
    }

    /**
     * A Turkish mobile number as HepsiJET wants it: "05xxxxxxxxx".
     */
    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';

        if (str_starts_with($digits, '90') && strlen($digits) === 12) {
            $digits = substr($digits, 2);
        }

        if (strlen($digits) === 10) {
            $digits = '0' . $digits;
        }

        return $digits;
    }

    /**
     * The last word is the surname ("Emine Defne Gökmen" → "Emine Defne", "Gökmen").
     *
     * @return array{0: string, 1: string}
     */
    private function splitName(string $fullName): array
    {
        $parts = preg_split('/\s+/', trim($fullName)) ?: [];

        if (count($parts) < 2) {
            return [trim($fullName), ''];
        }

        $lastName = array_pop($parts);

        return [implode(' ', $parts), $lastName];
    }

    private static function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
