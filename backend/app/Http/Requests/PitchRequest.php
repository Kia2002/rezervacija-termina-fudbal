<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PitchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('pitch') ?? $this->route('sports_center'));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'players_per_team' => ['required', 'integer', 'between:3,11'],
            'is_indoor' => ['required', 'boolean'],
            'price_per_hour' => ['required', 'numeric', 'between:0,100000'],
        ];
    }
}
