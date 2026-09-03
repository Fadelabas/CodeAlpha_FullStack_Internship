<?php
namespace App\Http\Controllers;
use App\Http\Requests\StoreOrderRequest;
use App\Models\{CoffeeTable,DeliveryArea,MenuItem,Order};
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\OrderPushService;

class OrderController extends Controller
{
 public function store(StoreOrderRequest $request, OrderPushService $push):JsonResponse {
  $data=$request->validated();
  if($existing=Order::where('submission_token',$data['submission_token'])->first()) return $this->success($existing);
  $requested=collect($data['items'])->keyBy('id'); $menu=MenuItem::whereIn('id',$requested->keys())->where('active',true)->where('available',true)->get()->keyBy('id');
  if($menu->count()!==$requested->count()) throw ValidationException::withMessages(['items'=>'One or more items are no longer available.']);
  $order=DB::transaction(function()use($data,$requested,$menu){
   $subtotal=round($requested->map(fn($row,$id)=>(float)$menu[$id]->price*$row['quantity'])->sum(),2); $type=$data['order_type']==='pickup'?'takeaway':$data['order_type'];
   $table=$type==='dine_in'?CoffeeTable::where('is_active',true)->findOrFail($data['coffee_table_id']):null; $area=$type==='delivery'?DeliveryArea::where('is_active',true)->findOrFail($data['delivery_area_id']):null;
   if ($area && $subtotal < (float) $area->minimum_order) throw ValidationException::withMessages(['items' => 'This delivery area has a minimum order of $'.number_format((float) $area->minimum_order, 2).'.']);
   $deliveryFee=$area ? round((float) $area->fee, 2) : 0;
   $source=$table&&(int)session('coffee_table_id')===$table->id?'table_qr':(session('order_entry_source')==='general_qr'?'general_qr':'website');
   $order=Order::create(['public_reference'=>$this->reference(),'submission_token'=>$data['submission_token'],'customer_name'=>$data['customer_name'],'phone'=>$data['phone'],'order_type'=>$type,'coffee_table_id'=>$table?->id,'table_number'=>$table?->table_number,'table_name_snapshot'=>$table?->name,'table_number_snapshot'=>$table?->table_number,'delivery_area_id'=>$area?->id,'delivery_area_snapshot'=>$area?->name,'delivery_address'=>$type==='delivery'?($data['delivery_address']??null):null,'building'=>$type==='delivery'?($data['building']??null):null,'floor_apartment'=>$type==='delivery'?($data['floor_apartment']??null):null,'landmark'=>$type==='delivery'?($data['landmark']??null):null,'maps_url'=>$type==='delivery'?($data['maps_url']??null):null,'note'=>$data['note']??null,'subtotal'=>$subtotal,'delivery_fee'=>$deliveryFee,'grand_total'=>round($subtotal+$deliveryFee,2),'source'=>$source,'payment_status'=>'unpaid','status'=>'new','ordered_at'=>now()]);
   foreach($requested as$id=>$row){$item=$menu[$id];$order->items()->create(['menu_item_id'=>$id,'item_name_snapshot'=>$item->name,'unit_price_snapshot'=>$item->price,'quantity'=>$row['quantity'],'line_total'=>(float)$item->price*$row['quantity']]);}
   $order->statusEvents()->create(['to_status'=>'new','created_at'=>now()]); return $order;
  }); DB::afterCommit(fn()=> $push->sendNewOrder($order));if($order->source==='general_qr')session()->forget('order_entry_source');return $this->success($order);
 }
 private function success(Order $order):JsonResponse { return response()->json(['message'=>'Order received.','reference'=>$order->public_reference,'order_type'=>$order->normalizedType(),'table'=>$order->table_number_snapshot,'subtotal'=>(float)$order->subtotal,'delivery_fee'=>(float)$order->delivery_fee,'total'=>(float)$order->grand_total],201); }
 private function reference():string { do{$reference='CC-'.strtoupper(substr(bin2hex(random_bytes(4)),0,6));}while(Order::where('public_reference',$reference)->exists());return $reference; }
}
