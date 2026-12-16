<?php

namespace App\Http\Requests\Tenant;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Detectar si estamos en una actualización (ruta tiene el modelo product)
        $product = $this->route('product');
        $productId = $product?->id;

        $skuRule  = $productId
            ? \Illuminate\Validation\Rule::unique('products', 'sku')->ignore($productId)
            : 'unique:products,sku';

        $slugRule = $productId
            ? \Illuminate\Validation\Rule::unique('products', 'slug')->ignore($productId)
            : 'unique:products,slug';

        $rules = [
            'category_id'    => ['required', 'exists:categories,id'],
            'subcategory_id' => [
                'nullable',
                \Illuminate\Validation\Rule::exists('subcategories', 'id')
                    ->where(fn ($q) => $q->where('category_id', $this->input('category_id'))),
            ],
            'sku'            => ['required', 'string', $skuRule, 'max:255'],
            'name'        => ['required', 'string', 'max:255'],
            'slug'        => ['required', 'string', $slugRule, 'max:255'],
            'description' => ['nullable', 'string'],
            'price'       => ['required', 'numeric', 'min:0'],
            'sale_price'  => ['nullable', 'numeric', 'min:0'],
            'show_price'  => ['required', 'boolean'],
            'stock'       => ['required', 'integer', 'min:0'],
            'show_stock'  => ['required', 'boolean'],
            'status'      => ['required', 'boolean'],
            'attributes'     => ['nullable', 'array'],
            'image'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'], // Max 2MB
            'image_2'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'], // Max 2MB
            'remove_image_2' => ['nullable', 'boolean'],
            'video_url'      => ['nullable', 'string', 'url', 'max:500'], // TikTok
            'facebook_url'=> ['nullable', 'string', 'url', 'max:500'],
            'youtube_url' => ['nullable', 'string', 'url', 'max:500'],
            'instagram_url'=> ['nullable', 'string', 'url', 'max:500'],
        ];

        // Dynamic validation: if category is selected, enforce required attributes
        if ($this->has('category_id') && $this->category_id) {
            $category = Category::find($this->category_id);
            if ($category) {
                // Get required attributes for this category
                $requiredAttributes = $category->attributes()->wherePivot('is_required', true)->get();
                
                foreach ($requiredAttributes as $attribute) {
                    // For required attributes, we ensure they exist in the attributes array
                    // For example: attributes.5
                    $rules["attributes.{$attribute->id}"] = ['required'];
                }
            }
        }

        return $rules;
    }

    /**
     * Get the error messages for the defined validation rules.
     */
    public function messages(): array
    {
        return [
            'attributes.*.required' => 'Este atributo es obligatorio para la categoría seleccionada.',
            'image.max' => 'La imagen no puede pesar más de 2MB.',
            'image.image' => 'El archivo debe ser una imagen válida (jpg, jpeg, png, webp).',
            'image_2.max' => 'La segunda imagen no puede pesar más de 2MB.',
            'image_2.image' => 'El segundo archivo debe ser una imagen válida (jpg, jpeg, png, webp).',
        ];
    }
}
