<?php

namespace Tests\Unit\Support;

use App\Support\HtmlSanitizer;
use PHPUnit\Framework\TestCase;

class HtmlSanitizerTest extends TestCase
{
    public function test_preserves_safe_html_and_sets_noopener_on_blank_links(): void
    {
        $clean = HtmlSanitizer::sanitize('<p>Halo <strong>GPL</strong> <a href="https://gplyuk.org" target="_blank">Web</a></p>');

        $this->assertStringContainsString('<p>Halo <strong>GPL</strong>', $clean);
        $this->assertStringContainsString('rel="noopener noreferrer"', $clean);
        $this->assertSame('', HtmlSanitizer::sanitize(null));
        $this->assertSame('', HtmlSanitizer::sanitize(''));
    }

    public function test_strips_dangerous_tags_and_unsafe_uri_schemes(): void
    {
        $dirty = '<script>alert(1)</script><form action="javascript:alert(1)"><input></form>'
            . '<a href="&#x6a;avascript:alert(1)" onclick="alert(2)">Klik</a>'
            . '<a href=javascript:alert(3)>Unquoted</a>';

        $clean = HtmlSanitizer::sanitize($dirty);

        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('<form', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('javascript:', strtolower($clean));
        $this->assertStringContainsString('Klik', $clean);
        $this->assertStringContainsString('Unquoted', $clean);
    }
}
