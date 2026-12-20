<?php

namespace Tests\Feature;

use App\Models\LinktreeEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LinktreeTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_view_dan_link_click_tersimpan_di_database()
    {
        $this->postJson(route('linktree.track'), [
            'affiliator_id' => 'RINA',
            'visitor_token' => 'abc-123',
            'is_new' => '1',
            'event_type' => 'page_view',
        ])->assertOk()->assertJson(['status' => 'ok']);

        $this->postJson(route('linktree.track'), [
            'affiliator_id' => 'RINA',
            'visitor_token' => 'abc-123',
            'is_new' => '0',
            'event_type' => 'link_click',
            'link_url' => 'https://jagotes.id/cpns/checkout/?code=RINA',
        ])->assertOk();

        $this->assertSame(2, LinktreeEvent::where('affiliator_id', 'RINA')->count());
        $this->assertTrue(LinktreeEvent::where('event_type', 'page_view')->first()->is_new);
        $this->assertFalse(LinktreeEvent::where('event_type', 'link_click')->first()->is_new);
        $this->assertSame(now()->toDateString(), LinktreeEvent::first()->event_date->toDateString());
    }

    public function test_event_type_tidak_dikenal_ditolak()
    {
        $this->postJson(route('linktree.track'), [
            'affiliator_id' => 'RINA',
            'visitor_token' => 'abc-123',
            'event_type' => 'hapus_semua',
        ])->assertStatus(422);

        $this->assertSame(0, LinktreeEvent::count());
    }

    public function test_tracking_dikecualikan_dari_csrf()
    {
        $prop = new \ReflectionProperty(\App\Http\Middleware\VerifyCsrfToken::class, 'except');
        $prop->setAccessible(true);
        $middleware = new \App\Http\Middleware\VerifyCsrfToken(app(), app('encrypter'));
        $this->assertContains('biolink/track', $prop->getValue($middleware));
    }

    public function test_biolink_dialihkan_ke_landing_cpns_dengan_query_terjaga()
    {
        config(['services.jagotes.biolink_redirect_cpns' => true]);

        $this->get('/u/RINA?v=video-1')->assertRedirect(route('landing.cpns', ['referral_code' => 'RINA', 'v' => 'video-1']));
    }
}
