<?php

declare(strict_types=1);

namespace Omniship\HepsiJet;

use Omniship\Common\AbstractHttpCarrier;
use Omniship\Common\Message\RequestInterface;
use Omniship\HepsiJet\Message\CancelShipmentRequest;
use Omniship\HepsiJet\Message\CreateShipmentRequest;
use Omniship\HepsiJet\Message\GetAvailableDeliveryDatesRequest;
use Omniship\HepsiJet\Message\GetTrackingStatusRequest;

class Carrier extends AbstractHttpCarrier
{
    private const BASE_URL_TEST = 'https://integration-apitest.hepsijet.com';
    private const BASE_URL_PRODUCTION = 'https://integration.hepsijet.com';

    public function getName(): string
    {
        return 'HepsiJet';
    }

    public function getShortName(): string
    {
        return 'HepsiJet';
    }

    /**
     * @return array<string, mixed>
     */
    public function getDefaultParameters(): array
    {
        return [
            'username' => '',
            'password' => '',
            'companyName' => '',
            'abbreviationCode' => '',
            'companyAddressId' => '',
            'currentXDockCode' => '',
            'testMode' => false,
        ];
    }

    public function getUsername(): string
    {
        return (string) $this->getParameter('username');
    }

    public function setUsername(string $username): static
    {
        return $this->setParameter('username', $username);
    }

    public function getPassword(): string
    {
        return (string) $this->getParameter('password');
    }

    public function setPassword(string $password): static
    {
        return $this->setParameter('password', $password);
    }

    public function getCompanyName(): string
    {
        return (string) $this->getParameter('companyName');
    }

    public function setCompanyName(string $companyName): static
    {
        return $this->setParameter('companyName', $companyName);
    }

    public function getAbbreviationCode(): string
    {
        return (string) $this->getParameter('abbreviationCode');
    }

    public function setAbbreviationCode(string $abbreviationCode): static
    {
        return $this->setParameter('abbreviationCode', $abbreviationCode);
    }

    public function getCompanyAddressId(): string
    {
        return (string) $this->getParameter('companyAddressId');
    }

    public function setCompanyAddressId(string $companyAddressId): static
    {
        return $this->setParameter('companyAddressId', $companyAddressId);
    }

    public function getCurrentXDockCode(): string
    {
        return (string) $this->getParameter('currentXDockCode');
    }

    public function setCurrentXDockCode(string $currentXDockCode): static
    {
        return $this->setParameter('currentXDockCode', $currentXDockCode);
    }

    /**
     * @param array<string, mixed> $options
     */
    public function createShipment(array $options = []): RequestInterface
    {
        return $this->createRequest(CreateShipmentRequest::class, $options);
    }

    /**
     * @param array<string, mixed> $options
     */
    public function getTrackingStatus(array $options = []): RequestInterface
    {
        return $this->createRequest(GetTrackingStatusRequest::class, $options);
    }

    /**
     * @param array<string, mixed> $options
     */
    public function cancelShipment(array $options = []): RequestInterface
    {
        return $this->createRequest(CancelShipmentRequest::class, $options);
    }

    /**
     * The days a return can be picked up from a city and town.
     *
     * @param array<string, mixed> $options
     */
    public function getAvailableDeliveryDates(array $options = []): RequestInterface
    {
        return $this->createRequest(GetAvailableDeliveryDatesRequest::class, $options);
    }

    public function getBaseUrl(): string
    {
        return $this->getTestMode() ? self::BASE_URL_TEST : self::BASE_URL_PRODUCTION;
    }
}
