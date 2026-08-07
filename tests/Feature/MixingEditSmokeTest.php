<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class MixingEditSmokeTest extends TestCase
{
    public function test_edit_page_renders_after_finish(): void
    {
        $user = User::first();
        $this->assertNotNull($user);

        $response = $this->actingAs($user)->get(route('ppic.mixing.edit', 3));

        $content = (string) $response->getContent();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('LCA/0001/03A/040526', $content);
        $this->assertStringContainsString('Deodorant Spray Baby Fresh', $content);
        $this->assertStringContainsString('Tambah Bahan Baku', $content);
    }
}
