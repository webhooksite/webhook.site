<?php

namespace App\Http\Controllers;

abstract class Controller
{
    protected static function corsHeaders(): array
    {
        return [
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Allow-Methods' => 'GET, PUT, PATCH, POST, OPTIONS',
            'Access-Control-Allow-Headers' => 'DNT,User-Agent,X-Requested-With,If-Modified-Since,Cache-Control,Content-Type,Range',
            'Access-Control-Expose-Headers' => 'Content-Length,Content-Range',
        ];
    }
}
