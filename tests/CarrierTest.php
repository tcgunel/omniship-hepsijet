<?php

declare(strict_types=1);

use Omniship\HepsiJet\Carrier;
use Omniship\HepsiJet\Message\CancelShipmentRequest;
use Omniship\HepsiJet\Message\CreateShipmentRequest;
use Omniship\HepsiJet\Message\GetTrackingStatusRequest;

use function Omniship\HepsiJet\Tests\createMockHttpClient;
use function Omniship\HepsiJet\Tests\createMockRequestFactory;
use function Omniship\HepsiJet\Tests\createMockStreamFactory;

beforeEach(function () {
    $this->carrier = new Carrier(
        createMockHttpClient(),
        createMockRequestFactory(),
        createMockStreamFactory(),
    );
    $this->carrier->initialize([
        'username' => 'test-user',
        'password' => 'test-pass',
        'companyName' => 'TestCompany',
        'abbreviationCode' => 'TSTCMP',
        'companyAddressId' => 'ADDR-001',
        'currentXDockCode' => 'XD_TEST',
        'testMode' => true,
    ]);
});

it('has the correct name', function () {
    expect($this->carrier->getName())->toBe('HepsiJet')
        ->and($this->carrier->getShortName())->toBe('HepsiJet');
});

it('has correct default parameters', function () {
    $carrier = new Carrier(
        createMockHttpClient(),
        createMockRequestFactory(),
        createMockStreamFactory(),
    );
    $carrier->initialize();

    expect($carrier->getUsername())->toBe('')
        ->and($carrier->getPassword())->toBe('')
        ->and($carrier->getCompanyName())->toBe('')
        ->and($carrier->getAbbreviationCode())->toBe('')
        ->and($carrier->getCompanyAddressId())->toBe('')
        ->and($carrier->getCurrentXDockCode())->toBe('')
        ->and($carrier->getTestMode())->toBeFalse();
});

it('initializes with custom parameters', function () {
    expect($this->carrier->getUsername())->toBe('test-user')
        ->and($this->carrier->getPassword())->toBe('test-pass')
        ->and($this->carrier->getCompanyName())->toBe('TestCompany')
        ->and($this->carrier->getAbbreviationCode())->toBe('TSTCMP')
        ->and($this->carrier->getCompanyAddressId())->toBe('ADDR-001')
        ->and($this->carrier->getCurrentXDockCode())->toBe('XD_TEST')
        ->and($this->carrier->getTestMode())->toBeTrue();
});

it('returns test base URL in test mode', function () {
    expect($this->carrier->getBaseUrl())->toContain('integration-apitest.hepsijet.com');
});

it('returns production base URL in production mode', function () {
    $this->carrier->setTestMode(false);
    expect($this->carrier->getBaseUrl())->toContain('integration.hepsijet.com')
        ->and($this->carrier->getBaseUrl())->not->toContain('apitest');
});

it('supports createShipment method', function () {
    expect($this->carrier->supports('createShipment'))->toBeTrue();
});

it('supports getTrackingStatus method', function () {
    expect($this->carrier->supports('getTrackingStatus'))->toBeTrue();
});

it('supports cancelShipment method', function () {
    expect($this->carrier->supports('cancelShipment'))->toBeTrue();
});

it('creates a CreateShipmentRequest', function () {
    $request = $this->carrier->createShipment([
        'customerDeliveryNo' => 'TSTCMP123456789',
    ]);

    expect($request)->toBeInstanceOf(CreateShipmentRequest::class);
});

it('creates a GetTrackingStatusRequest', function () {
    $request = $this->carrier->getTrackingStatus([
        'trackingNumber' => 'TSTCMP123456789',
    ]);

    expect($request)->toBeInstanceOf(GetTrackingStatusRequest::class);
});

it('creates a CancelShipmentRequest', function () {
    $request = $this->carrier->cancelShipment([
        'trackingNumber' => 'TSTCMP123456789',
    ]);

    expect($request)->toBeInstanceOf(CancelShipmentRequest::class);
});
