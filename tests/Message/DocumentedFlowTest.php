<?php

declare(strict_types=1);

use Omniship\Common\Address;
use Omniship\Common\Enum\LabelFormat;
use Omniship\Common\Exception\HttpException;
use Omniship\HepsiJet\Message\CreateShipmentRequest;

use function Omniship\HepsiJet\Tests\createMockRequestFactory;
use function Omniship\HepsiJet\Tests\createMockStreamFactory;
use function Omniship\HepsiJet\Tests\createRecordingMockHttpClient;

function hepsiJetRequest(array $responses, array &$sent): CreateShipmentRequest
{
    $request = new CreateShipmentRequest(createRecordingMockHttpClient($responses, $sent), createMockRequestFactory(), createMockStreamFactory());
    $request->initialize([
        'username' => 'user', 'password' => 'secret', 'companyName' => 'TEST', 'abbreviationCode' => 'TST',
        'companyAddressId' => 'addr-1', 'currentXDockCode' => 'XD', 'testMode' => false, 'customerDeliveryNo' => 'TST1001',
        'shipTo' => new Address(name: 'Ali Veli', street1: 'Sokak 1', city: 'Ankara', district: 'Çankaya', phone: '05551112233'),
    ]);

    return $request;
}

const HJ_TOKEN = ['body' => '{"status":"OK","data":{"token":"tok-1"}}', 'statusCode' => 200];

it('gets the token with POST /auth/token, JSON credentials and the integration headers', function () {
    $sent = [];
    hepsiJetRequest([HJ_TOKEN, ['body' => '{"status":"OK","data":{"customerDeliveryNo":"TST1001"}}', 'statusCode' => 200]], $sent)->send();

    [$auth, $create] = $sent;

    expect($auth->getMethod())->toBe('POST')
        ->and((string) $auth->getUri())->toBe('https://integration.hepsijet.com/auth/token')
        ->and(json_decode((string) $auth->getBody(), true))->toBe(['username' => 'user', 'password' => 'secret'])
        ->and($auth->getHeaderLine('X-Origin'))->toBe('integration')
        ->and($auth->getHeaderLine('X-ClientId'))->toBe('hj-integration')
        ->and($auth->hasHeader('Authorization'))->toBeFalse()
        ->and((string) $create->getUri())->toBe('https://integration.hepsijet.com/delivery/sendDeliveryOrderEnhanced')
        ->and($create->getHeaderLine('X-Auth-Token'))->toBe('tok-1')
        ->and($create->getHeaderLine('X-Origin'))->toBe('integration');
});

it('reports a refused login with HepsiJET\'s message', function () {
    $sent = [];
    hepsiJetRequest([['body' => '{"status":"FAIL","message":"Kullanıcı Adı veya Parola Hatalı"}', 'statusCode' => 401]], $sent)->send();
})->throws(HttpException::class, 'Kullanıcı Adı veya Parola Hatalı');

it('returns every parcel\'s ZPL as one label', function () {
    $sent = [];
    $response = hepsiJetRequest([HJ_TOKEN, ['body' => json_encode(['status' => 'OK', 'data' => [
        'customerDeliveryNo' => 'TST1001',
        'zplBarcodeDTOList' => [
            ['zplBarcode' => '^XA^FDone^XZ', 'trackingUrl' => 'https://hepsijet.com/gonderi-takibi/TST1001'],
            ['zplBarcode' => '^XA^FDtwo^XZ'],
        ],
    ]]), 'statusCode' => 200]], $sent)->send();

    $label = $response->getLabel();

    expect($response->isSuccessful())->toBeTrue()
        ->and($response->getTrackingNumber())->toBe('TST1001')
        ->and($label->format)->toBe(LabelFormat::ZPL)
        ->and($label->content)->toBe("^XA^FDone^XZ\n^XA^FDtwo^XZ")
        ->and($response->getTrackingUrl())->toBe('https://hepsijet.com/gonderi-takibi/TST1001');
});

it('names the detail status of a refused shipment', function () {
    $sent = [];
    $response = hepsiJetRequest([HJ_TOKEN, ['body' => '{"status":"FAIL","detailStatus":"BARCODE_EXIST","message":"Gönderi numarası sistemde kayıtlı."}', 'statusCode' => 409]], $sent)->send();

    expect($response->isSuccessful())->toBeFalse()
        ->and($response->getMessage())->toBe('Gönderi numarası sistemde kayıtlı. (BARCODE_EXIST)')
        ->and($response->getLabel())->toBeNull();
});

it('turns a non-JSON answer into a failure instead of an exception', function () {
    $sent = [];
    $response = hepsiJetRequest([HJ_TOKEN, ['body' => '404 page not found', 'statusCode' => 404]], $sent)->send();

    expect($response->isSuccessful())->toBeFalse()
        ->and($response->getMessage())->toBe('404 page not found');
});
