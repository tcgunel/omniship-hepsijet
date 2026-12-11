<?php

declare(strict_types=1);

use Omniship\HepsiJet\Message\GetAvailableDeliveryDatesRequest;

use function Omniship\HepsiJet\Tests\createMockRequestFactory;
use function Omniship\HepsiJet\Tests\createMockStreamFactory;
use function Omniship\HepsiJet\Tests\createRecordingMockHttpClient;

/**
 * The test environment's answer for Adana / Seyhan (2026-12-11), trimmed:
 * three hubs serve the town.
 */
function hepsiJetDatesAnswer(): string
{
    return json_encode(['status' => 'OK', 'data' => [[
        'cityName' => 'Adana',
        'towns' => [[
            'townName' => 'SEYHAN',
            'xDock' => [
                ['xDockName' => 'GÜRSELPAŞA', 'days' => [
                    ['date' => '2026-12-13', 'returnedLimit' => 0, 'tmhReturnedCapacity' => 0],
                    ['date' => '2026-12-12', 'returnedLimit' => 1000000, 'tmhReturnedCapacity' => 0],
                ]],
                ['xDockName' => 'SEYHAN', 'days' => [
                    ['date' => '2026-12-12', 'returnedLimit' => 1000000, 'tmhReturnedCapacity' => 5],
                    ['date' => '2026-12-14', 'returnedLimit' => 1000000, 'tmhReturnedCapacity' => 0],
                ]],
            ],
        ]],
    ]]], JSON_THROW_ON_ERROR);
}

function hepsiJetDatesRequest(array &$sent): GetAvailableDeliveryDatesRequest
{
    $request = new GetAvailableDeliveryDatesRequest(
        createRecordingMockHttpClient([
            ['body' => '{"status":"OK","data":{"token":"tok-1"}}', 'statusCode' => 200],
            ['body' => hepsiJetDatesAnswer(), 'statusCode' => 200],
        ], $sent),
        createMockRequestFactory(),
        createMockStreamFactory(),
    );
    $request->initialize([
        'username' => 'user', 'password' => 'secret', 'testMode' => true,
        'city' => 'Adana', 'town' => 'Seyhan', 'startDate' => '2026-12-11', 'endDate' => '2026-12-18',
    ]);

    return $request;
}

it('asks for RETURNED capacity with a GET and the address in the query', function () {
    $sent = [];
    hepsiJetDatesRequest($sent)->send();

    $call = $sent[1];

    expect($call->getMethod())->toBe('GET')
        ->and((string) $call->getUri())->toBe('https://integration-apitest.hepsijet.com/delivery/findAvailableDeliveryDatesV2?startDate=2026-12-11&endDate=2026-12-18&deliveryType=RETURNED&city=Adana&town=Seyhan')
        ->and($call->getHeaderLine('X-Auth-Token'))->toBe('tok-1');
});

it('lists a day once when any hub has room, in order', function () {
    $sent = [];
    $response = hepsiJetDatesRequest($sent)->send();

    expect($response->isSuccessful())->toBeTrue()
        ->and($response->getDates())->toBe(['2026-12-12', '2026-12-14']);
});

it('reads the XL capacity for an XL return', function () {
    $sent = [];
    $response = hepsiJetDatesRequest($sent)->setXl(true)->send();

    expect($response->getDates())->toBe(['2026-12-12']);
});
