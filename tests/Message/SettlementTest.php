<?php

declare(strict_types=1);

use Omniship\HepsiJet\Carrier;
use Omniship\HepsiJet\Message\SettlementResponse;

use function Omniship\HepsiJet\Tests\createMockRequestFactory;
use function Omniship\HepsiJet\Tests\createMockStreamFactory;
use function Omniship\HepsiJet\Tests\createRecordingMockHttpClient;

/**
 * @param array<int, array{body: string, statusCode: int}> $answers
 * @param array<int, \Psr\Http\Message\RequestInterface> $sent
 */
function hepsiJetSettlementCarrier(array $answers, array &$sent): Carrier
{
    $carrier = new Carrier(
        createRecordingMockHttpClient(array_merge([['body' => '{"status":"OK","data":{"token":"tok-1"}}', 'statusCode' => 200]], $answers), $sent),
        createMockRequestFactory(),
        createMockStreamFactory(),
    );

    return $carrier->initialize(['username' => 'user', 'password' => 'secret', 'testMode' => true]);
}

/**
 * Adana's towns on the test environment (2026-12-11), trimmed.
 */
function hepsiJetTowns(): string
{
    return json_encode(['status' => 'OK', 'data' => [
        ['id' => 5103, 'name' => 'ALADAĞ', 'inDistributionArea' => true, 'inCollectionArea' => true, 'providerTownName' => 'Aladağ'],
        ['id' => 5114, 'name' => 'SEYHAN', 'inDistributionArea' => true, 'inCollectionArea' => true, 'providerTownName' => 'Seyhan', 'center' => true],
        ['id' => 5105, 'name' => 'ÇUKUROVA', 'inDistributionArea' => true, 'inCollectionArea' => true, 'providerTownName' => 'Çukurova'],
    ]], JSON_THROW_ON_ERROR);
}

it('lists the cities', function () {
    $sent = [];
    $response = hepsiJetSettlementCarrier([['body' => '{"status":"OK","data":[{"id":33,"name":"İzmir","cityPlate":35},{"id":1,"name":"Adana","cityPlate":1}]}', 'statusCode' => 200]], $sent)
        ->getCities()->send();

    expect($sent[1]->getMethod())->toBe('GET')
        ->and((string) $sent[1]->getUri())->toBe('https://integration-apitest.hepsijet.com/settlement/cities')
        ->and($response)->toBeInstanceOf(SettlementResponse::class)
        ->and($response->isSuccessful())->toBeTrue()
        ->and($response->find('izmir')['id'])->toBe(33);
});

it('asks for the standard towns with an empty serviceType', function () {
    $sent = [];
    hepsiJetSettlementCarrier([['body' => hepsiJetTowns(), 'statusCode' => 200]], $sent)->getTowns(['cityId' => 1])->send();

    expect((string) $sent[1]->getUri())->toBe('https://integration-apitest.hepsijet.com/settlement/city/1/towns?productCode=HX_STD&serviceType=&deliveryType=RETAIL');
});

it('asks for the XL towns with TMH', function () {
    $sent = [];
    hepsiJetSettlementCarrier([['body' => hepsiJetTowns(), 'statusCode' => 200]], $sent)->getTowns(['cityId' => 1, 'xl' => true])->send();

    expect((string) $sent[1]->getUri())->toContain('serviceType=TMH');
});

it('finds a town whatever its case and Turkish letters, and the centre', function () {
    $sent = [];
    $response = hepsiJetSettlementCarrier([['body' => hepsiJetTowns(), 'statusCode' => 200]], $sent)->getTowns(['cityId' => 1])->send();

    expect($response->find('Cukurova')['id'])->toBe(5105)
        ->and($response->find('aladağ')['id'])->toBe(5103)
        ->and($response->find('Yüreğir'))->toBeNull()
        ->and($response->center()['name'])->toBe('SEYHAN');
});

it('asks for the neighbourhoods of a town', function () {
    $sent = [];
    $response = hepsiJetSettlementCarrier([['body' => '{"status":"OK","data":[{"id":35122,"name":"2000 EVLER","inDistributionArea":true}]}', 'statusCode' => 200]], $sent)
        ->getDistricts(['townId' => 5114])->send();

    expect((string) $sent[1]->getUri())->toBe('https://integration-apitest.hepsijet.com/settlement/town/5114/districts?productCode=HX_STD&serviceType=&deliveryType=RETAIL')
        ->and($response->find('2000 Evler')['id'])->toBe(35122);
});
