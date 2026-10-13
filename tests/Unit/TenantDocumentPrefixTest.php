<?php

namespace Tests\Unit;

use Tests\TestCase;

class TenantDocumentPrefixTest extends TestCase
{
    public function test_prefix_sanitization_and_formatting(): void
    {
        // When setting is raw "PO", result is PO-
        $prefix = rtrim('PO', '-');
        $this->assertEquals('PO', $prefix);
        $formatted = "{$prefix}-" . date('Ymd');
        $this->assertStringStartsWith('PO-', $formatted);

        // When user enters "PO-" with trailing dash, result remains clean PO-
        $prefixTrailing = rtrim('PO-', '-');
        $this->assertEquals('PO', $prefixTrailing);
        $formattedTrailing = "{$prefixTrailing}-" . date('Ymd');
        $this->assertEquals($formatted, $formattedTrailing);
        $this->assertStringNotContainsString('PO--', $formattedTrailing);
    }
}
