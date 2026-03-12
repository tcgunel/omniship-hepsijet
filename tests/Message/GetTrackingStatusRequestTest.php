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
                    'integrationStatus' => 'DELIVERED',
                    'details' => [],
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

it('builds correct request data with tracking number', function () {
    $data = $this->request->getData();

    expect($data['barcodes'])->toBe(['TSTCMP123456789'])
        ->and($data['isTrackAdded'])->toBeTrue();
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

    expect($data['barcodes'])->toBe(['SHIP-001']);
});

it('allows disabling track details', function () {
    $this->request->setIsTrackAdded(false);

    $data = $this->request->getData();

    expect($data['isTrackAdded'])->toBeFalse();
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
