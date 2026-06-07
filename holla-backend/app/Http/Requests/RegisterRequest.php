<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name'     => 'required|string|min:2|max:100',
            'email'    => 'required|email|unique:users,email',
            'phone'    => ['required', 'regex:/^6[5-9]\d{7}$/', 'unique:users,phone'],
            'password' => 'required|string|min:8',
            'role'     => 'required|in:client', // Seul 'client' autorisé depuis l'app mobile
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'     => 'Le nom est requis',
            'email.required'    => 'L\'email est requis',
            'email.unique'      => 'Cet email est déjà utilisé',
            'phone.required'    => 'Le numéro de téléphone est requis',
            'phone.regex'       => 'Numéro invalide. Format: 6XXXXXXXX',
            'phone.unique'      => 'Ce numéro est déjà utilisé',
            'password.min'      => 'Minimum 8 caractères',
            'role.in'           => 'Rôle non autorisé depuis cette interface',
        ];
    }

    // Retourne du JSON au lieu d'une redirection
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'Données invalides / Invalid data',
            'errors'  => $validator->errors(),
        ], 422));
    }
}
