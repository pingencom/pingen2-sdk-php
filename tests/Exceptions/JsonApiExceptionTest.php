<?php

declare(strict_types=1);

namespace Tests\Exceptions;

use Illuminate\Http\Response;
use Pingen\Endpoints\OrganisationsEndpoint;
use Pingen\Exceptions\JsonApiException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Endpoints\EndpointTestBase;

class JsonApiExceptionTest extends EndpointTestBase
{
    /**
     * @return array<string, array{string, int}>
     * @codeCoverageIgnore
     */
    public static function bodiesWithoutJsonApiErrors(): array
    {
        return [
            'html page' => ['<html><body>Service Unavailable</body></html>', Response::HTTP_SERVICE_UNAVAILABLE],
            'empty body' => ['', Response::HTTP_BAD_GATEWAY],
            'json without errors' => ['{"message": "Server Error"}', Response::HTTP_INTERNAL_SERVER_ERROR],
        ];
    }

    #[DataProvider('bodiesWithoutJsonApiErrors')]
    public function testKeepsTheStatusWithoutJsonApiErrors(string $body, int $status): void
    {
        $exception = $this->requestFailingWith($body, $status);

        $this->assertSame($status, $exception->getCode());
        $this->assertSame([], $exception->getBody()->errors);
    }

    public function testErrorWithoutSource(): void
    {
        $exception = $this->requestFailingWith(
            '{"errors": [{"code": "internal_error", "title": "Internal error"}]}',
            Response::HTTP_INTERNAL_SERVER_ERROR
        );

        $this->assertSame(Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getCode());
        $this->assertCount(1, $exception->getBody()->errors);
        $this->assertSame('internal_error', $exception->getBody()->errors[0]->code);
        $this->assertNull($exception->getBody()->errors[0]->source);
    }

    private function requestFailingWith(string $body, int $status): JsonApiException
    {
        $endpoint = new OrganisationsEndpoint($this->getAccessToken());

        $endpoint->getHttpClient()->fakeSequence()->push($body, $status);

        $exception = null;

        try {
            $endpoint->getDetails('orgId');
        } catch (JsonApiException $exception) {
        }

        $this->assertNotNull($exception, 'Expected a JsonApiException.');

        return $exception;
    }
}
