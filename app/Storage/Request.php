<?php

namespace App\Storage;

use Carbon\Carbon;
use Illuminate\Http\Request as HttpRequest;
use Ramsey\Uuid\Uuid;

class Request extends Entity
{
    /**
     * @param $tokenId
     * @param null $requestId
     * @return string
     */
    public static function getIdentifier($tokenId, $requestId = null)
    {
        if ($requestId) {
            return sprintf('token:%s:requests:%s', $tokenId, $requestId);
        }

        return sprintf('token:%s:requests', $tokenId);
    }

    /**
     * @param HttpRequest $httpRequest
     * @return Request
     */
    public static function createFromRequest(HttpRequest $httpRequest)
    {
        $request = new self([
            'uuid' => Uuid::uuid4()->toString(),
            'token_id' => $httpRequest->tokenId,
            'ip' => $httpRequest->ip(),
            'hostname' => $httpRequest->getHost(),
            'method' => $httpRequest->getMethod(),
            'user_agent' => $httpRequest->header('User-Agent'),
            'content' => $httpRequest->getContent(),
            'query' => empty($httpRequest->query->all()) ? null : $httpRequest->query->all(),
            'headers' => $httpRequest->headers->all(),
            'url' => $httpRequest->fullUrl(),
            'sorting' => Carbon::now()->getPreciseTimestamp(),
            'created_at' => Carbon::now()->toDateTimeString(),
            'updated_at' => Carbon::now()->toDateTimeString(),
        ]);

        // The stored record, API responses and broadcasts must all be valid JSON.
        $isText = mb_check_encoding($request->content, 'UTF-8');
        if (!$isText) {
            $request->content = base64_encode($request->content);
            $request->content_transfer_encoding = 'base64';
        }

        if (!$httpRequest->isJson()) {
            // PHP may also parse compressed bytes as form keys when the sender
            // defaults to application/x-www-form-urlencoded.
            $request->request = $isText && $httpRequest->request->count()
                ? $httpRequest->request->all()
                : null;
        }

        return $request;
    }

    /**
     * @return bool
     */
    public function isJson()
    {
        if (!isset($this->headers['content-type'][0])) {
            return false;
        }

        return $this->headers['content-type'][0] === 'application/json';
    }
}