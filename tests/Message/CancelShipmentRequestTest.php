<?php

declare(strict_types=1);

use Omniship\HepsiJet\Message\CancelShipmentRequest;
use Omniship\HepsiJet\Message\CancelShipmentResponse;

use function Omniship\HepsiJet\Tests\createMockHttpClient;
use function Omniship\HepsiJet\Tests\createMockRequestFactory;
use function Omniship\HepsiJet\Tests\createMockStreamFactory;

beforeEach(function () {
    $this->request = new CancelShipmentRequest(
        createMockHttpClient(json_encode([
            'status' => 'OK',
            'data' => null,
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

it('builds correct request data', function () {
    $data = $this->request->getData();

    expect($data['deleteReason'])->toBe('IPTAL');
});

it('allows custom delete reason', function () {
    $this->request->setDeleteReason('MUSTERI_IPTALI');

    $data = $this->request->getData();

    expect($data['deleteReason'])->toBe('MUSTERI_IPTALI');
});

it('uses shipmentId when trackingNumber is not set', function () {
    $request = new CancelShipmentRequest(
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

    expect($data['deleteReason'])->toBe('IPTAL');
});

it('throws when neither trackingNumber nor shipmentId is set', function () {
    $request = new CancelShipmentRequest(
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

it('sends and returns CancelShipmentResponse', function () {
    $response = $this->request->send();

    expect($response)->toBeInstanceOf(CancelShipmentResponse::class)
        ->and($response->isSuccessful())->toBeTrue();
});
