<?php

namespace Tests\Feature;

use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    public function test_opening_a_post_only_address_shows_a_clear_page_not_the_framework_error(): void
    {
        $this->get('/crm/logout')
            ->assertStatus(405)
            ->assertSee('Pagina nu se poate deschide direct')
            ->assertDontSee('Oops! An Error Occurred');
    }
}
