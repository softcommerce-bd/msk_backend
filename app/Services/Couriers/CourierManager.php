<?php

namespace App\Services\Couriers;

class CourierManager
{
    public static function driver($courier)
    {
        return match ($courier) {
            'steadfast' => new SteadfastCourier(),
            // 'pathao' => new PathaoCourier(),
            default => throw new \Exception("Unsupported courier"),
        };
    }

    public static function createShipment($courier, $order)
    {
        return self::driver($courier)->createShipment($order);
    }
    public static function getStatus($courier, $trackingId)
    {
        return self::driver($courier)->getStatus($trackingId);
    }
}