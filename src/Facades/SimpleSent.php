<?php

namespace SimpleSent\Laravel\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array send(array $email, ?string $idempotencyKey = null)
 * @method static array createTemplate(array $template)
 * @method static array getTemplate(string $idOrAlias)
 * @method static array listTemplates()
 * @method static array updateTemplate(string $idOrAlias, array $change)
 * @method static array publishTemplate(string $idOrAlias)
 * @method static array duplicateTemplate(string $idOrAlias)
 * @method static void deleteTemplate(string $idOrAlias)
 */
class SimpleSent extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \SimpleSent\Laravel\SimpleSent::class;
    }
}
