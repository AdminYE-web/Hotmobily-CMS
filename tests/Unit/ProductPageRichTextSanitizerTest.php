<?php

namespace Tests\Unit;

use App\Http\Controllers\Api\V1\Admin\ProductPageController;
use Tests\TestCase;
use ReflectionMethod;

class ProductPageRichTextSanitizerTest extends TestCase
{
    public function test_text_background_keeps_colors_without_other_background_values(): void
    {
        $sanitize = new ReflectionMethod(ProductPageController::class, 'sanitizeRichTextHtml');
        $html = $sanitize->invoke(
            new ProductPageController(),
            '<div style="background:#ffb2b2"><p style="background-color:rgb(255, 220, 220) !important">Premium</p></div>'
            . '<span style="background:url(https://example.test/image.png);position:absolute">Other</span>',
        );

        $this->assertStringContainsString('<div style="background-color:#ffb2b2">', $html);
        $this->assertStringContainsString('<p style="background-color:rgb(255, 220, 220)">Premium</p>', $html);
        $this->assertStringContainsString('<span>Other</span>', $html);
    }

    public function test_text_alignment_survives_sanitizing_without_arbitrary_styles(): void
    {
        $sanitize = new ReflectionMethod(ProductPageController::class, 'sanitizeRichTextHtml');
        $html = $sanitize->invoke(new ProductPageController(), '<p style="text-align:center;position:fixed">Center</p><div style="text-align:right">Right</div><p style="text-align:left">Left</p><p style="text-align:invalid">Invalid</p>');
        foreach (['left', 'center', 'right'] as $alignment) $this->assertStringContainsString('style="text-align:'.$alignment.'"', $html);
        $this->assertStringNotContainsString('position', $html);
        $this->assertStringNotContainsString('text-align:invalid', $html);
    }

    public function test_rich_text_html_keeps_formatting_and_removes_unsafe_markup(): void
    {
        $controller = new ProductPageController();

        $sanitize = new ReflectionMethod(
            ProductPageController::class,
            'sanitizeRichTextHtml'
        );

        $html = $sanitize->invoke(
            $controller,
            '<strong onclick="alert(1)">Safe</strong>'
            . '<script>alert(2)</script>'
            . '<font color="#FF0000" size="5" face="Arial" onmouseover="alert(3)">Red</font>'
            . '<a href="javascript:alert(4)">Link</a>'
        );

        $this->assertStringContainsString('<strong>Safe</strong>', $html);
        $this->assertStringContainsString(
            '<font color="#ff0000" size="5" face="Arial">Red</font>',
            $html
        );
        $this->assertStringContainsString('Link', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('onmouseover', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('<a ', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }

    public function test_text_link_color_is_normalized_to_a_safe_hex_value(): void
    {
        $controller = new ProductPageController();

        $sanitize = new ReflectionMethod(
            ProductPageController::class,
            'sanitizeBlockContent'
        );

        $valid = $sanitize->invoke(
            $controller,
            'text_link',
            [
                'text' => 'Link',
                'url' => '/products/example',
                'text_color' => '#ABCDEF',
            ]
        );

        $invalid = $sanitize->invoke(
            $controller,
            'text_link',
            [
                'text_color' => 'red; background:url(javascript:alert(1))',
            ]
        );

        $this->assertSame('#abcdef', $valid['text_color']);
        $this->assertSame('#111111', $invalid['text_color']);
    }

    public function test_copied_span_colors_are_preserved_without_unsafe_styles(): void
    {
        $controller = new ProductPageController();

        $sanitize = new ReflectionMethod(
            ProductPageController::class,
            'sanitizeRichTextHtml'
        );

        $html = $sanitize->invoke(
            $controller,
            '<span style="color: rgb(255, 0, 0); font-weight: 700">Copied color</span>'
        );

        $this->assertStringContainsString(
            'style="color:rgb(255, 0, 0)"',
            $html
        );
        $this->assertStringNotContainsString('font-weight', $html);
    }

    public function test_download_file_link_keeps_button_marker_and_download_attribute(): void
    {
        $controller = new ProductPageController();

        $sanitize = new ReflectionMethod(
            ProductPageController::class,
            'sanitizeRichTextHtml'
        );

        $html = $sanitize->invoke(
            $controller,
            '<a class="rich-text-file-link" href="/storage/products/1/content-files/file.pdf" download onclick="alert(1)">Download PDF</a>'
        );

        $this->assertStringContainsString(
            '<a href="/storage/products/1/content-files/file.pdf" class="rich-text-file-link" download="">Download PDF</a>',
            $html
        );
        $this->assertStringNotContainsString('onclick', $html);
    }

    public function test_rich_text_size_allows_only_normal_or_small(): void
    {
        $controller = new ProductPageController();

        $sanitize = new ReflectionMethod(
            ProductPageController::class,
            'sanitizeBlockContent'
        );

        $small = $sanitize->invoke(
            $controller,
            'rich_text',
            [
                'content' => 'Small copy',
                'text_size' => 'small',
            ]
        );

        $default = $sanitize->invoke(
            $controller,
            'rich_text',
            [
                'content' => 'Normal copy',
            ]
        );

        $invalid = $sanitize->invoke(
            $controller,
            'rich_text',
            [
                'text_size' => 'large',
            ]
        );

        $this->assertSame('small', $small['text_size']);
        $this->assertSame('normal', $default['text_size']);
        $this->assertSame('normal', $invalid['text_size']);
    }
}
