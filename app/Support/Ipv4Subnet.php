<?php

namespace App\Support;

class Ipv4Subnet
{
    public static function isNetworkAddress(string $cidr): bool
    {
        $range = self::range($cidr);

        return $range !== null && $range['address'] === $range['network'];
    }

    public static function containsUsableAddress(string $cidr, string $address): bool
    {
        $range = self::range($cidr);
        $addressLong = ip2long($address);

        if ($range === null || $addressLong === false) {
            return false;
        }

        $isInRange = $addressLong >= $range['network'] && $addressLong <= $range['broadcast'];
        $isReserved = $range['prefix'] < 31
            && ($addressLong === $range['network'] || $addressLong === $range['broadcast']);

        return $isInRange && !$isReserved;
    }

    private static function range(string $cidr): ?array
    {
        $parts = explode('/', $cidr, 2);
        if (count($parts) !== 2 || !filter_var($parts[0], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return null;
        }

        $address = ip2long($parts[0]);
        $prefix = filter_var($parts[1], FILTER_VALIDATE_INT);
        if ($address === false || $prefix === false || $prefix < 0 || $prefix > 32) {
            return null;
        }

        $mask = $prefix === 0
            ? 0
            : (0xFFFFFFFF << (32 - $prefix)) & 0xFFFFFFFF;
        $network = $address & $mask;
        $broadcast = $network | (0xFFFFFFFF ^ $mask);

        return [
            'address' => $address,
            'network' => $network,
            'broadcast' => $broadcast,
            'prefix' => $prefix,
        ];
    }
}
