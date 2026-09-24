<?php

// tests/Feature/UiKitTest.php

namespace Tests\Feature;

use Tests\TestCase;

class UiKitTest extends TestCase
{
    public function test_ui_kit_is_hidden_outside_the_local_environment(): void
    {
        $this->get('/ui-kit')->assertNotFound();
        $this->postJson('/ui-kit/demo-save', ['name' => 'Amina', 'outcome' => 'success'])->assertNotFound();
        $this->get('/ui-kit/errors/404')->assertNotFound();
    }

    public function test_ui_kit_shows_every_component_section_in_local(): void
    {
        $this->useLocalEnvironment();

        $response = $this->get('/ui-kit')->assertOk();

        foreach (array_keys(__('ui_kit.sections')) as $section) {
            $response->assertSee(__('ui_kit.sections.'.$section));
        }

        $response->assertSee('data-teos-safe-form', false);
    }

    public function test_demo_save_returns_the_json_contract_on_success(): void
    {
        $this->useLocalEnvironment();

        $this->postJson('/ui-kit/demo-save', ['name' => 'Amina', 'outcome' => 'success'])
            ->assertOk()
            ->assertExactJson([
                'message' => __('ui_kit.demo.saved', ['name' => 'Amina']),
                'redirect' => null,
            ]);
    }

    public function test_demo_save_returns_field_errors_as_json(): void
    {
        $this->useLocalEnvironment();

        $this->postJson('/ui-kit/demo-save', ['name' => '', 'outcome' => 'success'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_demo_save_without_javascript_redirects_back_with_a_flash_message(): void
    {
        $this->useLocalEnvironment();

        $this->from('/ui-kit')
            ->post('/ui-kit/demo-save', ['name' => 'Amina', 'outcome' => 'success'])
            ->assertRedirect('/ui-kit')
            ->assertSessionHas('success', __('ui_kit.demo.saved', ['name' => 'Amina']));
    }

    public function test_demo_save_without_javascript_keeps_input_on_validation_error(): void
    {
        $this->useLocalEnvironment();

        $this->from('/ui-kit')
            ->post('/ui-kit/demo-save', ['name' => '', 'outcome' => 'success'])
            ->assertRedirect('/ui-kit')
            ->assertSessionHasErrors('name')
            ->assertSessionHasInput('outcome', 'success');
    }

    public function test_demo_save_can_simulate_failures(): void
    {
        $this->useLocalEnvironment();

        $this->postJson('/ui-kit/demo-save', ['name' => 'Amina', 'outcome' => 'server_error'])->assertStatus(500);
        $this->postJson('/ui-kit/demo-save', ['name' => 'Amina', 'outcome' => 'session_expired'])->assertStatus(419);
    }

    public function test_error_page_preview_only_serves_known_codes(): void
    {
        $this->useLocalEnvironment();

        $this->get('/ui-kit/errors/419')->assertOk()->assertSee(__('errors.419.title'));
        $this->get('/ui-kit/errors/418')->assertNotFound();
    }
}
