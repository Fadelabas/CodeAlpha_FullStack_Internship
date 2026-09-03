<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;use App\Models\CoffeeTable;use Endroid\QrCode\QrCode;use Endroid\QrCode\Writer\PngWriter;use Illuminate\Http\Request;use Illuminate\Http\RedirectResponse;use Illuminate\Http\Response;use Illuminate\Support\Str;use Illuminate\View\View;
class CoffeeTableController extends Controller {
 public function index():View{return view('admin.tables.index',['tables'=>CoffeeTable::orderBy('sort_order')->get()]);}
 public function create():View{return view('admin.tables.form',['table'=>new CoffeeTable]);}
 public function store(Request $r):RedirectResponse{$d=$this->data($r);CoffeeTable::create($d);return redirect()->route('admin.tables.index')->with('success','Table created.');}
 public function edit(CoffeeTable $table):View{return view('admin.tables.form',compact('table'));}
 public function update(Request $r,CoffeeTable $table):RedirectResponse{$table->update($this->data($r,$table));return redirect()->route('admin.tables.index')->with('success','Table updated.');}
 public function regenerate(CoffeeTable $table):RedirectResponse{$table->update(['public_token'=>Str::uuid()]);return back()->with('success','QR token regenerated.');}
 public function qr(CoffeeTable $table):Response{$url=route('table.entry',$table->public_token);$result=(new PngWriter)->write(new QrCode(data:$url,size:500,margin:20));return response($result->getString(),200,['Content-Type'=>$result->getMimeType(),'Content-Disposition'=>'inline; filename="'.Str::slug($table->name).'-qr.png"']);}
 public function generalQr():Response{$result=(new PngWriter)->write(new QrCode(data:route('general-qr.entry'),size:500,margin:20));return response($result->getString(),200,['Content-Type'=>$result->getMimeType(),'Content-Disposition'=>'inline; filename="coffee-code-menu-order-qr.png"']);}
 public function generalPrint():View{return view('admin.tables.general-print');}
 public function print(CoffeeTable $table):View{return view('admin.tables.print',['tables'=>collect([$table])]);} public function printAll():View{return view('admin.tables.print',['tables'=>CoffeeTable::where('is_active',true)->orderBy('sort_order')->get()]);}
 private function data(Request $r,?CoffeeTable $table=null):array{return $r->validate(['name'=>['required','string','max:100'],'table_number'=>['required','string','max:30','unique:coffee_tables,table_number,'.($table?->id??'NULL')],'sort_order'=>['required','integer','min:0'],'is_active'=>['nullable','boolean']])+['is_active'=>$r->boolean('is_active')];}
}
