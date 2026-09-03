<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[+0-9()\s-]{7,30}$/'],
            'order_type' => ['required', Rule::in(['pickup','takeaway','dine_in','delivery'])],
            'coffee_table_id' => ['nullable','required_if:order_type,dine_in','integer',Rule::exists('coffee_tables','id')->where('is_active',true)],
            'delivery_area_id' => ['nullable','required_if:order_type,delivery','integer',Rule::exists('delivery_areas','id')->where('is_active',true)],
            'delivery_address' => ['nullable','required_if:order_type,delivery','string','max:500'],
            'building' => ['nullable','string','max:120'], 'floor_apartment' => ['nullable','string','max:120'], 'landmark' => ['nullable','string','max:200'],
            'maps_url' => ['nullable','url:http,https','max:500','regex:/^https?:\/\/(?:www\.)?(?:google\.[^\/]+\/maps|maps\.google\.[^\/]+|maps\.app\.goo\.gl)\//i'],
            'submission_token' => ['required','uuid'],
            'note' => ['nullable', 'string', 'max:500'],
            'website' => ['nullable', 'max:0'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
        ];
    }

    public function messages():array { return ['customer_name.required'=>'Name is required.','phone.required'=>'Phone number is required.','coffee_table_id.required_if'=>'Please select a table.','delivery_area_id.required_if'=>'Please select a delivery area.','delivery_address.required_if'=>'Please enter the delivery address.','maps_url.url'=>'Please enter a valid Google Maps link.','maps_url.regex'=>'Please enter a valid Google Maps link.','items.required'=>'Your order is empty.','items.min'=>'Your order is empty.']; }
}
