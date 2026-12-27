<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasVerifiedEmail() ?? false;
    }

    public function rules(): array
    {
        $housing = Category::find($this->input('category'))?->section === 'housing';

        return [
            'title' => ['required', 'string', 'min:4', 'max:100'], 'description' => ['required', 'string', 'min:20', 'max:5000'],
            'category' => ['required', Rule::exists('categories', 'id')->where('active', true)],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:100000000'],
            'condition' => $housing ? ['exclude'] : ['required', Rule::in(['New', 'Good', 'Used'])],
            'state' => ['required', Rule::in(config('kopa.states'))], 'area' => ['required', 'string', 'min:2', 'max:80'],
            'available_from' => $housing ? ['nullable', 'date_format:Y-m-d'] : ['exclude'],
            'photos' => ['sometimes', 'array', 'max:4'],
            'photos.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
            'remove_media' => ['sometimes', 'array', 'max:4'], 'remove_media.*' => ['required', 'uuid', 'distinct'],
            'intent' => ['required', Rule::in(['draft', 'submit'])],
        ];
    }
}
