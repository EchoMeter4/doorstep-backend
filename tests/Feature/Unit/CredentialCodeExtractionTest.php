<?php

namespace Tests\Feature\Unit;

use Tests\TestCase;
use App\Http\Controllers\ZoneAccessController;

class ExtractionStub extends ZoneAccessController
{
    public function extract(array $payload): string
    {
        return $this->extractCredentialCodeFromAzure($payload);
    }
}

class CredentialCodeExtractionTest extends TestCase
{
    private ExtractionStub $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->controller = new ExtractionStub();
    }

    private function makePayload(array $words): array
    {
        return [
            'readResult' => [
                'blocks' => [[
                    'lines' => [[
                        'words' => array_map(fn($t) => ['text' => $t], $words),
                    ]],
                ]],
            ],
        ];
    }

    public function test_extracts_9digit_code_from_azure_response(): void
    {
        $payload = $this->makePayload(['ID:', '100124001', 'ACCESS']);

        $this->assertSame('100124001', $this->controller->extract($payload));
    }

    public function test_returns_empty_string_when_no_9digit_code_present(): void
    {
        $payload = $this->makePayload(['HELLO', 'WORLD', '12345']);

        $this->assertSame('', $this->controller->extract($payload));
    }

    public function test_ignores_10digit_string_as_not_exactly_9_digits(): void
    {
        $payload = $this->makePayload(['1234567890']);

        $this->assertSame('', $this->controller->extract($payload));
    }
}
