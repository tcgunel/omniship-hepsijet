<?php

declare(strict_types=1);

use Omniship\HepsiJet\Message\CancelShipmentRequest;
use Omniship\HepsiJet\Message\CancelShipmentResponse;

use function Omniship\HepsiJet\Tests\createMockHttpClient;
use function Omniship\HepsiJet\Tests\createMockRequestFactory;
use function Omniship\HepsiJet\Tests\createMockStreamFactory;

function createHepsiJetCancelResponseWith(array $data): CancelShipmentResponse
{
    $request = new CancelShipmentRequest(
        createMockHttpClient(),
        createMockRequestFactory(),
        createMockStreamFactory(),
    );

    return new CancelShipmentResponse($request, $data);
}

it('parses successful cancel response', function () {
    $response = createHepsiJetCancelResponseWith([
        'status' => 'OK',
        'data' => null,
        'message' => null,
    ]);

    expect($response->isSuccessful())->toBeTrue()
        ->and($response->isCancelled())->toBeTrue()
        ->and($response->getCode())->toBe('OK');
});

it('parses failed cancel response', function () {
    $response = createHepsiJetCancelResponseWith([
        'status' => 'ERROR',
        'data' => null,
        'message' => 'Shipment already delivered',
    ]);

    expect($response->isSuccessful())->toBeFalse()
        ->and($response->isCancelled())->toBeFalse()
        ->and($response->getMessage())->toBe('Shipment already delivered')
        ->and($response->getCode())->toBe('ERROR');
});

it('returns raw data', function () {
    $data = ['status' => 'OK', 'data' => null, 'message' => null];
    $response = createHepsiJetCancelResponseWith($data);

    expect($response->getData())->toBe($data);
});
