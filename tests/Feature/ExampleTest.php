<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_home_page_redirects_to_the_register(): void
    {
        $this->get('/')->assertRedirect('/pos');
    }
}
