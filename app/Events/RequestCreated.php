<?php

namespace App\Events;

use App\Storage\Request;
use App\Storage\Token;
use App\Storage\TokenStore;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class RequestCreated implements ShouldBroadcastNow
{
    // Pusher rejects events over 10 KB, measured once the event is encoded into its HTTP API
    // request, so larger requests are sent as a reference the client fetches.
    private const MAX_ENCODED_BYTES = 8000;

    public array $request;

    public int $total;

    public bool $truncated = false;

    public function __construct(Token $token, Request $request)
    {
        $this->request = $request->toArray();

        $json = json_encode($this->request);

        if ($json === false || strlen(json_encode($json)) > self::MAX_ENCODED_BYTES) {
            $this->request = [
                'uuid' => $request->uuid,
                'token_id' => $request->token_id,
            ];
            $this->truncated = true;
        }

        $this->total = app(TokenStore::class)->countRequests($token);
    }

    public function broadcastAs(): string
    {
        return 'request.created';
    }

    public function broadcastOn(): Channel
    {
        return new Channel($this->request['token_id']);
    }
}
