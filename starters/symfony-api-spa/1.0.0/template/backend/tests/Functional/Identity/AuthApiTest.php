<?php

declare(strict_types=1);

namespace App\Tests\Functional\Identity;

use App\Tests\Functional\ApiTestCase;

final class AuthApiTest extends ApiTestCase
{
    public function testValidCredentialsReturnABearerToken(): void
    {
        $this->createUser('alice@example.com');
        $token = $this->tokenFor('alice@example.com');

        self::assertStringStartsWith('tok_', $token);
        self::assertResponseHeaderSame('Cache-Control', 'no-store, private');

        $this->json('GET', '/api/v1/me', token: $token);
        self::assertResponseIsSuccessful();
        self::assertSame('alice@example.com', $this->response()['email']);
    }

    public function testWrongPasswordAndUnknownUserGiveTheSameAnswer(): void
    {
        $this->createUser('bob@example.com');

        $this->json('POST', '/api/v1/auth/token', ['email' => 'bob@example.com', 'password' => 'mauvais']);
        $this->assertProblem(401);
        $wrongPassword = $this->response()['detail'];

        $this->json('POST', '/api/v1/auth/token', ['email' => 'inconnu@example.com', 'password' => 'mauvais']);
        $this->assertProblem(401);
        self::assertSame($wrongPassword, $this->response()['detail'], 'Aucune énumération des comptes.');
    }

    public function testInvalidPayloadIsRejectedWithViolations(): void
    {
        $this->json('POST', '/api/v1/auth/token', ['email' => 'pas-un-email', 'password' => '']);

        $this->assertProblem(422);
        $properties = array_column((array) $this->response()['violations'], 'property');
        self::assertContains('email', $properties);
        self::assertContains('password', $properties);
    }

    public function testBruteForceIsThrottled(): void
    {
        $this->createUser('carol@example.com');
        for ($i = 0; $i < 5; ++$i) {
            // Casse différente : même compte, même compteur.
            $this->json('POST', '/api/v1/auth/token', ['email' => 0 === $i % 2 ? 'carol@example.com' : 'Carol@Example.COM', 'password' => 'essai-'.$i]);
            $this->assertProblem(401);
        }

        $this->json('POST', '/api/v1/auth/token', ['email' => 'carol@example.com', 'password' => self::PASSWORD]);
        $this->assertProblem(429);
        self::assertResponseHasHeader('Retry-After');
    }

    public function testProtectedEndpointsRequireAValidToken(): void
    {
        $this->json('GET', '/api/v1/me');
        $this->assertProblem(401);
        self::assertResponseHasHeader('WWW-Authenticate');

        $this->json('GET', '/api/v1/me', token: 'tok_inexistant');
        $this->assertProblem(401);
    }

    public function testRevokedTokenNoLongerWorks(): void
    {
        $this->createUser('dave@example.com');
        $token = $this->tokenFor('dave@example.com');

        $this->json('DELETE', '/api/v1/auth/token', token: $token);
        self::assertResponseStatusCodeSame(204);

        $this->json('GET', '/api/v1/me', token: $token);
        $this->assertProblem(401);
    }
}
