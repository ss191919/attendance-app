<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AttendanceCorrectionRequest extends FormRequest
{
    private const INVALID_BREAK_TIME_MESSAGE = '休憩時間が不適切な値です';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'new_clock_in' => ['required', 'date_format:H:i'],
            'new_clock_out' => ['required', 'date_format:H:i'],
            'new_break_in' => ['nullable', 'array'],
            'new_break_in.*' => ['nullable', 'date_format:H:i'],
            'new_break_out' => ['nullable', 'array'],
            'new_break_out.*' => ['nullable', 'date_format:H:i'],
            'comment' => ['required', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'comment.required' => '備考を記入してください',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if (
                $validator->errors()->has('new_clock_in')
                || $validator->errors()->has('new_clock_out')
            ) {
                return;
            }

            $start = Carbon::createFromFormat(
                '!H:i',
                $this->input('new_clock_in')
            );

            $end = Carbon::createFromFormat(
                '!H:i',
                $this->input('new_clock_out')
            );

            $this->validateWorkingTime($validator, $start, $end);
            $this->validateBreakTimes($validator, $start, $end);
        });
    }

    private function validateWorkingTime(
        Validator $validator,
        Carbon $start,
        Carbon $end
    ): void {
        if ($start->gt($end)) {
            $validator->errors()->add(
                'new_clock_in',
                '出勤時間もしくは退勤時間が不適切な値です'
            );
        }
    }

    private function validateBreakTimes(
        Validator $validator,
        Carbon $start,
        Carbon $end
    ): void {
        $breakIns = $this->input('new_break_in', []);
        $breakOuts = $this->input('new_break_out', []);

        if (! is_array($breakIns) || ! is_array($breakOuts)) {
            return;
        }

        $indexes = array_unique(
            array_merge(array_keys($breakIns), array_keys($breakOuts))
        );

        foreach ($indexes as $index) {
            $breakIn = $breakIns[$index] ?? null;
            $breakOut = $breakOuts[$index] ?? null;

            if ($breakIn && ! $breakOut) {
                $validator->errors()->add(
                    "new_break_out.$index",
                    self::INVALID_BREAK_TIME_MESSAGE
                );

                continue;
            }

            if (! $breakIn && $breakOut) {
                $validator->errors()->add(
                    "new_break_in.$index",
                    self::INVALID_BREAK_TIME_MESSAGE
                );

                continue;
            }

            if (
                ! $breakIn || ! $breakOut
                || $validator->errors()->has("new_break_in.$index")
                || $validator->errors()->has("new_break_out.$index")
            ) {
                continue;
            }

            $breakStart = Carbon::createFromFormat('!H:i', $breakIn);
            $breakEnd = Carbon::createFromFormat('!H:i', $breakOut);

            if ($breakStart->lt($start) || $breakStart->gt($end)) {
                $validator->errors()->add(
                    "new_break_in.$index",
                    self::INVALID_BREAK_TIME_MESSAGE
                );
            }

            if ($breakEnd->gt($end) || $breakEnd->lt($breakStart)) {
                $validator->errors()->add(
                    "new_break_out.$index",
                    '休憩時間もしくは退勤時間が不適切な値です'
                );
            }
        }
    }
}
