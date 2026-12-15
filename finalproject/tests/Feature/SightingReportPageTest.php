<?php

namespace Tests\Feature;

use Tests\TestCase;

class SightingReportPageTest extends TestCase
{
    public function test_sighting_form_keeps_optional_photos_and_original_category_values_in_both_locales(): void
    {
        foreach (['ar' => 'rtl', 'en' => 'ltr'] as $locale => $direction) {
            $page = $this->withCookie('user_locale', $locale)->get(route('user.reports.creature'));

            $page->assertOk()
                ->assertSee('lang="'.$locale.'" dir="'.$direction.'"', false)
                ->assertSeeInOrder([
                    __('sighting.safety', [], $locale),
                    'id="report-guest"',
                    'id="report-workspace"',
                    'data-report-step="0"',
                    'data-report-step="1"',
                    'id="report-ai-button"',
                    'data-report-step="2"',
                    'data-report-step="3"',
                    'id="report-confirmation"',
                    'id="report-submit"',
                    'id="report-success"',
                ], false)
                ->assertSee('name="quantity" type="number" min="1" max="10000" step="1"', false)
                ->assertSee('name="image" type="file" accept="image/jpeg,image/png,image/webp" hidden>', false)
                ->assertSee('id="report-ai-button" type="button" class="btn-primary" disabled', false)
                ->assertSee(__('sighting.confirm', [], $locale));

            foreach (['أفعى', 'عقرب', 'عنكبوت', 'غير معروف'] as $value) {
                $page->assertSee('data-creature-type="'.$value.'" aria-pressed="false"', false);
            }
        }
    }
}
