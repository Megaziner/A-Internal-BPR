<?php

namespace App\Http;

use App\Domain\Inventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class InventoryController
{
    private const MONEY = 'nullable|integer|min:1|max:1000000000';
    private const CATEGORY = 'nullable|string|max:80';

    public function mobileItems(Request $request, Inventory $inventory): array
    {
        return Input::page($inventory->items()->where('active', true)->select('id','code','name','unit','stock','category'), $request);
    }

    public function mobileRequests(Request $request, Inventory $inventory): array
    {
        $status=$request->validate(['status'=>'nullable|in:Menunggu,Disetujui,Ditolak'])['status']??null;
        $query=$inventory->requests($request->user(), personal: true)->when($status,fn($q)=>$q->where('r.status',$status));
        $page = Input::page($query, $request);
        $page['data'] = $inventory->attachItems($page['data']);
        return $page;
    }

    public function mobileSubmit(Request $request, Inventory $inventory): array
    {
        return $inventory->submit($request->user(), $this->validateRequest($request), $request->header('Idempotency-Key',''), personal: true);
    }

    public function submit(Request $request, Inventory $inventory)
    {
        abort_unless(Inventory::canRequest($request->user()), 403);
        $key = $request->validate(['client_key'=>'required|uuid'])['client_key'];
        $items = $request->input('items');
        if (is_array($items)) {
            $request->merge(['items'=>array_values(array_filter($items, fn($item) =>
                !is_array($item) || filled($item['item_id']??null) || filled($item['quantity']??null)
            ))]);
        }
        $inventory->submit($request->user(), $this->validateRequest($request), $key);
        return redirect('/panel/ringkasan?tab=atk')->with('notice', 'Pengajuan ATK dikirim.');
    }

    public function createItem(Request $request, Inventory $inventory)
    {
        Gate::authorize('manage-catalog');
        $input = $request->validate([
            'code'=>['required','string','regex:/^[a-zA-Z0-9_.-]+$/D','max:32'],
            'name'=>'required|string|max:100','unit'=>'required|string|max:24','stock'=>'nullable|integer|min:0|max:'.Inventory::STOCK_LIMIT,
            'category'=>self::CATEGORY,'reference_price'=>self::MONEY,
        ]);
        $inventory->createItem($request->user(), $input);
        return redirect('/panel/ringkasan?tab=atk')->with('notice', 'Barang ATK ditambahkan.');
    }

    public function receive(Request $request, int $id, Inventory $inventory)
    {
        Gate::authorize('manage-catalog');
        $input = $request->validate([
            'quantity'=>'required|integer|min:1|max:'.Inventory::STOCK_LIMIT,
            'note'=>'nullable|string|max:250','operation_key'=>'required|uuid',
            'unit_price'=>self::MONEY,'document_no'=>'nullable|string|max:80',
        ]);
        $inventory->receive($request->user(), $id, (int)$input['quantity'], $input['note']??null, $input['operation_key'],
            isset($input['unit_price'])?(int)$input['unit_price']:null, $input['document_no']??null);
        return redirect('/panel/ringkasan?tab=atk')->with('notice', 'Stok masuk tercatat.');
    }

    public function decide(Request $request, string $id, Inventory $inventory)
    {
        Gate::authorize('manage-catalog');
        $input = $request->validate([
            'decision'=>'required|in:approve,reject','decision_note'=>'nullable|required_if:decision,reject|string|max:500',
        ]);
        $inventory->decide($request->user(), $id, $input['decision']==='approve', $input['decision_note']??null);
        $message = $input['decision']==='approve' ? 'Pengajuan disetujui dan stok telah diperbarui.' : 'Pengajuan ditolak.';
        return redirect('/panel/ringkasan?tab=atk&atk_view=pengajuan')->with('notice', $message);
    }

    public function catalogue(Request $request, int $id, Inventory $inventory)
    {
        Gate::authorize('manage-catalog');
        $values=$request->validate(['category'=>self::CATEGORY,'reference_price'=>self::MONEY]);
        $inventory->updateCatalogue($request->user(),$id,$values);
        return redirect('/panel/ringkasan?tab=atk')->with('notice','Kategori dan harga acuan disimpan.');
    }

    public function budget(Request $request, Inventory $inventory)
    {
        Gate::authorize('manage-catalog');
        $values=$request->validate([
            'month'=>'required|date_format:Y-m','amount'=>'required|integer|min:0|max:1000000000000',
            'note'=>'nullable|string|max:250',
        ]);
        $inventory->saveBudget($request->user(),$values['month'].'-01',(int)$values['amount'],$values['note']??null);
        return redirect('/panel/ringkasan?tab=atk&atk_view=mutasi')->with('notice','Anggaran bulanan disimpan.');
    }

    private function validateRequest(Request $request): array
    {
        return $request->validate([
            'note'=>'nullable|string|max:500','items'=>'required|array|min:1|max:'.Inventory::REQUEST_LIMIT,
            'items.*'=>'required|array:item_id,quantity','items.*.item_id'=>'required|integer|min:1|distinct',
            'items.*.quantity'=>'required|integer|min:1|max:1000000',
        ]);
    }
}
