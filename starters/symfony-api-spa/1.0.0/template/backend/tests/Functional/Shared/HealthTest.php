<?php

declare(strict_types=1);

namespace App\Tests\Functional\Shared;

use App\Tests\Functional\ApiTestCase;

final class HealthTest extends ApiTestCase
{
    public function testHealthEndpointsReportTheDatabase(): void
    {
        foreach (['/health', '/api/v1/health'] as $url) {
            $this->json('GET', $url);
            self::assertResponseIsSuccessful();
            self::assertSame(['status' => 'ok', 'database' => 'ok'], $this->response());
        }
    }

    public function testOpenApiDocumentationDescribesTheApi(): void
    {
        $this->json('GET', '/api/doc.json');
        self::assertResponseIsSuccessful();
        $doc = $this->response();

        self::assertStringStartsWith('3.', (string) $doc['openapi']);
        self::assertIsArray($doc['paths']);
        foreach (['/api/v1/auth/token', '/api/v1/me'] as $path) {
            self::assertArrayHasKey($path, $doc['paths']);
        }
    }

    public function testSwaggerUiIsServed(): void
    {
        $this->client->request('GET', '/api/doc');
        self::assertResponseIsSuccessful();
    }

    public function testCorsPreflightFromTheFrontendIsAllowed(): void
    {
        $this->client->request('OPTIONS', '/api/v1/me', server: [
            'HTTP_ORIGIN' => 'http://localhost:4200',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization, content-type',
        ]);
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Access-Control-Allow-Origin', 'http://localhost:4200');

        $this->client->request('OPTIONS', '/api/v1/me', server: [
            'HTTP_ORIGIN' => 'https://evil.example',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
        ]);
        self::assertResponseNotHasHeader('Access-Control-Allow-Origin');
    }

    public function testUnknownApiRouteIsAProblem(): void
    {
        $this->json('GET', '/api/v1/inexistant');
        $this->assertProblem(404);
    }
}
