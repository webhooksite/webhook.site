<?php

namespace Tests;

use App\Events\RequestCreated;
use App\Storage\Request;
use App\Storage\Token;

class RequestCreatedTest extends TestCase
{
    private function makeRequest(string $content): Request
    {
        return new Request([
            'uuid' => 'a3c8f1d2-0000-4000-8000-000000000001',
            'token_id' => 'b7e2a9c4-0000-4000-8000-000000000002',
            'content' => $content,
        ]);
    }

    public function testSmallRequestIsBroadcastInFull()
    {
        $event = new RequestCreated(new Token(['uuid' => 'b7e2a9c4-0000-4000-8000-000000000002']), $this->makeRequest('{"a":1}'));

        $this->assertFalse($event->truncated);
        $this->assertSame('{"a":1}', $event->request['content']);
        $this->assertSame('b7e2a9c4-0000-4000-8000-000000000002', $event->broadcastOn()->name);
    }

    public function testLargeRequestIsBroadcastAsReference()
    {
        $event = new RequestCreated(new Token(['uuid' => 'b7e2a9c4-0000-4000-8000-000000000002']), $this->makeRequest(str_repeat('"x"', 3000)));

        $this->assertTrue($event->truncated);
        $this->assertSame([
            'uuid' => 'a3c8f1d2-0000-4000-8000-000000000001',
            'token_id' => 'b7e2a9c4-0000-4000-8000-000000000002',
        ], $event->request);
    }
}
