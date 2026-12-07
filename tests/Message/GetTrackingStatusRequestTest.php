<?php

declare(strict_types=1);

use Omniship\HepsiJet\Message\GetTrackingStatusRequest;
use Omniship\HepsiJet\Message\GetTrackingStatusResponse;

use function Omniship\HepsiJet\Tests\createMockHttpClient;
use function Omniship\HepsiJet\Tests\createMockRequestFactory;
use function Omniship\HepsiJet\Tests\createMockStreamFactory;

beforeEach(function () {
    $this->request = new GetTrackingStatusRequest(
        createMockHttpClient(json_encode([
            'status' => 'OK',
            'data' => [
                [
                    'barcode' => 'TSTCMP123456789',
                    'deliveryStatus' => 'DELIVERED',
                    'transactions' => [],
                ],
            ],
            'message' => null,
        ])),
        createMockRequestFactory(),
        createMockStreamFactory(),
    );
    $this->request->initialize([
        'username' => 'test-user',
        'password' => 'test-pass',
        'testMode' => true,
        'trackingNumber' => 'TSTCMP123456789',
    ]);
});

it('asks getDeliveryTracking for the parcel by its customerDeliveryNo', function () {
    expect($this->request->getData())->toBe([
        'deliveries' => [['customerDeliveryNo' => 'TSTCMP123456789']],
    ]);
});

it('uses shipmentId when trackingNumber is not set', function () {
    $request = new GetTrackingStatusRequest(
        createMockHttpClient(),
        createMockRequestFactory(),
        createMockStreamFactory(),
    );
    $request->initialize([
        'username' => 'test-user',
        'password' => 'test-pass',
        'testMode' => true,
        'shipmentId' => 'SHIP-001',
    ]);

    $data = $request->getData();

    expect($data['deliveries'])->toBe([['customerDeliveryNo' => 'SHIP-001']]);
});

it('throws when neither trackingNumber nor shipmentId is set', function () {
    $request = new GetTrackingStatusRequest(
        createMockHttpClient(),
        createMockRequestFactory(),
        createMockStreamFactory(),
    );
    $request->initialize([
        'username' => 'test-user',
        'password' => 'test-pass',
    ]);

    $request->getData();
})->throws(\Omniship\Common\Exception\InvalidRequestException::class);

it('sends and returns GetTrackingStatusResponse', function () {
    $response = $this->request->send();

    expect($response)->toBeInstanceOf(GetTrackingStatusResponse::class)
        ->and($response->isSuccessful())->toBeTrue();
});
