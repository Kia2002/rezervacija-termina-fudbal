<?php

namespace App\Http\Requests;

use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ReservationRequest extends FormRequest
{
    private const OPENING_HOUR = 8;

    private const CLOSING_HOUR = 24;

    public function authorize(): bool
    {
        return $this->user()->can('create', Reservation::class);
    }

    public function rules(): array
    {
        return [
            'starts_at' => ['required', 'date_format:Y-m-d H:i', 'after:now'],
            'hours' => ['required', 'integer', 'between:1,3'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $start = $this->startsAt();

                if ($start->minute !== 0) {
                    $validator->errors()->add('starts_at', 'Termin mora početi na pun sat.');
                }

                if ($start->hour < self::OPENING_HOUR || $start->hour + $this->integer('hours') > self::CLOSING_HOUR) {
                    $validator->errors()->add('starts_at', 'Termin mora biti između 08:00 i 24:00.');
                }
            },
        ];
    }

    public function startsAt(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d H:i', $this->input('starts_at'));
    }

    public function endsAt(): CarbonImmutable
    {
        return $this->startsAt()->addHours($this->integer('hours'));
    }
}
