<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class CreateOrderRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'partner_id'              => 'required|exists:partners,id',
            'items'                   => 'required|array|min:1',
            'items.*.product_id'      => 'required|exists:products,id',
            'items.*.quantity'        => 'required|integer|min:1|max:50',
            'delivery_address'        => 'required|string|min:5',
            'delivery_lat'            => 'nullable|numeric|between:-90,90',
            'delivery_lng'            => 'nullable|numeric|between:-180,180',
            'notes'                   => 'nullable|string|max:500',
            'idempotency_key'         => 'nullable|string',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'Données de commande invalides',
            'errors'  => $validator->errors(),
        ], 422));
    }
}
