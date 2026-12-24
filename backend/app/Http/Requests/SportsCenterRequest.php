<?php

namespace App\Http\Requests;

use App\Models\SportsCenter;
use Illuminate\Foundation\Http\FormRequest;

class SportsCenterRequest extends FormRequest
{
    public function authorize(): bool
    {
        $center = $this->route('sports_center');

        return $center
            ? $this->user()->can('update', $center)
            : $this->user()->can('create', SportsCenter::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
