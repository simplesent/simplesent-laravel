<?php

namespace SimpleSent\Laravel\Facades;

use Illuminate\Support\Facades\Facade;

/** @method static array send(array $email, ?string $idempotencyKey = null) */
class SimpleSent extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \SimpleSent\Laravel\SimpleSent::class;
    }
}
