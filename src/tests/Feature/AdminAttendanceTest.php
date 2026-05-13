<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Attendance;
use App\Models\AttendanceRequest;
use App\Models\BreakTime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;

class AdminAttendanceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 勤怠一覧情報取得機能（管理者）
     * ・その日の全ユーザーの勤怠情報を確認できる
     */
    public function test_admin_can_view_all_users_attendance()
    {
        $admin = User::factory()->create([
            'role' => 1,
        ]);
        $user1 = User::factory()->create([
            'name' => '山田太郎',
        ]);
        $user2 = User::factory()->create([
            'name' => '佐藤花子',
        ]);

        Attendance::create([
            'user_id' => $user1->id,
            'date' => '2026-05-13',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        Attendance::create([
            'user_id' => $user2->id,
            'date' => '2026-05-13',
            'clock_in' => '10:00:00',
            'clock_out' => '19:00:00',
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/list');
        $response->assertStatus(200);
        $response->assertSee('山田太郎');
        $response->assertSee('佐藤花子');
        $response->assertSee('09:00');
        $response->assertSee('18:00');
        $response->assertSee('10:00');
        $response->assertSee('19:00');
    }

    /**
     * ・勤怠一覧画面に当日日付が表示される
     */
    public function test_today_date_is_displayed_on_admin_attendance_list()
    {
        Carbon::setTestNow(Carbon::create(2026, 5, 13));

        $admin = User::factory()->create([
            'role' => 1,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/list');
        $response->assertStatus(200);
        $response->assertSee('2026/05/13');
    }

    /**
     * ・前日ボタン押下で前日の勤怠情報が表示される
     */
    public function test_previous_day_attendance_is_displayed()
    {
        $admin = User::factory()->create([
            'role' => 1,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/list?day=2026-05-12');
        $response->assertStatus(200);
        $response->assertSee('2026/05/12');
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
     * ・翌日ボタン押下で翌日の勤怠情報が表示される
     */
    public function test_next_day_attendance_is_displayed()
    {
        $admin = User::factory()->create([
            'role' => 1,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/list?day=2026-05-14');
        $response->assertStatus(200);
        $response->assertSee('2026/05/14');
    }

    /**
     * 勤怠詳細情報取得・修正機能（管理者）
     * ・管理者は選択した勤怠詳細情報を確認できる
     */
    public function test_admin_can_view_attendance_detail()
    {
        $admin = User::factory()->create([
            'role' => 1,
        ]);
        $user = User::factory()->create([
            'name' => '山田太郎',
        ]);

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => '2026-05-13',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($admin)
            ->get("/admin/attendance/{$attendance->id}");
        $response->assertStatus(200);
        $response->assertSee('山田太郎');
        $response->assertSee('09:00');
        $response->assertSee('18:00');
    }

    /**
     * ・出勤時間が退勤時間より後の場合バリデーションエラー
     */
    public function test_admin_clock_in_cannot_be_after_clock_out()
    {
        $admin = User::factory()->create([
            'role' => 1,
        ]);
        $user = User::factory()->create();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => '2026-05-13',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($admin)
            ->patch("/admin/attendance/{$attendance->id}", [
                'clock_in' => '19:00',
                'clock_out' => '18:00',
                'note' => '管理者修正',
            ]);

        $response->assertSessionHasErrors([
            'clock_out' => '出勤時間もしくは退勤時間が不適切な値です',
        ]);
    }

    /**
     * ・休憩開始時間が退勤時間より後の場合バリデーションエラー
     */
    public function test_admin_break_start_cannot_be_after_clock_out()
    {
        $admin = User::factory()->create([
            'role' => 1,
        ]);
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

        $response = $this->actingAs($admin)
            ->patch("/admin/attendance/{$attendance->id}", [
                'clock_in' => '09:00',
                'clock_out' => '18:00',
                'note' => '管理者修正',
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
    public function test_admin_break_end_cannot_be_after_clock_out()
    {
        $admin = User::factory()->create([
            'role' => 1,
        ]);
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

        $response = $this->actingAs($admin)
            ->patch("/admin/attendance/{$attendance->id}", [
                'clock_in' => '09:00',
                'clock_out' => '18:00',
                'note' => '管理者修正',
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
    public function test_admin_note_is_required()
    {
        $admin = User::factory()->create([
            'role' => 1,
        ]);
        $user = User::factory()->create();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => '2026-05-13',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($admin)
            ->patch("/admin/attendance/{$attendance->id}", [
                'clock_in' => '09:00',
                'clock_out' => '18:00',
                'note' => '',
            ]);

        $response->assertSessionHasErrors([
            'note' => '備考を記入してください',
        ]);
    }

    /**
     * ユーザー情報取得機能（管理者）
     * ・管理者はスタッフ一覧で一般ユーザー情報を確認できる
     */
    public function test_admin_can_view_staff_list()
    {
        $admin = User::factory()->create([
            'role' => 1,
        ]);
        $user1 = User::factory()->create([
            'name' => '山田太郎',
            'email' => 'yamada@example.com',
            'role' => 0,
        ]);
        $user2 = User::factory()->create([
            'name' => '佐藤花子',
            'email' => 'sato@example.com',
            'role' => 0,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/staff/list');
        $response->assertStatus(200);
        $response->assertSee('山田太郎');
        $response->assertSee('yamada@example.com');
        $response->assertSee('佐藤花子');
        $response->assertSee('sato@example.com');
    }

    /**
     * ・管理者はスタッフ別勤怠一覧を確認できる
     */
    public function test_admin_can_view_staff_attendance()
    {
        $admin = User::factory()->create([
            'role' => 1,
        ]);
        $user = User::factory()->create([
            'name' => '山田太郎',
        ]);

        Attendance::create([
            'user_id' => $user->id,
            'date' => '2026-05-13',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($admin)
            ->get("/admin/attendance/staff/{$user->id}");

        $response->assertStatus(200);
        $response->assertSee('山田太郎');
        $response->assertSee('09:00');
        $response->assertSee('18:00');
    }

    /**
     * ・前月ボタン押下で前月情報が表示される
     */
    public function test_admin_can_view_previous_month_staff_attendance()
    {
        $admin = User::factory()->create([
            'role' => 1,
        ]);
        $user = User::factory()->create();

        $response = $this->actingAs($admin)
            ->get("/admin/attendance/staff/{$user->id}?month=2026-04");

        $response->assertStatus(200);
        $response->assertSee('2026/04');
    }

    /**
     * ・翌月ボタン押下で翌月情報が表示される
     */
    public function test_admin_can_view_next_month_staff_attendance()
    {
        $admin = User::factory()->create([
            'role' => 1,
        ]);
        $user = User::factory()->create();

        $response = $this->actingAs($admin)
            ->get("/admin/attendance/staff/{$user->id}?month=2026-06");

        $response->assertStatus(200);
        $response->assertSee('2026/06');
    }

    /**
     * ・詳細ボタン押下で勤怠詳細画面へ遷移する
     */
    public function test_admin_can_access_staff_attendance_detail()
    {
        $admin = User::factory()->create([
            'role' => 1,
        ]);
        $user = User::factory()->create();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => '2026-05-13',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($admin)
            ->get("/admin/attendance/{$attendance->id}");
        $response->assertStatus(200);
    }

    /**
     * 勤怠情報修正機能（管理者）
     * ・承認待ち一覧に全ユーザーの承認待ち申請が表示される
     */
    public function test_pending_correction_requests_are_displayed()
    {
        $admin = User::factory()->create([
            'role' => 1,
        ]);
        $user = User::factory()->create([
            'name' => '山田太郎',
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
                'breaks' => [],
                'note' => '電車遅延',
            ]);

        $response = $this->actingAs($admin)
            ->get('/stamp_correction_request/list?status=1');

        $response->assertStatus(200);
        $response->assertSee('山田太郎');
        $response->assertSee('電車遅延');
        $response->assertSee('承認待ち');
    }

    /**
     * ・承認済み一覧に全ユーザーの承認済み申請が表示される
     */
    public function test_approved_correction_requests_are_displayed()
    {
        $admin = User::factory()->create([
            'role' => 1,
        ]);
        $user = User::factory()->create([
            'name' => '山田太郎',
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
                'breaks' => [],
                'note' => '承認テスト',
            ]);

        $attendanceRequest = AttendanceRequest::latest()->first();

        $this->actingAs($admin)
            ->post(route('request.approve.handle', ['attendance_correct_request_id' => $attendanceRequest->id]));

        $response = $this->actingAs($admin)
            ->get('/stamp_correction_request/list?status=2');

        $response->assertStatus(200);
        $response->assertSee('山田太郎');
        $response->assertSee('承認済み');
        $response->assertSee('承認テスト');
    }

    /**
     * ・修正申請詳細画面に申請内容が表示される
     */
    public function test_admin_can_view_correction_request_detail()
    {
        $admin = User::factory()->create([
            'role' => 1,
        ]);
        $user = User::factory()->create([
            'name' => '山田太郎',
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
                'breaks' => [],
                'note' => '修正内容確認',
            ]);

        $attendanceRequest = AttendanceRequest::latest()->first();

        $response = $this->actingAs($admin)
            ->get(route('request.approve', ['attendance_correct_request_id' => $attendanceRequest->id]));

        $response->assertStatus(200);
        $response->assertSee('山田太郎');
        $response->assertSee('10:00');
        $response->assertSee('19:00');
        $response->assertSee('修正内容確認');
    }

    /**
     * ・管理者が修正申請を承認すると勤怠情報が更新される
     */
    public function test_admin_can_approve_correction_request()
    {
        $admin = User::factory()->create([
            'role' => 1,
        ]);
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
                'breaks' => [],
                'note' => '承認確認',
            ]);

        $attendanceRequest = AttendanceRequest::latest()->first();

        $this->actingAs($admin)
            ->post(route('request.approve.handle', ['attendance_correct_request_id' => $attendanceRequest->id]));

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'clock_in' => '10:00:00',
            'clock_out' => '19:00:00',
        ]);
    }
}
