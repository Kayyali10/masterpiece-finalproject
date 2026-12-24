<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

class OrdersPresentationTest extends TestCase
{
    public function test_order_pages_are_localized_and_use_existing_routes(): void
    {
        foreach(['ar'=>'طلباتي','en'=>'My Orders'] as $locale=>$label){
            $this->withCookie('user_locale',$locale)->get(route('user.store.orders.index'))->assertOk()
                ->assertSee($label)->assertSee('id="order-filter"',false)->assertSee('id="orders-list"',false);
            $this->withCookie('user_locale',$locale)->get(route('user.store.orders.show',['id'=>1]))->assertOk()
                ->assertSee('id="order-detail"',false)->assertSee('data-id="1"',false);
        }
    }
    public function test_historical_order_information_is_owned_and_preserved(): void
    {
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:','database.connections.sqlite.url'=>null]);
        DB::purge('sqlite');
        $this->assertSame(':memory:',DB::connection()->getDatabaseName());
        foreach(glob(database_path('migrations/*.php')) as $file){
            if(preg_match('/create_(users|admins|product_categories|products|addresses|orders|order_items|payments)_table|update_(products|orders|order_items)_table/',basename($file)))(require $file)->up();
        }
        $owner=User::factory()->create();$other=User::factory()->create();
        DB::table('product_categories')->insert(['name'=>'test']);
        DB::table('products')->insert(['category_id'=>1,'name'=>'Current name','description'=>'Current','price'=>'99.00','slug'=>'sample','sku'=>'sample']);
        $id=DB::table('orders')->insertGetId(['user_id'=>$owner->id,'order_number'=>'TEST-1','recipient_name'=>'Owner','phone'=>'0790000000','shipping_address'=>'Private address','subtotal'=>'25.00','shipping_fee'=>'3.00','total_amount'=>'28.00','status'=>'shipped']);
        DB::table('order_items')->insert(['order_id'=>$id,'product_id'=>1,'product_name'=>'Historical name','product_sku'=>'old','quantity'=>2,'unit_price'=>'12.50','subtotal'=>'25.00']);
        Sanctum::actingAs($owner);
        $this->getJson('/api/user/orders/'.$id)->assertOk()->assertJsonPath('data.order_items.0.product_name','Historical name')->assertJsonPath('data.order_items.0.unit_price','12.50')->assertJsonPath('data.total_amount','28.00');
        $this->getJson('/api/user/orders?status=shipped')->assertOk()->assertJsonPath('data.total',1);
        Sanctum::actingAs($other);
        $this->getJson('/api/user/orders/'.$id)->assertNotFound()->assertDontSee('Private address');
        $this->getJson('/api/user/orders')->assertOk()->assertJsonPath('data.total',0);
    }
}

