<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AttendanceCorrectionRequest extends FormRequest
{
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
            $clockIn = $this->input('new_clock_in');
            $clockOut = $this->input('new_clock_out');

            if (
                $validator->errors()->has('new_clock_in')
                || $validator->errors()->has('new_clock_out')
            ) {
                return;
            }

            $start = Carbon::createFromFormat('!H:i', $clockIn);
            $end = Carbon::createFromFormat('!H:i', $clockOut);

            if ($start->gt($end)) {
                $validator->errors()->add(
                    'new_clock_in',
                    '出勤時間もしくは退勤時間が不適切な値です'
                );
            }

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
                        '休憩時間が不適切な値です'
                    );

                    continue;
                }

                if (! $breakIn && $breakOut) {
                    $validator->errors()->add(
                        "new_break_in.$index",
                        '休憩時間が不適切な値です'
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
                        '休憩時間が不適切な値です'
                    );
                }

                if ($breakEnd->gt($end) || $breakEnd->lt($breakStart)) {
                    $validator->errors()->add(
                        "new_break_out.$index",
                        '休憩時間もしくは退勤時間が不適切な値です'
                    );
                }
            }
        });
    }
}
