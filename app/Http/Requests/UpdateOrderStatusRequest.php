<?php

namespace App\Http\Requests;

use App\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }


    public function rules(): array
    {
        return [
            'status' => ['required', new Enum(OrderStatus::class)],
            'driver_id' => [
                Rule::requiredIf(fn () => $this->input('status') === OrderStatus::Assigned->value),
                'nullable',
                'integer',
                'exists:users,id',
            ],
        ];
    }
}
