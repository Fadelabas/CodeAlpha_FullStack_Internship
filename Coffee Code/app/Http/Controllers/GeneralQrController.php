<?php
namespace App\Http\Controllers;use Illuminate\Http\RedirectResponse;
class GeneralQrController extends Controller{public function __invoke():RedirectResponse{session()->forget('coffee_table_id');session(['order_entry_source'=>'general_qr']);return redirect()->route('menu')->with('general_qr','Coffee Code menu and ordering.');}}
