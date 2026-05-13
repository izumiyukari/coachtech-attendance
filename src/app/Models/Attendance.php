<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'date',
        'clock_in',
        'clock_out',
    ];

    protected $casts = [
        'date' => 'date',
        'clock_in' => 'datetime',
        'clock_out' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function breaks(): HasMany
    {
        return $this->hasMany(BreakTime::class);
    }

    public function attendanceRequests(): HasMany
    {
        return $this->hasMany(AttendanceRequest::class);
    }

    /**
     * 勤務時間の集計を取得する
     */
    public function getWorkDetails(): array
    {
        $breakTotal = 0;
        $totalTime = '';

        // 休憩時間の計算
        foreach ($this->breaks as $break) {
            if ($break->break_start && $break->break_end) {
                $breakTotal += $break->break_end->diffInMinutes($break->break_start);
            }
        }

        // 実労働時間の計算
        if ($this->clock_in && $this->clock_out) {
            $workTime = $this->clock_out->diffInMinutes($this->clock_in);

            // 勤務時間から休憩合計を引く('H:i'形式の文字列に変換)
            $totalTime = gmdate('H:i', max(0, $workTime - $breakTotal) * 60);
        }

        return [
            'break_time' => $breakTotal ? gmdate('H:i', $breakTotal * 60) : '',
            'total_time' => $totalTime,
        ];
    }
}
