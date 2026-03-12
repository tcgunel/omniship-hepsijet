<?php

declare(strict_types=1);

use Omniship\HepsiJet\Message\CreateShipmentRequest;
use Omniship\HepsiJet\Message\CreateShipmentResponse;

use function Omniship\HepsiJet\Tests\createMockHttpClient;
use function Omniship\HepsiJet\Tests\createMockRequestFactory;
use function Omniship\HepsiJet\Tests\createMockStreamFactory;

function createHepsiJetShipmentResponseWith(array $data): CreateShipmentResponse
{
    $request = new CreateShipmentRequest(
        createMockHttpClient(),
        createMockRequestFactory(),
        createMockStreamFactory(),
    );

    return new CreateShipmentResponse($request, $data);
}

it('parses successful response', function () {
    $response = createHepsiJetShipmentResponseWith([
        'status' => 'OK',
        'data' => ['customerDeliveryNo' => 'TSTCMP123456789'],
        'message' => null,
    ]);

    expect($response->isSuccessful())->toBeTrue()
        ->and($response->getShipmentId())->toBe('TSTCMP123456789')
        ->and($response->getTrackingNumber())->toBe('TSTCMP123456789')
        ->and($response->getBarcode())->toBe('TSTCMP123456789')
        ->and($response->getCode())->toBe('OK');
});

it('parses error response', function () {
    $response = createHepsiJetShipmentResponseWith([
        'status' => 'ERROR',
        'data' => null,
        'message' => 'Delivery number already exists',
    ]);

    expect($response->isSuccessful())->toBeFalse()
        ->and($response->getMessage())->toBe('Delivery number already exists')
        ->and($response->getShipmentId())->toBeNull()
        ->and($response->getCode())->toBe('ERROR');
});

it('returns null label since HepsiJet requires separate label call', function () {
    $response = createHepsiJetShipmentResponseWith([
        'status' => 'OK',
        'data' => ['customerDeliveryNo' => 'TSTCMP123456789'],
        'message' => null,
    ]);

    expect($response->getLabel())->toBeNull();
});

it('returns null for charge and currency', function () {
    $response = createHepsiJetShipmentResponseWith([
        'status' => 'OK',
        'data' => ['customerDeliveryNo' => 'TSTCMP123456789'],
        'message' => null,
    ]);

    expect($response->getTotalCharge())->toBeNull()
        ->and($response->getCurrency())->toBeNull();
});

it('handles null data payload', function () {
    $response = createHepsiJetShipmentResponseWith([
        'status' => 'OK',
        'data' => null,
        'message' => null,
    ]);

    expect($response->getShipmentId())->toBeNull()
        ->and($response->getBarcode())->toBeNull();
});

it('returns raw data', function () {
    $data = ['status' => 'OK', 'data' => ['customerDeliveryNo' => 'TEST'], 'message' => null];
    $response = createHepsiJetShipmentResponseWith($data);

    expect($response->getData())->toBe($data);
});
