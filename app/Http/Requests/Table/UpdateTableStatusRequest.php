<?php

namespace App\Http\Requests\Table;

use App\Enums\TableStatusEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateTableStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', new Enum(TableStatusEnum::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status is required.',
            'status.Illuminate\Validation\Rules\Enum' => 'Status must be one of: available, reserved, inactive.',
        ];
    }
}
