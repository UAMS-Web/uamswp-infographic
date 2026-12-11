<?php

/**
 * UAMSWeb\Infographic\InlineHtml.
 *
 * @see includes/InlineHtml.php
 */

declare(strict_types=1);

use UAMSWeb\Infographic\InlineHtml;

it('keeps strong, em and web links', function (): void {
    expect(InlineHtml::clean('A <strong>bold</strong> and <em>quiet</em> <a href="https://www.uams.edu/">link</a>.'))
        ->toBe('A <strong>bold</strong> and <em>quiet</em> <a href="https://www.uams.edu/">link</a>.');
});

it('keeps root-relative, fragment and mailto links', function (): void {
    expect(InlineHtml::clean('<a href="/about/">a</a> <a href="#top">b</a> <a href="mailto:web@uams.edu">c</a>'))
        ->toBe('<a href="/about/">a</a> <a href="#top">b</a> <a href="mailto:web@uams.edu">c</a>');
});

it('unwraps a link whose target is not allowed, keeping its text', function (string $href): void {
    expect(InlineHtml::clean('<a href="'.$href.'">text</a>'))->toBe('text');
})->with(['javascript:alert(1)', 'JaVaScRiPt:alert(1)', 'data:text/html,x', '//evil.example/', '/\\evil.example/', 'https://uams.edu\\@evil.example/', 'java script:alert(1)', '']);

it('removes every attribute but a link target', function (): void {
    expect(InlineHtml::clean('<a href="https://x.example/" onclick="alert(1)" style="color:red">x</a> <em onmouseover="alert(2)">y</em>'))
        ->toBe('<a href="https://x.example/">x</a> <em>y</em>');
});

it('drops script and style with their content, and unwraps other tags', function (): void {
    expect(InlineHtml::clean('<p>Hi <script>alert(1)</script><style>p{}</style><span class="x">there</span><img src=x onerror=alert(2)></p>'))
        ->toBe('Hi there');
});

it('escapes text, including quotes and angle brackets', function (): void {
    expect(InlineHtml::clean('5 < 6 & "quotes"'))->toBe('5 &lt; 6 &amp; &quot;quotes&quot;');
});

it('keeps non-ASCII text intact', function (): void {
    expect(InlineHtml::clean("Caf\u{e9} \u{2018}quoted\u{2019}"))->toBe("Caf\u{e9} \u{2018}quoted\u{2019}");
});

it('returns an empty string for empty input', function (): void {
    expect(InlineHtml::clean('   '))->toBe('');
});
