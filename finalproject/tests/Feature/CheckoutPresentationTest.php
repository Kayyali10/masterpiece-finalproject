<?php
namespace Tests\Feature;

use Tests\TestCase;

class CheckoutPresentationTest extends TestCase
{
    public function test_checkout_retains_fields_and_localizes_card_payment_copy(): void
    {
        foreach (['ar'=>'إتمام الطلب','en'=>'Checkout'] as $locale=>$title) {
            $this->withCookie('user_locale',$locale)->get(route('user.store.checkout'))
                ->assertOk()->assertSee($title)
                ->assertSee('id="checkout-form"',false)
                ->assertSee('name="recipient_name"',false)
                ->assertSee('name="phone"',false)
                ->assertSee('name="notes"',false)
                ->assertSee('value="cash_on_delivery"',false)
                ->assertSee('id="checkout-summary"',false)
                ->assertSee('aria-current="step"',false)
                ->assertDontSee('name="card_number"',false)
                ->assertDontSee('name="cvv"',false);
        }
    }
}

