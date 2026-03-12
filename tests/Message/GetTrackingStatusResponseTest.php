<?php

declare(strict_types=1);

use Omniship\Common\Enum\ShipmentStatus;
use Omniship\HepsiJet\Message\GetTrackingStatusRequest;
use Omniship\HepsiJet\Message\GetTrackingStatusResponse;

use function Omniship\HepsiJet\Tests\createMockHttpClient;
use function Omniship\HepsiJet\Tests\createMockRequestFactory;
use function Omniship\HepsiJet\Tests\createMockStreamFactory;

function createHepsiJetTrackingResponseWith(array $data): GetTrackingStatusResponse
{
    $request = new GetTrackingStatusRequest(
        createMockHttpClient(),
        createMockRequestFactory(),
        createMockStreamFactory(),
    );

    return new GetTrackingStatusResponse($request, $data);
}

it('parses delivered response', function () {
    $response = createHepsiJetTrackingResponseWith([
        'status' => 'OK',
        'data' => [
            [
                'barcode' => 'TSTCMP123456789',
                'integrationStatus' => 'DELIVERED',
                'details' => [
                    [
                        'transactionLocation' => 'Istanbul',
                        'transactionDate' => '2026-03-10T10:30:00',
                        'integrationStatus' => 'ACCEPTED',
                        'deliveredPerson' => null,
                    ],
                    [
                        'transactionLocation' => 'Ankara',
                        'transactionDate' => '2026-03-12T14:20:00',
                        'integrationStatus' => 'DELIVERED',
                        'deliveredPerson' => 'Mehmet Demir',
                    ],
                ],
            ],
        ],
        'message' => null,
    ]);

    expect($response->isSuccessful())->toBeTrue();

    $info = $response->getTrackingInfo();

    expect($info->trackingNumber)->toBe('TSTCMP123456789')
        ->and($info->status)->toBe(ShipmentStatus::DELIVERED)
        ->and($info->carrier)->toBe('HepsiJet')
        ->and($info->signedBy)->toBe('Mehmet Demir')
        ->and($info->events)->toHaveCount(2);
});

it('parses in-transit events', function () {
    $response = createHepsiJetTrackingResponseWith([
        'status' => 'OK',
        'data' => [
            [
                'barcode' => 'TSTCMP123456789',
                'integrationStatus' => 'ACCEPTED',
                'details' => [
                    [
                        'transactionLocation' => 'Istanbul XDock',
                        'transactionDate' => '2026-03-10T08:00:00',
                        'integrationStatus' => 'NEO',
                        'deliveredPerson' => null,
                    ],
                    [
                        'transactionLocation' => 'Istanbul Hub',
                        'transactionDate' => '2026-03-10T12:00:00',
                        'integrationStatus' => 'ACCEPTED',
                        'deliveredPerson' => null,
                    ],
                ],
            ],
        ],
        'message' => null,
    ]);

    $info = $response->getTrackingInfo();

    expect($info->status)->toBe(ShipmentStatus::PICKED_UP)
        ->and($info->events)->toHaveCount(2)
        ->and($info->events[0]->status)->toBe(ShipmentStatus::PRE_TRANSIT)
        ->and($info->events[0]->location)->toBe('Istanbul XDock')
        ->and($info->events[1]->status)->toBe(ShipmentStatus::PICKED_UP);
});

it('parses cancelled status', function () {
    $response = createHepsiJetTrackingResponseWith([
        'status' => 'OK',
        'data' => [
            [
                'barcode' => 'TSTCMP123456789',
                'integrationStatus' => 'CANCELLED',
                'details' => [],
            ],
        ],
        'message' => null,
    ]);

    $info = $response->getTrackingInfo();

    expect($info->status)->toBe(ShipmentStatus::CANCELLED);
});

it('parses deleted status as cancelled', function () {
    $response = createHepsiJetTrackingResponseWith([
        'status' => 'OK',
        'data' => [
            [
                'barcode' => 'TSTCMP123456789',
                'integrationStatus' => 'DELETED',
                'details' => [],
            ],
        ],
        'message' => null,
    ]);

    $info = $response->getTrackingInfo();

    expect($info->status)->toBe(ShipmentStatus::CANCELLED);
});

it('parses failed attempt status', function () {
    $response = createHepsiJetTrackingResponseWith([
        'status' => 'OK',
        'data' => [
            [
                'barcode' => 'TSTCMP123456789',
                'integrationStatus' => 'FAILED_ATTEMPT',
                'details' => [],
            ],
        ],
        'message' => null,
    ]);

    $info = $response->getTrackingInfo();

    expect($info->status)->toBe(ShipmentStatus::FAILURE);
});

it('parses returned status', function () {
    $response = createHepsiJetTrackingResponseWith([
        'status' => 'OK',
        'data' => [
            [
                'barcode' => 'TSTCMP123456789',
                'integrationStatus' => 'RETURNED',
                'details' => [],
            ],
        ],
        'message' => null,
    ]);

    $info = $response->getTrackingInfo();

    expect($info->status)->toBe(ShipmentStatus::RETURNED);
});

it('parses out for delivery status', function () {
    $response = createHepsiJetTrackingResponseWith([
        'status' => 'OK',
        'data' => [
            [
                'barcode' => 'TSTCMP123456789',
                'integrationStatus' => 'OUT_FOR_DELIVERY',
                'details' => [],
            ],
        ],
        'message' => null,
    ]);

    $info = $response->getTrackingInfo();

    expect($info->status)->toBe(ShipmentStatus::OUT_FOR_DELIVERY);
});

it('handles empty data array', function () {
    $response = createHepsiJetTrackingResponseWith([
        'status' => 'OK',
        'data' => [],
        'message' => null,
    ]);

    $info = $response->getTrackingInfo();

    expect($info->trackingNumber)->toBe('')
        ->and($info->status)->toBe(ShipmentStatus::UNKNOWN)
        ->and($info->events)->toBe([]);
});

it('handles error response', function () {
    $response = createHepsiJetTrackingResponseWith([
        'status' => 'ERROR',
        'data' => null,
        'message' => 'Barcode not found',
    ]);

    expect($response->isSuccessful())->toBeFalse()
        ->and($response->getMessage())->toBe('Barcode not found');
});

it('maps all known statuses correctly', function () {
    expect(GetTrackingStatusResponse::mapStatus('NEO'))->toBe(ShipmentStatus::PRE_TRANSIT)
        ->and(GetTrackingStatusResponse::mapStatus('ACCEPTED'))->toBe(ShipmentStatus::PICKED_UP)
        ->and(GetTrackingStatusResponse::mapStatus('OUT_FOR_DELIVERY'))->toBe(ShipmentStatus::OUT_FOR_DELIVERY)
        ->and(GetTrackingStatusResponse::mapStatus('DELIVERED'))->toBe(ShipmentStatus::DELIVERED)
        ->and(GetTrackingStatusResponse::mapStatus('FAILED_ATTEMPT'))->toBe(ShipmentStatus::FAILURE)
        ->and(GetTrackingStatusResponse::mapStatus('RETURNED'))->toBe(ShipmentStatus::RETURNED)
        ->and(GetTrackingStatusResponse::mapStatus('CANCELLED'))->toBe(ShipmentStatus::CANCELLED)
        ->and(GetTrackingStatusResponse::mapStatus('DELETED'))->toBe(ShipmentStatus::CANCELLED)
        ->and(GetTrackingStatusResponse::mapStatus('UNKNOWN_STATUS'))->toBe(ShipmentStatus::UNKNOWN);
});

it('returns null signedBy when no delivered person found', function () {
    $response = createHepsiJetTrackingResponseWith([
        'status' => 'OK',
        'data' => [
            [
                'barcode' => 'TSTCMP123456789',
                'integrationStatus' => 'ACCEPTED',
                'details' => [
                    [
                        'transactionLocation' => 'Hub',
                        'transactionDate' => '2026-03-10T10:00:00',
                        'integrationStatus' => 'ACCEPTED',
                        'deliveredPerson' => null,
                    ],
                ],
            ],
        ],
        'message' => null,
    ]);

    $info = $response->getTrackingInfo();

    expect($info->signedBy)->toBeNull();
});
