<?php
namespace App\Http\Controllers;
use App\Models\CoffeeTable;
use Illuminate\Http\RedirectResponse;
class TableEntryController extends Controller { public function __invoke(string $token):RedirectResponse { $table=CoffeeTable::where('public_token',$token)->first(); if(!$table||!$table->is_active)return redirect()->route('menu')->with('table_unavailable','This table is currently unavailable. Please ask a Coffee Code team member.'); session()->forget('order_entry_source');session(['coffee_table_id'=>$table->id]); return redirect()->route('menu')->with('table_context',"Dining at {$table->name}"); } }
