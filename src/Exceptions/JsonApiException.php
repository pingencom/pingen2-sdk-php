<?php

declare(strict_types=1);

namespace Pingen\Exceptions;

use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;

/**
 * Class JsonApiException
 * @package Pingen\Exceptions
 */
class JsonApiException extends RequestException
{
    protected ExceptionBody $body;

    /**
     * Create a new exception instance.
     *
     * @param \Illuminate\Http\Client\Response $response
     * @return void
     */
    public function __construct(Response $response)
    {
        parent::__construct($response);

        // The body may not be json, e.g. the html page of a load balancer
        $this->body = new ExceptionBody([
            'errors' => $response->json('errors', []),
        ]);
    }

    /**
     * @return ExceptionBody
     */
    public function getBody(): ExceptionBody
    {
        return $this->body;
    }
}
