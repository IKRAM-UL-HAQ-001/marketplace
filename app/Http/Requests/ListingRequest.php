<?php

namespace App\Http\Requests;

use App\Support\Catalog;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSeller() === true;
    }

    protected function prepareForValidation(): void
    {
        $price = str_replace([' ', ','], ['', '.'], (string) $this->input('price'));
        $phone = $this->filled('contact_phone')
            ? PhoneNumber::normalize($this->input('contact_phone')) ?? $this->input('contact_phone')
            : null;

        $this->merge([
            'price' => $price === '' ? null : $price,
            'contact_phone' => $phone,
            'is_negotiable' => $this->boolean('is_negotiable'),
            'has_whatsapp' => $this->boolean('has_whatsapp'),
        ]);
    }

    public function rules(): array
    {
        $creating = $this->isMethod('POST');
        $max = (int) config('marketplace.max_images');

        return [
            'title' => ['required', 'string', 'min:5', 'max:120'],
            'category_id' => ['required', 'integer', Rule::in(Catalog::categories()->keys())],
            'city_id' => ['required', 'integer', Rule::in(Catalog::cities()->keys())],
            'price' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'is_negotiable' => ['boolean'],
            'condition' => ['required', Rule::in(config('marketplace.conditions'))],
            'description' => ['required', 'string', 'min:20', 'max:4000'],
            'district' => ['nullable', 'string', 'max:120'],
            'contact_name' => ['required', 'string', 'max:120'],
            'contact_phone' => ['required', 'regex:/^\+994[1-9][0-9]{8}$/'],
            'contact_email' => ['nullable', 'email:rfc', 'max:190'],
            'has_whatsapp' => ['boolean'],
            'address' => ['nullable', 'string', 'max:255'],
            'images' => [$creating ? 'required' : 'nullable', 'array', 'max:'.$max],
            'images.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:'.config('marketplace.max_image_kb')],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer'],
            'cover_id' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'contact_phone.regex' => __('validation.msg.phone'),
            'images.required' => __('validation.msg.images_required'),
        ];
    }
}
