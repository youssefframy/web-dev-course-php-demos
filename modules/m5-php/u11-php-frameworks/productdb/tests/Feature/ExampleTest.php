<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * The home page now sends visitors to the product list.
     */
    public function test_the_home_page_redirects_to_the_product_list(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/products');
    }
}
