<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Attendance;
use App\Models\AttendanceRequest;

class AttendanceRequestController extends Controller
{
    /**
     * 申請一覧画面の表示
     */
    public function index(Request $request)
    {
        // デフォルトは承認待ち（１）を表示
        $status = $request->query('status', 1);
        $user = Auth::user();

        // 表示するデータの条件を取得
        $query = AttendanceRequest::with(['attendance.user'])
                    ->where('status', $status);

        // 一般ユーザーの場合は自分の申請のみという条件を追加
        if ($user->isUser()) {
            $query->whereHas('attendance', function ($q) {
                $q->where('user_id', Auth::id());
            });
        }
        // 条件をもとにデータを取得
        $requests = $query->get()
            ->map(function ($attendanceRequest) {
                $attendance = $attendanceRequest->attendance;

            return [
                'id' => $attendanceRequest->id,
                'status_label' => $attendanceRequest->status == 1 ? '承認待ち' : '承認済み',
                'user_name' => $attendance->user->name,
                'target_date' => $attendance->date->format('Y/m/d'),
                'note' => $attendanceRequest->note,
                'created_date' => $attendanceRequest->created_at->format('Y/m/d'),
            ];
        });

        return view('attendance.request', compact('status', 'requests'));
    }

    /**
     * 承認画面の表示
     */
    public function approve($attendance_correct_request_id)
    {
        // 指定された「申請レコード」をベースに取得
        $latestRequest = AttendanceRequest::with(['attendance.user', 'breakRequests'])
            ->findOrFail($attendance_correct_request_id);

        $attendance = $latestRequest->attendance;

        $displayDate = $attendance->date;
        $viewMode = 'request';
        $isPending = ($latestRequest->status == 1); // 承認待ち判定
        $canEdit = false;        // 承認画面なので編集不可
        $routeParam = $attendance->id;
        $userId = $attendance->user_id;

        // 出勤・退勤・備考データの整形
        $startTime = $latestRequest->requested_clock_in ?? $attendance->clock_in;
        $endTime   = $latestRequest->requested_clock_out ?? $attendance->clock_out;
        $note      = $latestRequest->note ?? $attendance->note ?? '';

        $viewData = [
            'clock_in'  => $startTime ? $startTime->format('H:i') : '',
            'clock_out' => $endTime ? $endTime->format('H:i') : '',
            'note'      => $note,
        ];

        // 休憩データの整形
        $displayBreaks = [];
        foreach ($latestRequest->breakRequests as $b) {
            $displayBreaks[] = [
                'start' => $b->requested_break_start ? $b->requested_break_start->format('H:i') : '',
                'end'   => $b->requested_break_end ? $b->requested_break_end->format('H:i') : '',
            ];
        }
        return view('admin.detail', compact('attendance', 'latestRequest', 'displayDate', 'viewMode', 'viewData', 'displayBreaks', 'canEdit', 'routeParam', 'isPending', 'userId'));
    }

    /**
     * 承認処理の実行
     */
    public function handleApprove($attendance_correct_request_id)
    {
        // データの取得
        $attendanceRequest = AttendanceRequest::findOrFail($attendance_correct_request_id);
        $attendance = $attendanceRequest->attendance;

        DB::transaction(function () use ($attendance, $attendanceRequest) {

            // 勤怠データを申請内容で更新
            $attendance->update([
                'clock_in'  => $attendanceRequest->requested_clock_in,
                'clock_out' => $attendanceRequest->requested_clock_out,
                'note'      => $attendanceRequest->note,
            ]);

            // 休憩データの作り直し
            $attendance->breaks()->delete();
            foreach ($attendanceRequest->breakRequests as $breakReq) {
                $attendance->breaks()->create([
                    'break_start'   => $breakReq->requested_break_start,
                    'break_end'     => $breakReq->requested_break_end,
                ]);
            }
            // 申請ステータスを「承認済み」に変更
            $attendanceRequest->update(['status' => 2]);
        });
        return redirect()->route('request.approve.handle', ['attendance_correct_request_id' => $attendance_correct_request_id]);
    }
}
