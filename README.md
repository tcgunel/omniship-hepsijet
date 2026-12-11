# Omniship HepsiJet

HepsiJet (Hepsiburada Logistics) carrier driver for [Omniship](https://github.com/tcgunel/omniship-common).

Uses HepsiJet's REST/JSON API with token-based authentication.

## Installation

```bash
composer require tcgunel/omniship-hepsijet
```

## Quick Start

```php
use Omniship\Omniship;
use Omniship\Common\Address;
use Omniship\Common\Package;

$carrier = Omniship::create('HepsiJet');
$carrier->initialize([
    'username' => 'your-username',
    'password' => 'your-password',
    'companyName' => 'YourCompany',
    'abbreviationCode' => 'YRCMPNY',
    'companyAddressId' => 'ADDR-001',
    'currentXDockCode' => 'XD_CENTER',
    'testMode' => true,
]);
```

## Configuration Parameters

| Parameter | Description | Required |
|-----------|-------------|----------|
| `username` | HepsiJet API username | Yes |
| `password` | HepsiJet API password | Yes |
| `companyName` | Company name (provided by HepsiJet during onboarding) | Yes |
| `abbreviationCode` | Company abbreviation code (provided by HepsiJet) | Yes |
| `companyAddressId` | Sender address ID (provided by HepsiJet) | Yes |
| `currentXDockCode` | Cross-dock/sorting center code (provided by HepsiJet) | Yes |
| `testMode` | Use sandbox environment | No (default: false) |

## Operations

### Create Shipment

HepsiJet requires the caller to provide a unique barcode/tracking number (`customerDeliveryNo`). This must be 9-16 characters, prefixed with your company abbreviation code.

```php
$response = $carrier->createShipment([
    'customerDeliveryNo' => 'YRCMPNY123456789',
    'shipFrom' => new Address(
        name: 'Ahmet Yılmaz',
        street1: 'Atatürk Cad. No:42',
        city: 'İstanbul',
        district: 'Kadıköy',
    ),
    'shipTo' => new Address(
        name: 'Mehmet Demir',
        street1: 'Kızılay Mah. 123. Sok. No:5',
        city: 'Ankara',
        district: 'Çankaya',
        postalCode: '06420',
        phone: '05559876543',
        email: 'mehmet@example.com',
    ),
    'packages' => [
        new Package(
            weight: 2.5,
            length: 30,
            width: 20,
            height: 15,
            description: 'Elektronik ürün',
        ),
    ],
    'deliveryType' => 'RETAIL',   // RETAIL, MARKET_PLACE, EXPRESS, RETURNED
    'productCode' => 'HX_STD',   // HX_STD, HX_SD, HX_ND, HX_EX
])->send();

if ($response->isSuccessful()) {
    echo $response->getTrackingNumber();  // "YRCMPNY123456789"
    echo $response->getBarcode();         // Same as tracking number
    echo $response->getShipmentId();      // Same as tracking number
}
```

### Track Shipment

```php
$response = $carrier->getTrackingStatus([
    'trackingNumber' => 'YRCMPNY123456789',
])->send();

if ($response->isSuccessful()) {
    $info = $response->getTrackingInfo();
    echo $info->status->name;         // "DELIVERED"
    echo $info->trackingNumber;       // "YRCMPNY123456789"
    echo $info->signedBy;             // "Mehmet Demir" (if delivered)

    foreach ($info->events as $event) {
        echo $event->description;     // "ACCEPTED", "OUT_FOR_DELIVERY", etc.
        echo $event->occurredAt->format('Y-m-d H:i');
        echo $event->location;        // "Istanbul", "Ankara", etc.
    }
}
```

### Cancel Shipment

Cancels a shipment before it has been picked up by HepsiJet.

```php
$response = $carrier->cancelShipment([
    'trackingNumber' => 'YRCMPNY123456789',
    'deleteReason' => 'IPTAL',       // Optional, defaults to "IPTAL"
])->send();

if ($response->isSuccessful() && $response->isCancelled()) {
    echo 'Shipment cancelled';
}
```

### Labels again (ZPL, PDF, PNG, JPEG)

```php
// ZPL for thermal printers, one ^XA…^XZ block per parcel
$zpl = $carrier->getZplLabel(['trackingNumber' => 'YRCMPNY123456789', 'totalParcels' => 1])->send()->getLabel();

// PDF or PNG for ordinary printers; several barcodes at once with 'barcodes'
$pdf = $carrier->getLabels(['trackingNumber' => 'YRCMPNY123456789', 'format' => 'PDF'])->send()->getLabel();

// JPEG has no omniship label type: read the decoded files
$files = $carrier->getLabels(['barcodes' => ['A', 'B'], 'format' => 'JPEG'])->send()->getFiles();
```

### Change parcels and desi

Until the courier collects the shipment (desi until delivery). The answer
carries the new ZPL labels; with K-Barkod enabled the extra parcels are
`_2`, `_3`, ...

```php
$response = $carrier->updateParcels([
    'trackingNumber' => 'YRCMPNY123456789',
    'parcelDesi' => [5, 9, 12], // one per parcel
])->send();
```

### Recall

Calls a collected shipment back before it goes out for delivery. HepsiJET
enables it per account; returns can't be recalled.

```php
$carrier->recallShipment(['trackingNumber' => 'YRCMPNY123456789'])->send();
```

### Service areas (settlement)

HepsiJET's ids are its own; match on names.

```php
$cities = $carrier->getCities()->send();
$city = $cities->find('İzmir');                       // ['id' => 33, ...]
$towns = $carrier->getTowns(['cityId' => $city['id'], 'xl' => false])->send();
$town = $towns->find('Karşıyaka');                    // inDistributionArea, inCollectionArea, inCollectionAreaXl
$districts = $carrier->getDistricts(['townId' => $town['id']])->send();
```

### Return pickup days

```php
$dates = $carrier->getAvailableDeliveryDates(['city' => 'Adana', 'town' => 'Seyhan'])->send()->getDates();
```

### Several warehouses

Pass the warehouse's own `companyAddressId` and `currentXDockCode` (and its
`shipFrom`) with each `createShipment` call.

## API Details

### Endpoints

| Environment | URL |
|-------------|-----|
| Test | `https://integration-apitest.hepsijet.com` |
| Production | `https://integration.hepsijet.com` |

### Authentication

`POST /auth/token` with `{"username", "password"}`; every call then sends
`X-Auth-Token`. A token is fetched per call.

### Products

| Code | Service | Slot |
|------|---------|------|
| `HX_STD` | Standard | 0 |
| `HX_SD` | Same day | 1, 2 or 3 |
| `HX_ND` | Next day | 1, 2 or 3 |
| `HJ_DT` | Yarın Kapında | 0 |

Cash on delivery adds `serviceType: ["POD"]`; over 41 desi is XL (`TMH`);
returns use `deliveryType: RETURNED` and a pickup day.

### API Methods

| Operation | Method | Endpoint |
|-----------|--------|----------|
| Create Shipment | POST | `/delivery/sendDeliveryOrderEnhanced` |
| Track Shipment | POST | `/deliveryTransaction/getDeliveryTracking` |
| Cancel Shipment | POST | `/delivery/deleteDeliveryOrder/{barcode}` |
| ZPL Label | GET | `/delivery/generateZplBarcode/{barcode}/{parcels}` |
| PDF/PNG/JPEG Label | POST | `/delivery/barcodes-label?format=PDF` |
| Update Parcels | POST | `/delivery-update` |
| Recall | POST | `/deliveryReturn/externalRecallDeliveryOrder/{barcode}` |
| Cities / Towns / Districts | GET | `/settlement/cities`, `/settlement/city/{id}/towns`, `/settlement/town/{id}/districts` |
| Return Pickup Days | GET | `/delivery/findAvailableDeliveryDatesV2` |

### Status Mapping

| HepsiJet Status | ShipmentStatus |
|-----------------|----------------|
| NEO | PRE_TRANSIT |
| ACCEPTED | PICKED_UP |
| OUT_FOR_DELIVERY | OUT_FOR_DELIVERY |
| DELIVERED | DELIVERED |
| FAILED_ATTEMPT | FAILURE |
| RETURNED | RETURNED |
| CANCELLED | CANCELLED |
| DELETED | CANCELLED |

### Response Format

All responses follow the envelope:
```json
{
    "status": "OK",
    "data": { ... },
    "message": null
}
```

## Testing

```bash
vendor/bin/pest
```

## License

MIT
