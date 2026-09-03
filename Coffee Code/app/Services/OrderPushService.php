<?php

namespace App\Services;

use App\Models\{Order, PushSubscription};
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\{Subscription, WebPush};
use Throwable;

class OrderPushService
{
    public function sendNewOrder(Order $order): void
    {
        $vapid=config('webpush.vapid');
        if (!$vapid['subject'] || !$vapid['public_key'] || !$vapid['private_key']) return;

        try {
            $webPush=new WebPush(['VAPID'=>['subject'=>$vapid['subject'],'publicKey'=>$vapid['public_key'],'privateKey'=>$vapid['private_key']]]);
            $order->loadMissing('items');
            $type=$order->normalizedType();
            $context=$type==='dine_in'?'Table '.($order->table_number_snapshot?:$order->table_name_snapshot):ucfirst($type);
            $payload=json_encode(['title'=>'Coffee Code — New Order','body'=>$context.' · '.$order->items->sum('quantity').' items · $'.number_format((float)$order->grand_total,2),'url'=>route('cashier.orders.index',['status'=>'new','order'=>$order->id]),'orderId'=>$order->id,'tag'=>'order-'.$order->id],JSON_UNESCAPED_SLASHES);
            $records=PushSubscription::with('user')->whereHas('user',fn($q)=>$q->where('active',true)->whereIn('role',['cashier','admin','manager']))->get()->keyBy('endpoint');
            foreach($records as $record)$webPush->queueNotification(Subscription::create(['endpoint'=>$record->endpoint,'publicKey'=>$record->public_key,'authToken'=>$record->auth_token,'contentEncoding'=>$record->content_encoding]),$payload);
            foreach($webPush->flush() as $report){$record=$records->get($report->getRequest()->getUri()->__toString());if($report->isSuccess())$record?->update(['last_used_at'=>now()]);elseif($report->isSubscriptionExpired())$record?->delete();}
        } catch (Throwable $exception) {
            Log::warning('New-order Web Push failed without affecting the order.', ['order_id'=>$order->id,'error'=>$exception->getMessage()]);
        }
    }
}
