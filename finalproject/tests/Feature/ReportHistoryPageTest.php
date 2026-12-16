<?php

namespace Tests\Feature;

use Tests\TestCase;

class ReportHistoryPageTest extends TestCase
{
    public function test_dashboard_localizes_navigation_and_starts_with_private_workspace_hidden(): void
    {
        foreach (['ar' => 'rtl', 'en' => 'ltr'] as $locale => $direction) {
            $page = $this->withCookie('user_locale', $locale)->get(route('user.reports.history'));

            $page->assertOk()
                ->assertSee('lang="'.$locale.'" dir="'.$direction.'"', false)
                ->assertSee(__('history.intro', [], $locale))
                ->assertSee(__('history.search', [], $locale))
                ->assertSee('href="'.route('user.reports.index').'#report-choices"', false)
                ->assertSee('href="'.route('user.home').'#contact"', false)
                ->assertSee('id="history-workspace" class="site-container rh-layout" hidden', false)
                ->assertSee('data-view="list" aria-pressed="true"', false)
                ->assertSee('data-view="grid" aria-pressed="false"', false)
                ->assertSee('data-aid="'.asset('assets/user/images/reports/first-aid.webp').'"', false)
                ->assertDontSee('report-form-hero', false);

            foreach (['creature', 'bite'] as $type) {
                $page->assertSee(route('user.reports.show', ['type' => $type, 'id' => 0]), false);
            }
        }
    }
}
