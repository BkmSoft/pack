<?php
namespace VoltRun\AuthClient\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array payload(\Illuminate\Http\Request $req)
 * @method static string sub(\Illuminate\Http\Request $req)
 * @method static string jti(\Illuminate\Http\Request $req)
 */
class AuthClient extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'authclient.facade';
    }
}
