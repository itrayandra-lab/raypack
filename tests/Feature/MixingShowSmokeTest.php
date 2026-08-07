<?php

namespace Tests\Feature;

use App\Models\ProductionItem;
use App\Models\User;
use Tests\TestCase;

class MixingShowSmokeTest extends TestCase
{
    public function test_mixing_show_renders_for_item_3(): void
    {
        $user = User::first();
        $this->assertNotNull($user, 'no user found');

        $response = $this->actingAs($user)
            ->get(route('ppic.mixing.show', 3));

        $status = $response->getStatusCode();
        $content = (string) $response->getContent();
        file_put_contents(sys_get_temp_dir() . '/mixing_show_response.html', $content);
        file_put_contents(sys_get_temp_dir() . '/mixing_show_status.txt', 'STATUS: ' . $status . PHP_EOL . 'LEN: ' . strlen($content));

        $this->assertSame(200, $status, 'status was ' . $status . ', len=' . strlen($content));
        $this->assertStringContainsString('LCA/0001/03A/040526', $content);
        $this->assertStringContainsString('Deodorant Spray Baby Fresh', $content);
        $this->assertStringContainsString('TAWAS', $content);
    }
}
