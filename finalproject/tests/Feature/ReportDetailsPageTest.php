<?php

namespace Tests\Feature;

use Tests\TestCase;

class ReportDetailsPageTest extends TestCase
{
    public function test_report_shell_localizes_navigation_and_conceals_details_until_authorized(): void
    {
        foreach (['ar' => 'rtl', 'en' => 'ltr'] as $locale => $direction) {
            foreach (['bite', 'creature'] as $type) {
                $page = $this->withCookie('user_locale', $locale)
                    ->get(route('user.reports.show', ['type' => $type, 'id' => 23]));

                $page->assertOk()
                    ->assertSee('lang="'.$locale.'" dir="'.$direction.'"', false)
                    ->assertSee(__('details.title', [], $locale))
                    ->assertSee('data-report-type="'.$type.'" data-report-id="23"', false)
                    ->assertSee('id="details-workspace" class="rd-layout" hidden', false)
                    ->assertSee('href="'.route('user.reports.history').'"', false)
                    ->assertSee('href="'.route('user.reports.index').'#report-choices"', false)
                    ->assertSee('href="'.route('user.login').'"', false)
                    ->assertSee('aria-controls="rd-files"', false)
                    ->assertSee('id="details-status-summary"', false)
                    ->assertDontSee('admin_notes', false);

                if ($type === 'bite') {
                    $page->assertSee('id="details-show-image"', false)
                        ->assertSee('id="details-hide-image"', false)
                        ->assertSee('data-detail="symptoms"', false)
                        ->assertDontSee('id="details-expand-image"', false)
                        ->assertDontSee('bite-reports/23/image', false);
                } else {
                    $page->assertSee('data-detail="observed_at"', false)
                        ->assertSee('data-detail="quantity"', false)
                        ->assertSee('id="details-expand-image"', false)
                        ->assertDontSee('id="details-show-image"', false)
                        ->assertDontSee('data-detail="symptoms"', false);
                }
            }
        }
    }
}
