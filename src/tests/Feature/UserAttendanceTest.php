<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Attendance;
use App\Models\AttendanceRequest;
use App\Models\BreakTime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;

class UserAttendanceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 勤怠一覧情報取得機能（一般ユーザー）
     * ・自分の勤怠情報が一覧画面に表示される
     */
    public function test_user_attendance_list_is_displayed()
    {
        $user = User::factory()->create();

        Attendance::create([
            'user_id' => $user->id,
            'date' => '2026-05-13',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($user)->get('/attendance/list');

        $response->assertStatus(200);
        $response->assertSee('05/13');
        $response->assertSee('09:00');
        $response->assertSee('18:00');
    }

    /**
     * ・勤怠一覧画面に現在の月が表示される
     */
    public function test_current_month_is_displayed()
    {
        Carbon::setTestNow(Carbon::create(2026, 5, 13));

        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/attendance/list');
        $response->assertStatus(200);
        $response->assertSee('2026/05');
    }

    /**
     * ・前月ボタン押下で前月情報が表示される
     */
    public function test_previous_month_attendance_is_displayed()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get('/attendance/list?month=2026-04');
        $response->assertStatus(200);
        $response->assertSee('2026/04');
    }

    /**
     * ・翌月ボタン押下で翌月情報が表示される
     */
    public function test_next_month_attendance_is_displayed()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get('/attendance/list?month=2026-06');
        $response->assertStatus(200);
        $response->assertSee('2026/06');
    }

    /**
     * ・詳細ボタン押下で勤怠詳細画面へ遷移する
     */
    public function test_user_can_access_attendance_detail()
    {
        $user = User::factory()->create();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => '2026-05-13',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($user)
            ->get("/attendance/detail/{$attendance->id}");
        $response->assertStatus(200);
    }


    /**
     * 勤怠詳細情報取得機能（一般ユーザー）
     * ・勤怠詳細画面にログインユーザー名が表示される
     */
    public function test_user_name_is_displayed_on_attendance_detail()
    {
        $user = User::factory()->create([
            'name' => '山田太郎',
        ]);

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => '2026-05-13',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($user)
            ->get("/attendance/detail/{$attendance->id}");
        $response->assertStatus(200);
        $response->assertSee('山田太郎');
    }

    /**
     * ・勤怠詳細画面に選択した日付が表示される
     */
    public function test_selected_date_is_displayed_on_attendance_detail()
    {
        $user = User::factory()->create();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => '2026-05-13',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($user)
            ->get("/attendance/detail/{$attendance->id}");
        $response->assertStatus(200);
        $response->assertSee('2026年');
        $response->assertSee('5月13日');
    }

    /**
     * ・勤怠詳細画面に出勤・退勤時刻が表示される
     */
    public function test_clock_in_and_clock_out_times_are_displayed()
    {
        $user = User::factory()->create();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => '2026-05-13',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($user)
            ->get("/attendance/detail/{$attendance->id}");
        $response->assertStatus(200);
        $response->assertSee('09:00');
        $response->assertSee('18:00');
    }

    /**
     * ・勤怠詳細画面に休憩時間が表示される
     */
    public function test_break_time_is_displayed_on_attendance_detail()
    {
        $user = User::factory()->create();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => '2026-05-13',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        BreakTime::create([
            'attendance_id' => $attendance->id,
            'break_start' => '2026-05-13 12:00:00',
            'break_end' => '2026-05-13 13:00:00',
        ]);

        $response = $this->actingAs($user)
            ->get("/attendance/detail/{$attendance->id}");
        $response->assertStatus(200);
        $response->assertSee('12:00');
        $response->assertSee('13:00');
    }

    /**
     * 勤怠詳細情報修正機能（一般ユーザー）
     * ・出勤時間が退勤時間より後の場合バリデーションエラー
     */
    public function test_clock_in_time_cannot_be_after_clock_out_time()
    {
        $user = User::factory()->create();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => '2026-05-13',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($user)
            ->patch("/attendance/detail/{$attendance->id}", [
                'clock_in' => '19:00',
                'clock_out' => '18:00',
                'note' => '修正理由',
            ]);

        $response->assertSessionHasErrors([
            'clock_out' => '出勤時間もしくは退勤時間が不適切な値です',
        ]);
    }

    /**
     * ・休憩開始時間が退勤時間より後の場合バリデーションエラー
     */
    public function test_break_start_cannot_be_after_clock_out_time()
    {
        $user = User::factory()->create();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => '2026-05-13',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $break = BreakTime::create([
            'attendance_id' => $attendance->id,
            'break_start' => '2026-05-13 12:00:00',
            'break_end' => '2026-05-13 13:00:00',
        ]);

        $response = $this->actingAs($user)
            ->patch("/attendance/detail/{$attendance->id}", [
                'clock_in' => '09:00',
                'clock_out' => '18:00',
                'note' => '修正理由',
                'breaks' => [
                    [
                        'start' => '19:00',
                        'end' => '20:00',
                    ]
                ],
            ]);

        $response->assertSessionHasErrors([
            'breaks.0.start' => '休憩時間が不適切な値です',
        ]);
    }

    /**
     * ・休憩終了時間が退勤時間より後の場合バリデーションエラー
     */
    public function test_break_end_cannot_be_after_clock_out_time()
    {
        $user = User::factory()->create();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => '2026-05-13',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        BreakTime::create([
            'attendance_id' => $attendance->id,
            'break_start' => '2026-05-13 12:00:00',
            'break_end' => '2026-05-13 13:00:00',
        ]);

        $response = $this->actingAs($user)
            ->patch("/attendance/detail/{$attendance->id}", [
                'clock_in' => '09:00',
                'clock_out' => '18:00',
                'note' => '修正理由',
                'breaks' => [
                    [
                        'start' => '12:00',
                        'end' => '19:00',
                    ]
                ],
            ]);

        $response->assertSessionHasErrors([
            'breaks.0.end' => '休憩時間もしくは退勤時間が不適切な値です',
        ]);
    }

    /**
     * ・備考未入力の場合バリデーションエラー
     */
    public function test_note_is_required()
    {
        $user = User::factory()->create();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => '2026-05-13',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($user)
            ->patch("/attendance/detail/{$attendance->id}", [
                'clock_in' => '09:00',
                'clock_out' => '18:00',
                'note' => '',
            ]);

        $response->assertSessionHasErrors([
            'note' => '備考を記入してください',
        ]);
    }

    /**
     * ・修正申請が管理者画面と申請一覧画面に表示される
     */
    public function test_correction_request_is_displayed_for_admin()
    {
        $user = User::factory()->create();
        $admin = User::factory()->create([
            'role' => 1,
        ]);

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => '2026-05-13',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $this->actingAs($user)
            ->patch("/attendance/detail/{$attendance->id}", [
                'clock_in' => '10:00',
                'clock_out' => '19:00',
                'note' => '電車遅延',
            ]);

        $attendanceRequest = AttendanceRequest::latest()->first();

        $response = $this->actingAs($admin)
            ->get("/stamp_correction_request/approve/{$attendanceRequest->id}");
        $response->assertStatus(200);

        $response = $this->actingAs($admin)
            ->get('/stamp_correction_request/list');
        $response->assertStatus(200);
        $response->assertSee('電車遅延');
    }

    /**
     * ・承認待ち一覧に自分の申請が表示される
     */
    public function test_pending_requests_are_displayed()
    {
        $user = User::factory()->create();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => '2026-05-13',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $this->actingAs($user)
            ->patch("/attendance/detail/{$attendance->id}", [
                'clock_in' => '10:00',
                'clock_out' => '19:00',
                'note' => '修正申請テスト',
            ]);

        $response = $this->actingAs($user)
            ->get('/stamp_correction_request/list');

        $response->assertStatus(200);
        $response->assertSee('修正申請テスト');
        $response->assertSee('承認待ち');
    }

    /**
     * ・承認済み一覧に承認済み申請が表示される
     */
    public function test_approved_requests_are_displayed()
    {
        $user = User::factory()->create();
        $admin = User::factory()->create([
            'role' => 1,
        ]);

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => '2026-05-13',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $this->actingAs($user)
            ->patch("/attendance/detail/{$attendance->id}", [
                'clock_in' => '10:00',
                'clock_out' => '19:00',
                'note' => '承認テスト',
            ]);

        $this->actingAs($admin)
            ->post('/stamp_correction_request/approve/1');

        $response = $this->actingAs($user)
            ->get('/stamp_correction_request/list');

        $response->assertStatus(200);
        $response->assertSee('承認済み');
        $response->assertSee('承認テスト');
    }

    /**
     * ・詳細ボタン押下で勤怠詳細画面へ遷移する
     */
    public function test_user_can_access_request_detail()
    {
        $user = User::factory()->create();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => '2026-05-13',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $this->actingAs($user)
            ->patch("/attendance/detail/{$attendance->id}", [
                'clock_in' => '10:00',
                'clock_out' => '19:00',
                'note' => '詳細画面確認',
            ]);

        $response = $this->actingAs($user)
            ->get("/attendance/detail/{$attendance->id}");
        $response->assertStatus(200);
    }
}
