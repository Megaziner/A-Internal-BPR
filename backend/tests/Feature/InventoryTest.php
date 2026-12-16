<?php

namespace Tests\Feature;

use App\Domain\Inventory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class InventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_approval_is_atomic_and_retry_does_not_deduct_stock_twice(): void
    {
        $this->seed();
        $admin = User::where('username','admin')->firstOrFail();
        $officer = User::where('username','petugas.pkb')->firstOrFail();
        $lead = User::where('username','kepala.pkb')->firstOrFail();
        $inventory = app(Inventory::class);
        $inventory->createItem($admin,['code'=>'P-1','name'=>'Pulpen','unit'=>'pcs','stock'=>10]);
        $inventory->createItem($admin,['code'=>'K-1','name'=>'Kertas','unit'=>'rim','stock'=>1]);
        $pen = DB::table('atk_items')->where('code','P-1')->value('id');
        $paper = DB::table('atk_items')->where('code','K-1')->value('id');

        $token = $officer->createToken('uji',['mobile'])->plainTextToken;
        $headers = ['Authorization'=>'Bearer '.$token, 'Idempotency-Key'=>(string)Str::uuid()];
        $items = ['items'=>[['item_id'=>$pen,'quantity'=>3],['item_id'=>$paper,'quantity'=>2]]];
        $id = $this->postJson('/api/v1/atk/requests',$items,$headers)->assertOk()->json('id');
        $this->postJson('/api/v1/atk/requests',$items,$headers)->assertOk()->assertJsonPath('id',$id);
        $this->assertDatabaseCount('atk_requests',1);
        $this->assertDatabaseHas('atk_items',['id'=>$pen,'stock'=>10]);

        $decision = '/operasi/atk/pengajuan/'.$id.'/keputusan';
        $this->actingAs($lead,'web')->postJson($decision,['decision'=>'approve'])->assertForbidden();
        $this->actingAs($admin,'web')->postJson($decision,['decision'=>'approve'])->assertUnprocessable()->assertJsonValidationErrors('stock');
        $this->assertDatabaseHas('atk_items',['id'=>$pen,'stock'=>10]);
        $this->assertDatabaseHas('atk_requests',['id'=>$id,'status'=>'Menunggu']);

        $stock = ['quantity'=>3,'operation_key'=>(string)Str::uuid()];
        $this->post('/operasi/atk/barang/'.$paper.'/stok',$stock)->assertRedirect();
        $this->post('/operasi/atk/barang/'.$paper.'/stok',$stock)->assertRedirect();
        $this->post($decision,['decision'=>'approve'])->assertRedirect();
        $this->post($decision,['decision'=>'approve'])->assertRedirect();

        $this->assertDatabaseHas('atk_requests',['id'=>$id,'status'=>'Disetujui']);
        $this->assertDatabaseHas('atk_items',['id'=>$pen,'stock'=>7]);
        $this->assertDatabaseHas('atk_items',['id'=>$paper,'stock'=>2]);
        $this->assertSame(2, DB::table('atk_movements')->where('request_id',$id)->count());
    }
}
