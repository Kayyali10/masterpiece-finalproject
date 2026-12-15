<?php

namespace Tests\Feature;

use Tests\TestCase;

class BiteReportPageTest extends TestCase
{
    public function test_localized_form_preserves_the_four_steps_and_original_values(): void
    {
        foreach (['ar' => 'rtl', 'en' => 'ltr'] as $locale => $direction) {
            $response = $this->withCookie('user_locale', $locale)->get(route('user.reports.bite'));

            $response->assertOk()
                ->assertSee('lang="'.$locale.'" dir="'.$direction.'"', false)
                ->assertSeeInOrder([
                    __('bite.warning', [], $locale),
                    'id="report-guest"',
                    'id="report-workspace"',
                    'data-report-step="0"',
                    'data-report-step="1"',
                    'data-report-step="2"',
                    'data-report-step="3"',
                    'id="report-submit"',
                    'id="report-success"',
                ], false)
                ->assertSee('name="received_medical_care" value="" checked', false)
                ->assertSee('accept="image/jpeg,image/png,image/webp"', false)
                ->assertSee(__('bite.private', [], $locale));

            foreach (['أفعى', 'عقرب', 'عنكبوت', 'غير معروف'] as $value) {
                $response->assertSee('data-creature-type="'.$value.'" aria-pressed="false"', false);
            }

            foreach (__('bite.regions', [], 'ar') as $value) {
                $response->assertSee('option value="'.$value.'"', false);
            }
        }
    }
}
