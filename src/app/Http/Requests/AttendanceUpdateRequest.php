<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AttendanceUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    // バリデーション前に時間形式を HH:mm に統一
    protected function prepareForValidation()
    {
        $this->merge([
            'clock_in' => $this->formatTime($this->clock_in),
            'clock_out' => $this->formatTime($this->clock_out),
            'breaks' => collect($this->breaks ?? [])
                ->map(fn ($break) => [
                    'start' => $this->formatTime($break['start'] ?? null),
                    'end' => $this->formatTime($break['end'] ?? null),
                ])
                ->toArray(),
        ]);
    }

    private function formatTime($value)
    {
        if (!$value) {
            return null;
        }
        return date('H:i', strtotime($value));
    }

    /**
     * 勤怠詳細画面のバリデーションルール
     *
     * @return array
     */
    public function rules()
    {
        return [
            'clock_in' => ['required', 'date_format:H:i'],
            'clock_out' => ['required', 'date_format:H:i', 'after:clock_in'],
            'breaks' => ['array'],
            'breaks.*.start' => ['bail','nullable', 'date_format:H:i', 'after:clock_in', 'before:clock_out'],
            'breaks.*.end' => ['bail','nullable', 'date_format:H:i', 'after:breaks.*.start', 'before:clock_out'],
            'note' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages()
    {
        return [
            'clock_in.required' => '出勤時間を入力してください',
            'clock_out.required' => '退勤時間を入力してください',
            'clock_out.after'  => '出勤時間もしくは退勤時間が不適切な値です',
            'breaks.*.start.after' => '休憩時間が不適切な値です',
            'breaks.*.start.before' => '休憩時間が不適切な値です',
            'breaks.*.end.after' => '休憩時間もしくは退勤時間が不適切な値です',
            'breaks.*.end.before' => '休憩時間もしくは退勤時間が不適切な値です',
            'note.required' => '備考を記入してください',
        ];
    }
}
