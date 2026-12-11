<?php

declare(strict_types=1);

use Omniship\Common\Enum\LabelFormat;
use Omniship\Common\Exception\InvalidRequestException;

use function Omniship\HepsiJet\Tests\createMockRequestFactory;
use function Omniship\HepsiJet\Tests\createMockStreamFactory;
use function Omniship\HepsiJet\Tests\createRecordingMockHttpClient;

/**
 * @param array<int, \Psr\Http\Message\RequestInterface> $sent
 */
function hepsiJetLabelCarrier(string $answer, array &$sent): Omniship\HepsiJet\Carrier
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

it('fetches the ZPL labels of a booked shipment again', function () {
    $sent = [];
    $answer = json_encode(['status' => 'OK', 'data' => [
        ['barcodeNo' => 'TST1', 'parcelNo' => 1, 'zplBarcode' => '^XA^FDone^XZ'],
        ['barcodeNo' => 'TST1_2', 'parcelNo' => 2, 'zplBarcode' => '^XA^FDtwo^XZ'],
    ]], JSON_THROW_ON_ERROR);

    $label = hepsiJetLabelCarrier($answer, $sent)->getZplLabel(['trackingNumber' => 'TST1', 'totalParcels' => 2])->send()->getLabel();

    expect($sent[1]->getMethod())->toBe('GET')
        ->and((string) $sent[1]->getUri())->toBe('https://integration-apitest.hepsijet.com/delivery/generateZplBarcode/TST1/2')
        ->and($label->format)->toBe(LabelFormat::ZPL)
        ->and($label->trackingNumber)->toBe('TST1')
        ->and($label->content)->toBe("^XA^FDone^XZ\n^XA^FDtwo^XZ");
});

it('fetches a PDF label and decodes it', function () {
    $sent = [];
    $answer = json_encode(['status' => 'OK', 'data' => ['labels' => ['data:application/pdf;base64,' . base64_encode('%PDF-1.4 label')]]], JSON_THROW_ON_ERROR);

    $response = hepsiJetLabelCarrier($answer, $sent)->getLabels(['trackingNumber' => 'TST1'])->send();

    expect($sent[1]->getMethod())->toBe('POST')
        ->and((string) $sent[1]->getUri())->toBe('https://integration-apitest.hepsijet.com/delivery/barcodes-label?format=PDF')
        ->and(json_decode((string) $sent[1]->getBody(), true))->toBe(['barcodes' => ['TST1']])
        ->and($response->getLabel()->format)->toBe(LabelFormat::PDF)
        ->and($response->getLabel()->content)->toBe('%PDF-1.4 label');
});

it('fetches several labels at once, a JPEG among the files only', function () {
    $sent = [];
    $answer = json_encode(['status' => 'OK', 'data' => ['labels' => [
        'data:image/jpeg;base64,' . base64_encode('jpeg-1'),
        'data:image/jpeg;base64,' . base64_encode('jpeg-2'),
    ]]], JSON_THROW_ON_ERROR);

    $response = hepsiJetLabelCarrier($answer, $sent)->getLabels(['format' => 'jpeg', 'barcodes' => ['A', 'B']])->send();

    expect((string) $sent[1]->getUri())->toEndWith('format=JPEG')
        ->and($response->getFiles())->toBe([['mime' => 'image/jpeg', 'content' => 'jpeg-1'], ['mime' => 'image/jpeg', 'content' => 'jpeg-2']])
        ->and($response->getLabel())->toBeNull();
});

it('refuses an unknown label format', function () {
    $sent = [];
    hepsiJetLabelCarrier('{}', $sent)->getLabels(['trackingNumber' => 'TST1', 'format' => 'GIF'])->getData();
})->throws(InvalidRequestException::class);
