<?php

declare(strict_types=1);

use Omniship\Common\Enum\ShipmentStatus;
use Omniship\HepsiJet\Message\GetTrackingStatusRequest;
use Omniship\HepsiJet\Message\GetTrackingStatusResponse;

use function Omniship\HepsiJet\Tests\createMockHttpClient;
use function Omniship\HepsiJet\Tests\createMockRequestFactory;
use function Omniship\HepsiJet\Tests\createMockStreamFactory;
use function Omniship\HepsiJet\Tests\createRecordingMockHttpClient;

function createHepsiJetTrackingResponseWith(array $data): GetTrackingStatusResponse
{
    $request = new GetTrackingStatusRequest(
        createMockHttpClient(),
        createMockRequestFactory(),
        createMockStreamFactory(),
    );

    return new GetTrackingStatusResponse($request, $data);
}

/**
 * HepsiJET's documented getDeliveryTracking answer for a delivered parcel
 * (names shortened, company block trimmed).
 */
function hepsiJetDeliveredParcel(): array
{
    return [
        'status' => 'OK',
        'data' => [[
            'arrivalBranch' => 'Osmaniye Dağıtım Merkezi',
            'customerDeliveryNo' => 'HJT1000000001',
            'barcode' => 'HJT1000000001',
            'deliveryType' => 'RETAIL',
            'currentLocation' => 'Alıcıda',
            'lastTransaction' => 'Teslim edildi - Mehmet K*** (Kendisi)',
            'deliveredPerson' => 'Mehmet K***',
            'deliveredDate' => '2023-02-14T18:01:09+03:00',
            'deliveryStatus' => 'DELIVERED',
            'operationStatus' => 'IN_RECIPIENT',
            'transactionType' => 'DELIVERY_ATTEMPT',
            'transactions' => [
                ['deliveryStatus' => 'COLLECTED', 'operationStatus' => 'IN_DELIVERY_TRANSIT', 'transactionType' => 'TAKE_CUSTODY', 'transactionDateTime' => '2023-02-14T18:00:35+03:00', 'location' => 'Dağıtım Aracında', 'transaction' => 'Gönderi Alındı'],
                ['deliveryStatus' => 'TRANSFERRING_COLLECT', 'operationStatus' => 'IN_RING_TRANSIT', 'transactionType' => 'APPROVE_RING_DEPART', 'transactionDateTime' => '2023-02-14T18:00:38+03:00', 'location' => 'Transfer Aracında', 'transaction' => 'Transfer merkezine gönderiliyor'],
                ['deliveryStatus' => 'TRANSFERRING_COLLECT', 'operationStatus' => 'IN_RING_VEHICLE', 'transactionType' => 'APPROVE_RING_ARRIVE', 'transactionDateTime' => '2023-02-14T18:00:41+03:00', 'location' => 'Transfer Aracında', 'transaction' => 'Transfer merkezine ulaştı'],
                ['deliveryStatus' => 'READY', 'operationStatus' => 'IN_XDOCK', 'transactionType' => 'UNLOAD_RING_VEHICLE', 'transactionDateTime' => '2023-02-14T18:00:51+03:00', 'location' => 'Adana Tm Aktarma Merkezi', 'transaction' => 'Teslimat Şubesine Gönderiliyor'],
                ['deliveryStatus' => 'WAITING_FOR_DISPATCH', 'operationStatus' => 'IN_XDOCK', 'transactionType' => 'UNLOAD_RING_VEHICLE', 'transactionDateTime' => '2023-02-14T18:00:58+03:00', 'location' => 'Osmaniye Dağıtım Merkezi', 'transaction' => 'Teslimat birimine ulaştı'],
                ['deliveryStatus' => 'DELIVERING', 'operationStatus' => 'IN_DELIVERY_TRANSIT', 'transactionType' => 'APPROVE_COURIER_DEPART', 'transactionDateTime' => '2023-02-14T18:01:07+03:00', 'location' => 'Dağıtım Aracında', 'transaction' => 'Dağıtıma çıktı'],
                ['deliveryStatus' => 'DELIVERED', 'operationStatus' => 'IN_RECIPIENT', 'transactionType' => 'DELIVERY_ATTEMPT', 'transactionDateTime' => '2023-02-14T18:01:09+03:00', 'location' => 'Alıcıda', 'deliveredPerson' => 'Mehmet K*** (Kendisi)', 'transaction' => 'Teslim edildi - Mehmet K*** (Kendisi)'],
            ],
            'productName' => 'Standart Teslimat',
            'deliveryDatePromised' => '2023-02-18T23:59:59+03:00',
            'addressChanged' => false,
        ]],
    ];
}

it('reads the documented history of a delivered parcel', function () {
    $response = createHepsiJetTrackingResponseWith(hepsiJetDeliveredParcel());

    expect($response->isSuccessful())->toBeTrue();

    $info = $response->getTrackingInfo();

    expect($info->trackingNumber)->toBe('HJT1000000001')
        ->and($info->status)->toBe(ShipmentStatus::DELIVERED)
        ->and($info->carrier)->toBe('HepsiJet')
        ->and($info->serviceName)->toBe('Standart Teslimat')
        ->and($info->signedBy)->toBe('Mehmet K***')
        ->and($info->estimatedDelivery?->format('Y-m-d'))->toBe('2023-02-18')
        ->and(array_map(static fn ($e) => $e->status, $info->events))->toBe([
            ShipmentStatus::PICKED_UP,
            ShipmentStatus::IN_TRANSIT,
            ShipmentStatus::IN_TRANSIT,
            ShipmentStatus::IN_TRANSIT,
            ShipmentStatus::IN_TRANSIT,
            ShipmentStatus::OUT_FOR_DELIVERY,
            ShipmentStatus::DELIVERED,
        ]);

    $first = $info->events[0];

    expect($first->description)->toBe('Gönderi Alındı')
        ->and($first->location)->toBe('Dağıtım Aracında')
        ->and($first->occurredAt->format(DATE_ATOM))->toBe('2023-02-14T18:00:35+03:00');
});

it('has nothing to report before a courier scans the parcel', function () {
    $info = createHepsiJetTrackingResponseWith(['status' => 'OK'])->getTrackingInfo();

    expect($info->status)->toBe(ShipmentStatus::UNKNOWN)
        ->and($info->events)->toBe([]);
});

it('reports a barcode HepsiJET does not know as a failure', function () {
    // The live answer for a barcode that was never booked or was deleted.
    $response = createHepsiJetTrackingResponseWith([
        'status' => 'FAIL',
        'detailStatus' => 'DELIVERY_BARCODE_NOT_FOUND',
        'message' => 'Gönderi numarası bulunamadı.',
    ]);

    expect($response->isSuccessful())->toBeFalse()
        ->and($response->getCode())->toBe('DELIVERY_BARCODE_NOT_FOUND')
        ->and($response->getMessage())->toBe('Gönderi numarası bulunamadı.');
});

it('leaves out a scan without a readable time and orders the rest', function () {
    $info = createHepsiJetTrackingResponseWith([
        'status' => 'OK',
        'data' => [[
            'barcode' => 'HJT1',
            'deliveryStatus' => 'DELIVERING',
            'transactions' => [
                ['deliveryStatus' => 'DELIVERING', 'transactionDateTime' => '2026-03-11T09:00:00+03:00', 'transaction' => 'Dağıtıma çıktı'],
                ['deliveryStatus' => 'READY', 'transactionDateTime' => '', 'transaction' => 'Teslimat Şubesine Gönderiliyor'],
                ['deliveryStatus' => 'COLLECTED', 'transactionDateTime' => '2026-03-10T15:00:00+03:00'],
            ],
        ]],
    ])->getTrackingInfo();

    expect($info->status)->toBe(ShipmentStatus::OUT_FOR_DELIVERY)
        ->and($info->events)->toHaveCount(2)
        ->and($info->events[0]->status)->toBe(ShipmentStatus::PICKED_UP)
        ->and($info->events[0]->description)->toBe('COLLECTED')
        ->and($info->events[1]->status)->toBe(ShipmentStatus::OUT_FOR_DELIVERY);
});

it('maps HepsiJET delivery statuses', function (string $code, ShipmentStatus $status) {
    expect(GetTrackingStatusResponse::mapStatus($code))->toBe($status);
})->with([
    ['NEO', ShipmentStatus::PRE_TRANSIT],
    ['COLLECTED', ShipmentStatus::PICKED_UP],
    ['ACCEPTED', ShipmentStatus::PICKED_UP],
    ['TRANSFERRING_COLLECT', ShipmentStatus::IN_TRANSIT],
    ['READY', ShipmentStatus::IN_TRANSIT],
    ['WAITING_FOR_DISPATCH', ShipmentStatus::IN_TRANSIT],
    ['DELIVERING', ShipmentStatus::OUT_FOR_DELIVERY],
    ['DELIVERED', ShipmentStatus::DELIVERED],
    ['UNDELIVERED', ShipmentStatus::FAILURE],
    ['RETURNED', ShipmentStatus::RETURNED],
    ['DELETED', ShipmentStatus::CANCELLED],
    ['SOMETHING_NEW', ShipmentStatus::UNKNOWN],
]);

it('posts to deliveryTransaction/getDeliveryTracking with the token', function () {
    $sent = [];
    $request = new GetTrackingStatusRequest(
        createRecordingMockHttpClient([
            ['body' => '{"status":"OK","data":{"token":"tok-1"}}', 'statusCode' => 200],
            ['body' => json_encode(hepsiJetDeliveredParcel()), 'statusCode' => 200],
        ], $sent),
        createMockRequestFactory(),
        createMockStreamFactory(),
    );
    $request->initialize(['username' => 'user', 'password' => 'secret', 'testMode' => false, 'trackingNumber' => 'HJT1000000001']);

    $response = $request->send();

    [, $track] = $sent;

    expect((string) $track->getUri())->toBe('https://integration.hepsijet.com/deliveryTransaction/getDeliveryTracking')
        ->and($track->getMethod())->toBe('POST')
        ->and($track->getHeaderLine('X-Auth-Token'))->toBe('tok-1')
        ->and(json_decode((string) $track->getBody(), true))->toBe(['deliveries' => [['customerDeliveryNo' => 'HJT1000000001']]])
        ->and($response->getTrackingInfo()->status)->toBe(ShipmentStatus::DELIVERED);
});
