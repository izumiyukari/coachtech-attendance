<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Attendance;
use Carbon\Carbon;

class StaffController extends Controller
{
    /**
     * スタッフ一覧表示
     */
    public function list()
    {
        $staffs = User::where('role', User::ROLE_USER)->get();

        return view('admin.staff_list', compact('staffs'));
    }

    /**
     * スタッフ別の勤怠一覧
     */
    public function staffList(Request $request, $id)
    {
        // IDからユーザーを特定
        $user = User::findOrFail($id);

        $month = $request->query('month', now()->format('Y-m'));
        $date = Carbon::parse($month)->startOfMonth();

        $prevMonth = $date->copy()->subMonth()->format('Y-m');
        $nextMonth = $date->copy()->addMonth()->format('Y-m');

        $daysInMonth = $date->daysInMonth;
        $dates = [];

        // 対象月の勤怠データを取得
        $attendances = Attendance::with('breaks')
            ->where('user_id', $user->id)
            ->whereMonth('date', $date->month)
            ->whereYear('date', $date->year)
            ->get()
            ->keyBy(fn($item) => $item->date->format('Y-m-d'));

        // カレンダー表示用の日別データを作成
        for ($i = 0; $i < $daysInMonth; $i++) {

            $day = $date->copy()->addDays($i);
            $dayStr = $day->format('Y-m-d');
            $attendance = $attendances->get($dayStr);

            // 集計済みの勤務時間・休憩時間を取得
            $workTotals = $attendance ? $attendance->getWorkDetails() : null;
            $validDetailId = ($attendance && is_numeric($attendance->id)) ? $attendance->id : $dayStr;

            $dates[] = [
                'date'       => $day,
                'data'       => $attendance,
                'user_id'    => $user->id,
                'clock_in'   => $attendance?->clock_in?->format('H:i') ?? '',
                'clock_out'  => $attendance?->clock_out?->format('H:i') ?? '',
                'break_time' => $workTotals['break_time'] ?? '',
                'total_time' => $workTotals['total_time'] ?? '',
                'detail_id'  => $validDetailId,
            ];
        }
        return view('admin.staff_attendance_list', compact('user', 'dates', 'date', 'prevMonth', 'nextMonth'));
    }

    /**
     * CSVエクスポート
     */
    public function exportCsv(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $month = $request->query('month', now()->format('Y-m'));
        $date = Carbon::parse($month)->startOfMonth();

        $attendances = Attendance::with('breaks')
            ->where('user_id', $user->id)
            ->whereMonth('date', $date->month)
            ->whereYear('date', $date->year)
            ->get()
            ->keyBy(fn($item) => $item->date->format('Y-m-d'));

        //ヘッダー情報作成
        $filename = "{$user->name}_{$month}_勤怠.csv";
        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename={$filename}",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        // ストリーム出力（逐次書き込み）
        $callback = function () use ($date, $attendances) {
            $file = fopen('php://output', 'w');

            // Excelでの文字化け防止のためBOM（UTF-8）を付与
            fputs($file, "\xEF\xBB\xBF");

            // CSVヘッダー行
            fputcsv($file, ['日付', '出勤', '退勤', '休憩', '合計']);

            // 1日から月末日までループして1行ずつ出力
            for ($i = 0; $i < $date->daysInMonth; $i++) {
                $day = $date->copy()->addDays($i);
                $dayStr = $day->format('Y-m-d');
                $attendance = $attendances->get($dayStr);

                // 集計済みの勤務時間・休憩時間を取得
                $workTotals = $attendance ? $attendance->getWorkDetails() : null;

                fputcsv($file, [
                    $day->format('m/d'),
                    $attendance && $attendance->clock_in ? $attendance->clock_in->format('H:i') : '',
                    $attendance && $attendance->clock_out ? $attendance->clock_out->format('H:i') : '',
                    $workTotals['break_time'] ?? '',
                    $workTotals['total_time'] ?? ''
                ]);
            }
            fclose($file);
        };
        return response()->stream($callback, 200, $headers);
    }
}
