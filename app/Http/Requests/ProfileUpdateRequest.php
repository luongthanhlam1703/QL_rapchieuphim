<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->input('name') === '') {
            $this->merge(['name' => $this->user()->username ?? $this->user()->name]);
        }

        if ($this->input('so_dien_thoai') === '') {
            $this->merge(['so_dien_thoai' => null]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'so_dien_thoai' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique(User::class, 'so_dien_thoai')->ignore($this->user()->id),
            ],
            'avatar' => ['nullable', 'image', 'max:5120'],
            'avatar_position_x' => ['nullable', 'integer', 'min:0', 'max:100'],
            'avatar_position_y' => ['nullable', 'integer', 'min:0', 'max:100'],
            'avatar_scale' => ['nullable', 'integer', 'min:110', 'max:300'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Email nay da ton tai, vui long dung email khac.',
            'so_dien_thoai.unique' => 'So dien thoai nay da ton tai, vui long dung so khac.',
        ];
    }
}
