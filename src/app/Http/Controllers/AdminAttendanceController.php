<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\Attendance;
use App\Models\AttendanceRequest;
use App\Models\BreakRequest;
use App\Http\Requests\AttendanceUpdateRequest;

class AdminAttendanceController extends Controller
{
    /**
     * 管理者_勤怠一覧画面の表示
     */
    public function adminList(Request $request)
    {
        // 表示対象の年月日を取得
        $targetDay = $request->query('day', now()->format('Y-m-d'));
        $date = Carbon::parse($targetDay);

        $prevDay = $date->copy()->subDay()->format('Y-m-d');
        $nextDay = $date->copy()->addDay()->format('Y-m-d');

        $attendanceList = [];

        // 勤怠データを取得
        $attendances = Attendance::with(['user', 'breaks', 'attendanceRequests'])
            ->whereDate('date', $targetDay)
            ->where(function ($query) {
                $query->whereNotNull('clock_in')
                    ->orWhereHas('attendanceRequests', function ($q) {
                    $q->where('status', 2);
                });
            })
            ->get();

        foreach ($attendances as $attendance) {

            // 集計済みの勤務時間・休憩時間を取得
            $workTotals = $attendance->getWorkDetails();

            $attendanceList[] = [
                'id'         => $attendance->id,
                'name'       => $attendance->user->name,
                'clock_in' => $attendance?->clock_in?->format('H:i') ?? '',
                'clock_out'  => $attendance?->clock_out?->format('H:i') ?? '',
                'break_time' => $workTotals['break_time'] ?? '',
                'total_time' => $workTotals['total_time'] ?? '',
            ];
        }
        return view('admin.list', compact('attendanceList', 'date', 'prevDay', 'nextDay'));
    }

    /**
     * 管理者_勤怠詳細画面の表示
     */
    public function adminDetail(Request $request, $id)
{
    // 日付形式（YYYY-MM-DD）かID数値かを判定
    $isDate = preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $id);

    if ($isDate) {
        // 日付指定（打刻なしの日）：hiddenからuser_idを取得
        $userId = $request->input('user_id') ?? $request->input('user_id');

        $attendance = Attendance::with(['user', 'breaks', 'attendanceRequests.breakRequests'])
            ->where('date', $id)
            ->where('user_id', $userId)
            ->first();

        // データがなければ対象ユーザーをセット
        if (!$attendance->exists) {
            $attendance = new Attendance();
            $attendance->date = $id;
            $attendance->user_id = $userId;
            $attendance->setRelation('user', User::findOrFail($userId));
        }
        } else {
            // ID指定：IDで勤怠テーブル（attendances）から直接取得する
            $attendance = Attendance::with(['user', 'breaks', 'attendanceRequests.breakRequests'])
                ->findOrFail($id);
        }

    $displayDate = $attendance->date;
    $latestRequest = $attendance->attendanceRequests->sortByDesc('created_at')->first();

    // 遷移元でモード判定
    $viewMode = str_contains(url()->previous(), 'stamp_correction_request/list') ? 'request' : 'attendance';
    $isPending = ($latestRequest?->status == 1);

    // 管理者画面からのアクセスのため、承認待ちの有無に関わらず常に編集・修正可能にする
    $canEdit = ($viewMode === 'attendance' && !$isPending);

    // route関数のエラー回避のため、IDがなければ日付を入れる
    $routeParam = $attendance->id ?? $displayDate->format('Y-m-d');

    // Bladeのhidden用
    $userId = $attendance->user_id;

    // 出勤・退勤・備考データの整形
    $startTime = ($canEdit) ? $attendance->clock_in : ($latestRequest->requested_clock_in ?? $attendance->clock_in);
    $endTime   = ($canEdit) ? $attendance->clock_out : ($latestRequest->requested_clock_out ?? $attendance->clock_out);
    $note      = ($canEdit) ? ($attendance->note ?? '') : ($latestRequest->note ?? $attendance->note ?? '');

    $viewData = [
        'clock_in'  => $startTime ? $startTime->format('H:i') : '',
        'clock_out' => $endTime ? $endTime->format('H:i') : '',
        'note' => $note,
    ];

    // 休憩データの整形
    $displayBreaks = [];
    $breaks = $attendance->breaks;
    if ($canEdit) {
        $displayCount = max(2, $breaks->count() + 1);
        for ($i = 0; $i < $displayCount; $i++) {
            $b = $breaks->get($i);
            $displayBreaks[] = [
                'start' => $b?->break_start?->format('H:i') ?? '',
                'end'   => $b?->break_end?->format('H:i') ?? '',
            ];
        }
    } else {
        foreach ($latestRequest?->breakRequests ?? [] as $b) {
            $displayBreaks[] = [
                'start' => $b->requested_break_start?->format('H:i') ?? '',
                'end'   => $b->requested_break_end?->format('H:i') ?? '',
            ];
        }
    }
    return view('admin.detail', compact('attendance', 'latestRequest', 'displayDate', 'viewMode', 'viewData', 'displayBreaks', 'canEdit', 'routeParam', 'isPending', 'userId'));
    }

    /**
     * 修正申請の承認処理
     */
    public function adminUpdate(AttendanceUpdateRequest $request, $id)
    {
        // 対象スタッフのID取得
        $targetUserId = $request->user_id;

        // IDまたは日付から対象を特定
        if (is_numeric($id)) {
            $attendance = Attendance::findOrFail($id);
        } else {
            $attendance = Attendance::firstOrCreate([
                'user_id' => $targetUserId,
                'date' => $id
            ]);
        }

        DB::transaction(function () use ($request, $attendance) {
            // 勤怠を更新
            $attendance->update([
                'clock_in'  => $request->clock_in,
                'clock_out' => $request->clock_out,
                'note'      => $request->note,
            ]);

            // 休憩の更新
            $attendance->breaks()->delete();
            if ($request->has('breaks')) {
                foreach ($request->breaks as $breakData) {
                    if (!empty($breakData['start']) && !empty($breakData['end'])) {
                        $attendance->breaks()->create([
                            'break_start' => $breakData['start'],
                            'break_end'   => $breakData['end'],
                        ]);
                    }
                }
            }

            // 修正申請の保存
            $attRequest = new AttendanceRequest();
            $attRequest->attendance_id = $attendance->id;
            $attRequest->status = 2;      // 管理者なので承認済み
            $attRequest->requested_clock_in = $request->clock_in;
            $attRequest->requested_clock_out = $request->clock_out;
            $attRequest->note = $request->note;
            $attRequest->save();

            // 休憩申請の保存
            if ($request->has('breaks')) {
                foreach ($request->breaks as $breakData) {
                    if (!empty($breakData['start']) && !empty($breakData['end'])) {
                        $breakReq = new BreakRequest();
                        $breakReq->attendance_request_id = $attRequest->id;
                        $breakReq->requested_break_start = $breakData['start'];
                        $breakReq->requested_break_end = $breakData['end'];
                        $breakReq->save();
                    }
                }
            }
        });
        return redirect()->route('admin.attendance.list');
    }
}
