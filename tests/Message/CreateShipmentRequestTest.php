<?php

declare(strict_types=1);

use Omniship\Common\Address;
use Omniship\Common\Enum\PaymentType;
use Omniship\Common\Exception\InvalidRequestException;
use Omniship\Common\Package;
use Omniship\HepsiJet\Message\CreateShipmentRequest;
use Omniship\HepsiJet\Message\CreateShipmentResponse;

use function Omniship\HepsiJet\Tests\createMockHttpClient;
use function Omniship\HepsiJet\Tests\createMockRequestFactory;
use function Omniship\HepsiJet\Tests\createMockStreamFactory;

beforeEach(function () {
    $this->request = new CreateShipmentRequest(
        createMockHttpClient(json_encode([
            'status' => 'OK',
            'data' => ['customerDeliveryNo' => 'TSTCMP123456789'],
            'message' => null,
        ])),
        createMockRequestFactory(),
        createMockStreamFactory(),
    );
    $this->request->initialize([
        'username' => 'test-user',
        'password' => 'test-pass',
        'companyName' => 'TestCompany',
        'abbreviationCode' => 'TSTCMP',
        'companyAddressId' => 'ADDR-001',
        'currentXDockCode' => 'XD_TEST',
        'testMode' => true,
        'customerDeliveryNo' => 'TSTCMP123456789',
        'shipTo' => new Address(
            name: 'Mehmet Demir',
            street1: 'Kızılay Mah. 123. Sok. No:5',
            city: 'Ankara',
            district: 'Çankaya',
            postalCode: '06420',
            phone: '+905559876543',
            email: 'mehmet@example.com',
        ),
        'shipFrom' => new Address(
            name: 'Ahmet Yılmaz',
            street1: 'Atatürk Cad. No:42',
            city: 'İstanbul',
            district: 'Kadıköy',
        ),
        'packages' => [
            new Package(
                weight: 2.5,
                length: 30,
                width: 20,
                height: 15,
                description: 'Test product',
            ),
        ],
    ]);
});

it('builds correct request data structure', function () {
    $data = $this->request->getData();

    expect($data)->toHaveKey('company')
        ->and($data['company']['name'])->toBe('TestCompany')
        ->and($data['company']['abbreviationCode'])->toBe('TSTCMP')
        ->and($data)->toHaveKey('delivery')
        ->and($data)->toHaveKey('currentXDock')
        ->and($data['currentXDock']['abbreviationCode'])->toBe('XD_TEST');
});

it('builds delivery fields as the documentation lists them', function () {
    $data = $this->request->getData();
    $delivery = $data['delivery'];

    expect($delivery['customerDeliveryNo'])->toBe('TSTCMP123456789')
        ->and($delivery['customerOrderId'])->toBe('TSTCMP123456789')
        ->and($delivery['totalParcels'])->toBe('1')
        ->and($delivery['desi'])->toBe('3')
        ->and($delivery['deliverySlotOriginal'])->toBe('0')
        ->and($delivery['deliveryDateOriginal'])->toBe(date('Y-m-d'))
        ->and($delivery['deliveryType'])->toBe('RETAIL')
        ->and($delivery['recipientPerson'])->toBe('Mehmet Demir')
        ->and($delivery['recipientPersonPhone1'])->toBe('05559876543')
        ->and($delivery['product']['productCode'])->toBe('HX_STD')
        ->and($delivery)->not->toHaveKeys(['weight', 'width', 'height', 'length', 'deliveryTotalPrice', 'deliveryContent']);
});

it('builds the receiver with a fresh UUID and empty optional fields', function () {
    $receiver = $this->request->getData()['delivery']['receiver'];
    $again = $this->request->getData()['delivery']['receiver'];

    expect($receiver['firstName'])->toBe('Mehmet')
        ->and($receiver['lastName'])->toBe('Demir')
        ->and($receiver['phone1'])->toBe('05559876543')
        ->and($receiver['phone2'])->toBe('')
        ->and($receiver['email'])->toBe('mehmet@example.com')
        ->and($receiver['companyCustomerId'])->toMatch('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/')
        ->and($again['companyCustomerId'])->not->toBe($receiver['companyCustomerId']);
});

it('takes the last word as the surname', function () {
    $this->request->setShipTo(new Address(name: 'Emine Defne Gökmen', street1: 'X', city: 'Ankara', district: 'Çankaya', phone: '05551112233'));

    $receiver = $this->request->getData()['delivery']['receiver'];

    expect($receiver['firstName'])->toBe('Emine Defne')
        ->and($receiver['lastName'])->toBe('Gökmen')
        ->and($receiver['email'])->toBe('');
});

it('puts deliveryContent at the root, one line per product', function () {
    $this->request->setContents([
        ['sku' => 'SKU-1', 'description' => 'Gözlük', 'quantity' => 2, 'desi' => 1.5],
        ['sku' => 'SKU-2', 'description' => 'Kılıf', 'quantity' => 1],
    ]);

    $data = $this->request->getData();

    expect($data['deliveryContent'])->toBe([
        ['sku' => 'SKU-1', 'description' => 'Gözlük', 'desi' => 1.5, 'quantity' => 2, 'indivisibleQuantity' => false],
        ['sku' => 'SKU-2', 'description' => 'Kılıf', 'desi' => 1.0, 'quantity' => 1, 'indivisibleQuantity' => false],
    ]);
});

it('sends one content line for the parcel when no products are given', function () {
    $content = $this->request->getData()['deliveryContent'];

    expect($content)->toBe([
        ['sku' => 'TSTCMP123456789', 'description' => 'Test product', 'desi' => 3.0, 'quantity' => 1, 'indivisibleQuantity' => false],
    ]);
});

it('counts parcels and desi over every package, at least 1 desi', function () {
    $this->request->setPackages([
        new Package(weight: 0.1, length: 5, width: 5, height: 5),
        new Package(weight: 0.1, length: 5, width: 5, height: 5),
    ]);

    $delivery = $this->request->getData()['delivery'];

    expect($delivery['totalParcels'])->toBe('2')
        ->and($delivery['desi'])->toBe('1');
});

it('turns a cash on delivery order into POD without currentXDock', function () {
    $this->request->setPaymentType(PaymentType::RECEIVER);
    $this->request->setCodAmount(299.9);

    $data = $this->request->getData();

    expect($data['serviceType'])->toBe(['POD'])
        ->and($data)->not->toHaveKey('currentXDock')
        ->and($data['deliveryAmountList'])->toBe([
            ['amount' => '29990', 'description' => 'Ürün Bedeli', 'type' => 'PRODUCT_AMOUNT', 'currency' => 'TRY'],
        ]);
});

it('refuses cash on delivery above 7000 TL', function () {
    $this->request->setPaymentType(PaymentType::RECEIVER);
    $this->request->setCodAmount(7000.01);

    $this->request->getData();
})->throws(\Omniship\Common\Exception\InvalidRequestException::class, '7.000,00');

it('marks a parcel over 41 desi as XL', function () {
    $this->request->setPackages([new Package(weight: 30, length: 70, width: 50, height: 40)]);

    $data = $this->request->getData();

    expect($data['serviceType'])->toBe(['TMH'])
        ->and($data['delivery']['desi'])->toBe('46.67')
        ->and($data)->toHaveKey('currentXDock');
});

it('keeps customerOrderId to 25 characters for the label', function () {
    $this->request->setCustomerOrderId(str_repeat('A', 30));

    expect($this->request->getData()['delivery']['customerOrderId'])->toBe(str_repeat('A', 25));
});

it('sets custom delivery type', function () {
    $this->request->setDeliveryType('EXPRESS');

    $data = $this->request->getData();

    expect($data['delivery']['deliveryType'])->toBe('EXPRESS');
});

it('sets custom product code', function () {
    $this->request->setProductCode('HX_SD');

    $data = $this->request->getData();

    expect($data['delivery']['product']['productCode'])->toBe('HX_SD');
});

it('sends Yarın Kapında with slot 0', function () {
    $this->request->setProductCode(CreateShipmentRequest::PRODUCT_DELIVERED_TOMORROW);

    $data = $this->request->getData();

    expect($data['delivery']['product']['productCode'])->toBe('HJ_DT')
        ->and($data['delivery']['deliverySlotOriginal'])->toBe('0');
});

it('sends a same-day slot as given', function () {
    $this->request->setProductCode(CreateShipmentRequest::PRODUCT_SAME_DAY)->setDeliverySlot(3);

    expect($this->request->getData()['delivery']['deliverySlotOriginal'])->toBe('3');
});

it('ships from another warehouse with its own address id and hub', function () {
    $this->request->setCompanyAddressId('ADDR-002')->setCurrentXDockCode('XD_OTHER');

    $data = $this->request->getData();

    expect($data['delivery']['senderAddress']['companyAddressId'])->toBe('ADDR-002')
        ->and($data['currentXDock']['abbreviationCode'])->toBe('XD_OTHER');
});

it('throws when required parameters are missing', function () {
    $request = new CreateShipmentRequest(
        createMockHttpClient(),
        createMockRequestFactory(),
        createMockStreamFactory(),
    );
    $request->initialize([]);

    $request->getData();
})->throws(\Omniship\Common\Exception\InvalidRequestException::class);

it('sends and returns CreateShipmentResponse', function () {
    $response = $this->request->send();

    expect($response)->toBeInstanceOf(CreateShipmentResponse::class)
        ->and($response->isSuccessful())->toBeTrue();
});

it('sends the collection point\'s neighbourhood with the sender address', function () {
    $this->request->setShipFromNeighbourhood('DEĞİRMİÇEM');

    $sender = $this->request->getData()['delivery']['senderAddress'];

    expect($sender['companyAddressId'])->toBe('ADDR-001')
        ->and($sender['city']['name'])->toBe('İstanbul')
        ->and($sender['town']['name'])->toBe('Kadıköy')
        ->and($sender['district']['name'])->toBe('DEĞİRMİÇEM');
});

describe('a return (RETURNED)', function () {
    beforeEach(function () {
        // The customer hands the parcel over (shipFrom); the shop's return
        // warehouse receives it (shipTo).
        $this->request->setDeliveryType('RETURNED');
        $this->request->setProductCode('HX_ND');
        $this->request->setDeliverySlot(2);
        $this->request->setShipFrom(new Address(
            name: 'Mehmet Demir',
            street1: 'Kızılay Mah. 123. Sok. No:5',
            city: 'Ankara',
            district: 'Çankaya',
            phone: '+905559876543',
            email: 'mehmet@example.com',
        ));
        $this->request->setShipFromNeighbourhood('KIZILAY');
        $this->request->setShipTo(new Address(
            name: 'Depo İade',
            street1: 'Atatürk Cad. No:42',
            city: 'Gaziantep',
            district: 'Şehitkamil',
            phone: '05321112233',
        ));
        $this->request->setShipToNeighbourhood('DEĞİRMİÇEM');
    });

    it('swaps the addresses as the documentation describes', function () {
        $this->request->setDeliveryDate('2026-12-14')->setReturnAddressId('RETURN-WH-1');
        $delivery = $this->request->getData()['delivery'];

        expect($delivery['deliveryType'])->toBe('RETURNED')
            ->and($delivery['deliveryDateOriginal'])->toBe('2026-12-14')
            ->and($delivery['deliverySlotOriginal'])->toBe('0')
            ->and($delivery['product']['productCode'])->toBe('HX_STD')
            ->and($delivery['senderAddress']['companyAddressId'])->toMatch('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/')
            ->and($delivery['senderAddress']['city']['name'])->toBe('Ankara')
            ->and($delivery['senderAddress']['district']['name'])->toBe('KIZILAY')
            ->and($delivery['receiver']['firstName'])->toBe('Mehmet')
            ->and($delivery['receiver']['lastName'])->toBe('Demir')
            ->and($delivery['receiver']['phone1'])->toBe('05559876543')
            ->and($delivery['recipientAddress']['companyAddressId'])->toBe('RETURN-WH-1')
            ->and($delivery['recipientAddress']['city']['name'])->toBe('Gaziantep')
            ->and($delivery['recipientAddress']['district']['name'])->toBe('DEĞİRMİÇEM')
            ->and($delivery['recipientPerson'])->toBe('Depo İade')
            ->and($delivery['recipientPersonPhone1'])->toBe('05321112233');
    });

    it('leaves deliveryContent out and keeps the X-Dock', function () {
        $this->request->setDeliveryDate('2026-12-14');
        $data = $this->request->getData();

        expect($data)->not->toHaveKey('deliveryContent')
            ->and($data['currentXDock']['abbreviationCode'])->toBe('XD_TEST');
    });

    it('returns to the collection point when no return address id is set', function () {
        $this->request->setDeliveryDate('2026-12-14');

        expect($this->request->getData()['delivery']['recipientAddress']['companyAddressId'])->toBe('ADDR-001');
    });

    it('needs a pickup date', function () {
        $this->request->getData();
    })->throws(InvalidRequestException::class);

    it('refuses cash on delivery', function () {
        $this->request->setDeliveryDate('2026-12-14');
        $this->request->setPaymentType(PaymentType::RECEIVER);
        $this->request->setCodAmount(100);

        $this->request->getData();
    })->throws(InvalidRequestException::class);
});
