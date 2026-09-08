<?php
namespace App\Http\Controllers;
use App\Http\Requests\ContactRequest;
use App\Models\Testimonial;
use Illuminate\Http\RedirectResponse;
class ContactController extends Controller {
 public function store(ContactRequest $request): RedirectResponse {
  $data=$request->validated();
  Testimonial::create(['customer_name'=>$data['name'],'quote'=>$data['feedback'],'rating'=>$data['rating'],'phone'=>$data['phone']??null,'email'=>$data['email']??null,'active'=>false,'status'=>'pending','sort_order'=>0]);
  return back()->with('success','Thank you for your feedback.');
 }
}
