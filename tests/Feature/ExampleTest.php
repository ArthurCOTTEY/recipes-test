<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_to_a_localized_home_page()
    {
        $response = $this->get(route('home'), ['Accept-Language' => 'fr-FR,fr;q=0.9']);

        $response->assertRedirect(route('fr.home'));
    }
}
