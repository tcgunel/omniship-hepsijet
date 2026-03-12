<?php

declare(strict_types=1);

use Omniship\Common\Address;
use Omniship\Common\Enum\PaymentType;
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

it('builds delivery fields correctly', function () {
    $data = $this->request->getData();
    $delivery = $data['delivery'];

    expect($delivery['customerDeliveryNo'])->toBe('TSTCMP123456789')
        ->and($delivery['customerOrderId'])->toBe('TSTCMP123456789')
        ->and($delivery['totalParcels'])->toBe(1)
        ->and($delivery['weight'])->toBe(2.5)
        ->and($delivery['deliveryType'])->toBe('RETAIL')
        ->and($delivery['recipientPerson'])->toBe('Mehmet Demir')
        ->and($delivery['recipientPersonPhone1'])->toBe('5559876543')
        ->and($delivery['product']['productCode'])->toBe('HX_STD');
});

it('builds receiver correctly', function () {
    $data = $this->request->getData();
    $receiver = $data['delivery']['receiver'];

    expect($receiver['firstName'])->toBe('Mehmet')
        ->and($receiver['lastName'])->toBe('Demir')
        ->and($receiver['phone1'])->toBe('5559876543')
        ->and($receiver['email'])->toBe('mehmet@example.com');
});

it('builds recipient address with nested location objects', function () {
    $data = $this->request->getData();
    $address = $data['delivery']['recipientAddress'];

    expect($address['city']['name'])->toBe('Ankara')
        ->and($address['town']['name'])->toBe('Çankaya')
        ->and($address['country']['name'])->toBe('Türkiye')
        ->and($address['addressLine1'])->toContain('Kızılay');
});

it('builds sender address with companyAddressId', function () {
    $data = $this->request->getData();
    $senderAddress = $data['delivery']['senderAddress'];

    expect($senderAddress['companyAddressId'])->toBe('ADDR-001')
        ->and($senderAddress['city']['name'])->toBe('İstanbul')
        ->and($senderAddress['town']['name'])->toBe('Kadıköy');
});

it('builds delivery content from packages', function () {
    $data = $this->request->getData();
    $content = $data['delivery']['deliveryContent'];

    expect($content)->toHaveCount(1)
        ->and($content[0]['description'])->toBe('Test product')
        ->and($content[0]['quantity'])->toBe(1);
});

it('handles multiple packages', function () {
    $this->request->setPackages([
        new Package(weight: 1.0, length: 10, width: 10, height: 10, description: 'Package 1'),
        new Package(weight: 2.0, length: 20, width: 20, height: 20, description: 'Package 2'),
    ]);

    $data = $this->request->getData();

    expect($data['delivery']['totalParcels'])->toBe(2)
        ->and($data['delivery']['weight'])->toBe(3.0)
        ->and($data['delivery']['deliveryContent'])->toHaveCount(2);
});

it('normalizes phone number by removing country code', function () {
    $data = $this->request->getData();

    expect($data['delivery']['recipientPersonPhone1'])->toBe('5559876543');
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
