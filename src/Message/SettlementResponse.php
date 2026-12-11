<?php

declare(strict_types=1);

namespace Omniship\HepsiJet\Message;

/**
 * settlement/cities, settlement/city/{id}/towns and settlement/town/{id}/districts:
 * {"status":"OK","data":[{"id","name","providerCityName"|"providerTownName"|"providerDistrictName",
 * "inDistributionArea","inCollectionArea","inCollectionAreaXl","center","xdock":{...}}]}.
 * HepsiJET's ids are its own (İzmir is 33, not its plate 35); match on names.
 */
class SettlementResponse extends HepsiJetResponse
{
    /**
     * @return list<array<string, mixed>>
     */
    public function getItems(): array
    {
        return $this->rows($this->payload());
    }

    /**
     * The entry whose name matches, ignoring case and Turkish letters
     * ("Sehitkamil" finds "ŞEHİTKAMİL").
     *
     * @return array<string, mixed>|null
     */
    public function find(string $name): ?array
    {
        $wanted = self::normalize($name);

        if ($wanted === '') {
            return null;
        }

        foreach ($this->getItems() as $item) {
            foreach (['name', 'providerCityName', 'providerTownName', 'providerDistrictName'] as $key) {
                if (is_string($item[$key] ?? null) && self::normalize($item[$key]) === $wanted) {
                    return $item;
                }
            }
        }

        return null;
    }

    /**
     * The town flagged as the city centre (what "Merkez" means).
     *
     * @return array<string, mixed>|null
     */
    public function center(): ?array
    {
        foreach ($this->getItems() as $item) {
            if (($item['center'] ?? false) === true) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Upper-case ASCII without spaces or punctuation: "Eyüp Sultan" and
     * "EYÜPSULTAN" compare equal.
     */
    public static function normalize(string $name): string
    {
        $name = strtr($name, ['İ' => 'I', 'ı' => 'I', 'i' => 'I', 'Ş' => 'S', 'ş' => 'S', 'Ğ' => 'G', 'ğ' => 'G', 'Ü' => 'U', 'ü' => 'U', 'Ö' => 'O', 'ö' => 'O', 'Ç' => 'C', 'ç' => 'C', 'Â' => 'A', 'â' => 'A', 'Î' => 'I', 'î' => 'I', 'Û' => 'U', 'û' => 'U']);

        return (string) preg_replace('/[^A-Z0-9]/', '', strtoupper($name));
    }
}
