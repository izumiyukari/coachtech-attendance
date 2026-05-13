<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Models\Attendance;
use App\Models\AttendanceRequest;
use App\Http\Requests\AttendanceUpdateRequest;

class AttendanceController extends Controller
{
    /**
     * 打刻画面の表示
     */
    public function index()
    {
        // 今日の出勤データを取得
        $attendance = Attendance::where('user_id', Auth::id())
            ->whereDate('date', Carbon::today())
            ->first();

        // 休憩中か判定
        $isResting = false;
        if ($attendance) {
            $isResting =  $attendance->breaks()
                ->whereNull('break_end')
                ->exists();
        }
        return view('attendance.index', compact('attendance', 'isResting'));
    }

    /**
     * 出勤打刻
     */
    public function clockIn()
    {
        // 今日付のデータがないかチェック
        $exists = Attendance::where('user_id', Auth::id())
            ->whereDate('date', Carbon::today())
            ->exists();

        if (!$exists) {
            Attendance::create([
                'user_id' => Auth::id(),
                'date' => Carbon::today(),
                'clock_in' => Carbon::now(),
            ]);
        }
        return redirect()->back();
    }

    /**
     * 退勤打刻
     */
    public function clockOut()
    {
        $attendance = Attendance::where('user_id', Auth::id())
            ->whereDate('date', Carbon::today())
            ->whereNull('clock_out')
            ->first();

        if ($attendance) {
            $attendance->update([
                'clock_out' => Carbon::now(),
            ]);
        }
        return redirect()->back();
    }

    /**
     * 休憩開始
     */
    public function breakStart()
    {
        $attendance = Attendance::where('user_id', Auth::id())
            ->whereDate('date', Carbon::today())
            ->whereNull('clock_out')
            ->first();

        if ($attendance) {
            $attendance->breaks()->create([
                'break_start' => Carbon::now(),
            ]);
        }
        return redirect()->back();
    }

    /**
     * 休憩終了
     */
    public function breakEnd()
    {
        $attendance = Attendance::where('user_id', Auth::id())
            ->whereDate('date', Carbon::today())
            ->whereNull('clock_out')
            ->first();

        if ($attendance) {
            $break = $attendance->breaks()
                ->whereNull('break_end')
                ->latest()
                ->first();

            if ($break) {
                $break->update([
                    'break_end' => Carbon::now(),
                ]);
            }
        }
        return redirect()->back();
    }

    /**
     * 勤怠一覧画面の表示
     */
    public function list(Request $request)
    {
        // 表示対象の年月を取得
        $month = $request->query('month', now()->format('Y-m'));
        $date = Carbon::parse($month)->startOfMonth();

        $prevMonth = $date->copy()->subMonth()->format('Y-m');
        $nextMonth = $date->copy()->addMonth()->format('Y-m');

        $daysInMonth = $date->daysInMonth;
        $dates = [];

        // 勤怠データを取得
        $attendances = Attendance::with('breaks')
            ->where('user_id', Auth::id())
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

            $dates[] = [
                'date'       => $day,
                'data'       => $attendance,
                'clock_in'   => $attendance?->clock_in?->format('H:i') ?? '',
                'clock_out'  => $attendance?->clock_out?->format('H:i') ?? '',
                'break_time' => $workTotals['break_time'] ?? '',
                'total_time' => $workTotals['total_time'] ?? '',
                'detail_id'  => $attendance?->id ?? $dayStr,
            ];
        }
        return view('attendance.list', compact('date', 'dates', 'prevMonth', 'nextMonth'));
    }

    /**
     * 勤怠詳細画面の表示
     */
    public function detail($id)
    {
        // 日付形式（YYYY-MM-DD）かID数値かを判定
        $isDate = preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $id);

        if ($isDate) {
            // 日付指定：既存データを取得
            $attendance = Attendance::with(['breaks', 'attendanceRequests.breakRequests'])
                ->firstOrNew(['date' => $id, 'user_id' => Auth::id()]);

            // データがなければ新規作成
            if (!$attendance->exists) {
                $attendance->user = Auth::user();
            }
        } else {
            // ID指定：申請IDとして検索
            $attendanceRequest = AttendanceRequest::find($id);

            if ($attendanceRequest) {
                // 申請IDだった場合
                $attendance = Attendance::with(['breaks', 'attendanceRequests.breakRequests'])
                    ->find($attendanceRequest->attendance_id);
            } else {
                // 申請IDで見つからない場合は、勤怠IDとして検索
                $attendance = Attendance::with(['breaks', 'attendanceRequests.breakRequests'])
                    ->find($id);
            }
        }
        $displayDate = $attendance->date;

        // 申請テーブルのIDの場合は、その申請データを取得
        if (isset($attendanceRequest) && $attendanceRequest) {
            $latestRequest = $attendanceRequest;
        } else {
            // 勤怠IDの場合は、最新の状態を取得
            $latestRequest = $attendance->attendanceRequests->sortByDesc('created_at')->first();
        }

        // 遷移元の画面情報取得
        $viewMode = str_contains(url()->previous(), 'stamp_correction_request/list') ? 'request' : 'attendance';
        $isPending = ($latestRequest?->status == 1);  // 承認待ち
        $canEdit = ($viewMode === 'attendance' && !$isPending);
        $routeParam = $attendance->id ?? $displayDate->format('Y-m-d');

        // 出勤・退勤・備考データの整形
        $startTime = ($canEdit) ? $attendance->clock_in : ($latestRequest->requested_clock_in ?? $attendance->clock_in);
        $endTime   = ($canEdit) ? $attendance->clock_out : ($latestRequest->requested_clock_out ?? $attendance->clock_out);
        $note      = ($canEdit) ? ($attendance->note ?? '') : ($latestRequest->note ?? $attendance->note ?? '');

        $viewData = [
            'clock_in'   => $startTime ? $startTime->format('H:i') : '',
            'clock_out'  => $endTime ? $endTime->format('H:i') : '',
            'note'       => $note,
        ];

        // 休憩データの整形
        $displayBreaks = [];
        $breaks = $attendance->breaks;
        if ($canEdit) {
            // 編集モード：既存の休憩 + 入力用1枠（最低2枠表示）
            $displayCount = max(2, $breaks->count() + 1);
            for ($i = 0; $i < $displayCount; $i++) {
                $b = $breaks->get($i);
                $displayBreaks[] = [
                    'start' => $b?->break_start?->format('H:i') ?? '',
                    'end'   => $b?->break_end?->format('H:i') ?? '',
                ];
            }
        } else {
            // 閲覧モード：申請された休憩のみ
            foreach ($latestRequest?->breakRequests ?? [] as $b) {
                $displayBreaks[] = [
                    'start' => $b->requested_break_start?->format('H:i') ?? '',
                    'end'   => $b->requested_break_end?->format('H:i') ?? '',
                ];
            }
        }
        return view('attendance.detail', compact('attendance', 'latestRequest', 'displayDate', 'viewMode', 'viewData', 'displayBreaks', 'canEdit', 'routeParam', 'isPending'));
    }

    /**
     * 勤怠詳細画面_更新処理
     */
    public function update(AttendanceUpdateRequest $request, $id)
    {
        $validated = $request->validated();
        $isDate = preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $id);

        return DB::transaction(function () use ($id, $isDate, $validated) {

            if ($isDate) {
                // 日付の場合、その日のレコードを取得または作成
                $attendance = Attendance::firstOrCreate([
                    'user_id' => Auth::id(),
                    'date'    => $id,
                ]);
            } else {
                // ID指定の場合、勤怠IDとして取得
                $attendance = Attendance::findOrFail($id);
            }

            // 修正申請の保存
            $attendanceRequest = $attendance->attendanceRequests()->create([
                'status'               => 1,
                'requested_clock_in'   => $validated['clock_in'],
                'requested_clock_out'  => $validated['clock_out'],
                'note'                 => $validated['note'],
            ]);

            // 休憩申請の保存
            if (!empty($validated['breaks'])) {
                foreach ($validated['breaks'] as $breakData) {

                    // 両方の時間が入っている場合のみ保存
                    if (!empty($breakData['start']) && !empty($breakData['end'])) {
                        $attendanceRequest->breakRequests()->create([
                            'requested_break_start' => $breakData['start'],
                            'requested_break_end'   => $breakData['end'],
                        ]);
                    }
                }
            }
            return redirect()->route('attendance.list');
        });
    }
}



