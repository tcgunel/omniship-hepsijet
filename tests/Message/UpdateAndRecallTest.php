<?php

declare(strict_types=1);

use Omniship\Common\Exception\InvalidRequestException;

use function Omniship\HepsiJet\Tests\createMockRequestFactory;
use function Omniship\HepsiJet\Tests\createMockStreamFactory;
use function Omniship\HepsiJet\Tests\createRecordingMockHttpClient;

/**
 * @param array<int, \Psr\Http\Message\RequestInterface> $sent
 */
function hepsiJetUpdateCarrier(string $answer, array &$sent): Omniship\HepsiJet\Carrier
{
    return (new Omniship\HepsiJet\Carrier(
        createRecordingMockHttpClient([
            ['body' => '{"status":"OK","data":{"token":"tok-1"}}', 'statusCode' => 200],
            ['body' => $answer, 'statusCode' => 200],
        ], $sent),
        createMockRequestFactory(),
        createMockStreamFactory(),
    ))->initialize(['username' => 'user', 'password' => 'secret', 'testMode' => true]);
}

it('changes the parcel count and desi and returns the new labels', function () {
    $sent = [];
    $answer = json_encode(['status' => 'OK', 'data' => ['customerDeliveryNo' => 'TST1', 'zplBarcodeDTOList' => [
        ['barcodeNo' => 'TST1', 'zplBarcode' => '^XA1^XZ'],
        ['barcodeNo' => 'TST1_2', 'zplBarcode' => '^XA2^XZ'],
    ]]], JSON_THROW_ON_ERROR);

    $response = hepsiJetUpdateCarrier($answer, $sent)->updateParcels(['trackingNumber' => 'TST1', 'parcelDesi' => [2, 3.5]])->send();

    expect((string) $sent[1]->getUri())->toBe('https://integration-apitest.hepsijet.com/delivery-update')
        ->and(json_decode((string) $sent[1]->getBody(), true))->toBe([
            'deliveryUpdateType' => 'TOTAL_PARCEL',
            'customerDeliveryNo' => 'TST1',
            'totalParcelInfo' => ['totalParcel' => 2, 'desi' => [2, 3.5]],
        ])
        ->and($response->isSuccessful())->toBeTrue()
        ->and($response->getLabel()->content)->toBe("^XA1^XZ\n^XA2^XZ");
});

it('refuses a parcel without desi', function () {
    $sent = [];
    hepsiJetUpdateCarrier('{}', $sent)->updateParcels(['trackingNumber' => 'TST1', 'parcelDesi' => [2, 0]])->getData();
})->throws(InvalidRequestException::class);

it('recalls a shipment with an empty JSON object', function () {
    $sent = [];
    $response = hepsiJetUpdateCarrier('{"status":"FAIL","message":"RECALL servisini kullanmak için yetkiniz yoktur."}', $sent)
        ->recallShipment(['trackingNumber' => 'TST1'])->send();

    expect((string) $sent[1]->getUri())->toBe('https://integration-apitest.hepsijet.com/deliveryReturn/externalRecallDeliveryOrder/TST1')
        ->and((string) $sent[1]->getBody())->toBe('{}')
        ->and($response->isSuccessful())->toBeFalse()
        ->and($response->getMessage())->toBe('RECALL servisini kullanmak için yetkiniz yoktur.');
});
