<?php

namespace Tests\Feature;

use Tests\TestCase;

class ReportsLandingTest extends TestCase
{
    public function test_guests_see_emergency_guidance_before_both_report_links_in_each_language(): void
    {
        foreach (['ar' => 'rtl', 'en' => 'ltr'] as $locale => $direction) {
            $response = $this->withCookie('user_locale', $locale)->get(route('user.reports.index'));

            $response->assertOk()
                ->assertSee('lang="'.$locale.'" dir="'.$direction.'"', false)
                ->assertSeeInOrder([
                    __('reports.warning', [], $locale),
                    'href="'.route('user.reports.bite').'"',
                    'href="'.route('user.reports.creature').'"',
                    'href="'.route('user.reports.history').'"',
                ], false);
        }
    }
}
