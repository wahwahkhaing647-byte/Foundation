<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Tests\TestCase;

class CrudFieldRequiredTest extends TestCase
{
    public function test_required_field_uses_native_html_validation(): void
    {
        $html = $this->renderField(
            '<x-crud.field name="name" label="Name" is-required />'
        );

        $this->assertMatchesRegularExpression('/<input\b[^>]*\brequired\b/', $html);
    }

    public function test_required_textarea_uses_native_html_validation(): void
    {
        $html = $this->renderField(
            '<x-crud.field name="description" label="Description" type="textarea" required />'
        );

        $this->assertMatchesRegularExpression('/<textarea\b[^>]*\brequired\b/', $html);
    }

    public function test_optional_field_does_not_get_a_required_attribute(): void
    {
        $html = $this->renderField(
            '<x-crud.field name="notes" label="Notes" />'
        );

        $this->assertDoesNotMatchRegularExpression('/<(?:input|textarea)\b[^>]*\brequired\b/', $html);
    }

    private function renderField(string $component): string
    {
        View::share('errors', new MessageBag());

        return Blade::render($component);
    }
}
