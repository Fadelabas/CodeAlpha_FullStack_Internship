<?php

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use Illuminate\Http\{JsonResponse, Request};

class PushSubscriptionController extends Controller
{
    public function config(): JsonResponse
    {
        return response()->json(['public_key'=>config('webpush.vapid.public_key')]);
    }

    public function store(Request $request): JsonResponse
    {
        $data=$request->validate(['endpoint'=>'required|url|max:2048','keys.p256dh'=>'required|string|max:500','keys.auth'=>'required|string|max:500','content_encoding'=>'nullable|string|max:30']);
        $record=PushSubscription::updateOrCreate(['endpoint_hash'=>hash('sha256',$data['endpoint'])],['user_id'=>$request->user()->id,'endpoint'=>$data['endpoint'],'public_key'=>$data['keys']['p256dh'],'auth_token'=>$data['keys']['auth'],'content_encoding'=>$data['content_encoding']??'aesgcm','last_used_at'=>now()]);
        return response()->json(['subscribed'=>true,'id'=>$record->id]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $data=$request->validate(['endpoint'=>'required|url|max:2048']);
        PushSubscription::where('user_id',$request->user()->id)->where('endpoint_hash',hash('sha256',$data['endpoint']))->delete();
        return response()->json(['subscribed'=>false]);
    }
}
