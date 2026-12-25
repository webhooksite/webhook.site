<?php

namespace Tests;

use App\Events\RequestCreated;
use App\Storage\Request;
use App\Storage\RequestStore;
use App\Storage\TokenStore;
use Illuminate\Support\Facades\Event;
use JsonException;

class BinaryCaptureTest extends TestCase
{
    public function testGzipRetainsItsIdentityBodyAndPosition()
    {
        Event::fake([RequestCreated::class]);
        $token = $this->postJson('token')->json('uuid');
        $first = $this->postJson($token, ['order' => 1])->assertOk()->headers->get('X-Request-Id');
        $body = gzencode('{"order":2}');
        $capture = $this->call('POST', $token, server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_CONTENT_ENCODING' => 'gzip',
        ], content: $body)->assertOk();
        $id = $capture->headers->get('X-Request-Id');
        $path = "token/$token/request/$id";

        $this->get("$path/raw")->assertOk()->assertContent($body)
            ->assertHeader('Content-Type', 'application/octet-stream');
        $this->getJson($path)->assertOk()
            ->assertJsonPath('content_transfer_encoding', 'base64')
            ->assertJsonPath('content', base64_encode($body));
        $this->getJson("token/$token/request/latest")->assertJsonPath('uuid', $id);
        $this->getJson("token/$token/requests?per_page=1&page=2")
            ->assertJsonPath('total', 2)->assertJsonPath('data.0.uuid', $id);
        Event::assertDispatched(RequestCreated::class, fn ($event) =>
            $event->request['uuid'] === $id && !$event->truncated &&
            $event->request['content_transfer_encoding'] === 'base64' &&
            $event->request['content'] === base64_encode($body)
        );

        $this->deleteJson($path)->assertOk()->assertJsonPath('status', true);
        $this->getJson("token/$token/requests")->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.uuid', $first);
    }

    public function testGzipWithTheDefaultFormTypeKeepsTheBodyInsteadOfBinaryKeys()
    {
        $token = $this->postJson('token')->json('uuid');
        $body = gzencode('{"mydummy": "json"}' . "\n");
        // Model the extra field PHP parses from the bytes before the first NUL.
        $fields = [explode("\0", $body, 2)[0] => ''];
        $id = $this->call('POST', $token, $fields, server: [
            'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
            'HTTP_CONTENT_ENCODING' => 'gzip',
        ], content: $body)->assertOk()->headers->get('X-Request-Id');

        $this->getJson("token/$token/request/$id")->assertOk()->assertJsonPath('request', null);
        $this->get("token/$token/request/$id/raw")->assertOk()->assertContent($body);
    }

    public function testTextFormKeepsItsParsedFields()
    {
        $token = $this->postJson('token')->json('uuid');
        $id = $this->post($token, ['amount' => '0'])->assertOk()->headers->get('X-Request-Id');

        $this->getJson("token/$token/request/$id")->assertJsonPath('request.amount', '0');
    }

    public function testUtf8BodyKeepsTheOriginalRepresentation()
    {
        $token = $this->postJson('token')->json('uuid');
        $body = "Київ\0\n";
        $id = $this->call('POST', $token, server: ['CONTENT_TYPE' => 'text/plain'], content: $body)
            ->assertOk()->headers->get('X-Request-Id');

        $this->getJson("token/$token/request/$id")->assertJsonPath('content', $body)
            ->assertJsonMissingPath('content_transfer_encoding');
        $this->get("token/$token/request/$id/raw")->assertContent($body);
    }

    public function testUnencodableMetadataDoesNotCreateAnEmptyRedisEntry()
    {
        $tokens = app(TokenStore::class);
        $token = $tokens->find($this->postJson('token')->json('uuid'));
        $request = new Request(['uuid' => 'example', 'content' => 'ok', 'metadata' => "\xff"]);

        try {
            app(RequestStore::class)->store($token, $request);
            $this->fail('A failed JSON encoding must stop the write.');
        } catch (JsonException $exception) {
            $this->assertSame(JSON_ERROR_UTF8, $exception->getCode());
        }
        $this->assertSame(0, $tokens->countRequests($token));
    }
}
