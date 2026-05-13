<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Attendance;
use App\Models\BreakTime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 日時取得機能
     * ・勤怠打刻画面において日時情報がUIと同じ形式で出力されている
     */
    public function test_datetime_is_displayed_in_correct_format()
    {
        Carbon::setTestNow(Carbon::create(2026, 5, 13, 8, 30));

        $user = User::factory()->create();
        $response = $this->actingAs($user)
            ->get('/attendance');

        $response->assertStatus(200);
        $response->assertSee('2026年5月13日(水)');
        $response->assertSee('08:30');
    }

    /**
     * ステータス確認機能
     * ・勤務外が表示される
     */
    public function test_status_is_before_work()
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user)
            ->get('/attendance');

        $response->assertStatus(200);
        $response->assertSee('勤務外');
    }

    /**
     * ・出勤中が表示される
     */
    public function test_status_is_working()
    {
        $user = User::factory()->create();

        Attendance::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => null,
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance');
        $response->assertStatus(200);
        $response->assertSee('出勤中');
    }

    /**
     * ・休憩中が表示される
     */
    public function test_status_is_break()
    {
        $user = User::factory()->create();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => null,
        ]);

        BreakTime::create([
            'attendance_id' => $attendance->id,
            'break_start' => now(),
            'break_end' => null,
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance');
        $response->assertStatus(200);
        $response->assertSee('休憩中');
    }

    /**
     * ・退勤済が表示される
     */
    public function test_status_is_finished()
    {
        $user = User::factory()->create();

        Attendance::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance');
        $response->assertStatus(200);
        $response->assertSee('退勤済');
    }

    /**
     * 出勤機能
     * ・勤務外ユーザーで出勤処理 → 勤務中が表示
     */
    public function test_user_can_clock_in()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get('/attendance');
        $response->assertStatus(200);
        $response->assertSee('出勤');
        $response = $this->actingAs($user)
            ->post('/attendance/clock-in');

        $this->assertDatabaseHas('attendances', [
            'user_id' => $user->id,
            'date' => now()->toDateString(),
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance');
        $response->assertSee('出勤中');
    }

    /**
     * ・退勤済ユーザーでログイン → 勤怠ボタンが表示されない
     */
    public function test_finished_user_cannot_see_clock_in_button()
    {
        $user = User::factory()->create();

        Attendance::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance');
        $response->assertStatus(200);
        $response->assertSee('退勤済');
        $response->assertDontSee('出勤');
    }

    /**
     * ・出勤退勤処理後、出勤時刻が勤怠一覧画面に正確に表示される
     */
    public function test_clock_in_time_is_displayed_in_attendance_list()
    {
        $user = User::factory()->create();

        Carbon::setTestNow(Carbon::create(2026, 5, 13, 9, 0, 0));

        $this->actingAs($user)->post('/attendance/clock-in');

        $response = $this->actingAs($user)
            ->get('/attendance/list');
        $response->assertStatus(200);
        $response->assertSee('05/13');
        $response->assertSee('09:00');
    }

    /**
     * 休憩機能
     * ・勤務中ユーザーで休憩処理 → ステータスが休憩中になる
     */
    public function test_user_can_start_break()
    {
        $user = User::factory()->create();

        Attendance::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => null,
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance');

        $response->assertStatus(200);
        $response->assertSee('休憩入');

        $this->actingAs($user)->post('/attendance/break-start');

        $response = $this->actingAs($user)
            ->get('/attendance');
        $response->assertSee('休憩中');
    }

    /**
    * ・勤務中ユーザーで休憩処理 → 休憩入が何回もできる
    */
    public function test_break_button_is_displayed_again_after_break_end()
    {
        $user = User::factory()->create();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => null,
        ]);

        $this->actingAs($user)->post('/attendance/break-start');
        $this->actingAs($user)->post('/attendance/break-end');

        $response = $this->actingAs($user)
            ->get('/attendance');
        $response->assertStatus(200);
        $response->assertSee('休憩入');
    }

    /**
     * ・休憩戻り後にステータスが出勤中になる
     */
    public function test_status_changes_to_working_after_break_end()
    {
        $user = User::factory()->create();

        Attendance::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => null,
        ]);

        $this->actingAs($user)->post('/attendance/break-start');

        $response = $this->actingAs($user)
            ->get('/attendance');
        $response->assertSee('休憩戻');

        $this->actingAs($user)->post('/attendance/break-end');

        $response = $this->actingAs($user)
            ->get('/attendance');
        $response->assertSee('出勤中');
    }

    /**
     * ・勤務中ユーザーで休憩処理 → 休憩戻が何回もできる
     */
    public function test_break_return_button_is_displayed_after_second_break_start()
    {
        $user = User::factory()->create();

        Attendance::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => null,
        ]);

        $this->actingAs($user)->post('/attendance/break-start');
        $this->actingAs($user)->post('/attendance/break-end');
        $this->actingAs($user)->post('/attendance/break-start');

        $response = $this->actingAs($user)
            ->get('/attendance');
        $response->assertStatus(200);
        $response->assertSee('休憩戻');
    }

    /**
     * ・休憩処理後、休憩時刻が勤怠一覧画面に正確に表示される
     */
    public function test_break_time_is_displayed_in_attendance_list()
    {
        $user = User::factory()->create();

        Carbon::setTestNow(Carbon::create(2026, 5, 13, 9, 0, 0));

        $this->actingAs($user)->post('/attendance/clock-in');

        Carbon::setTestNow(Carbon::create(2026, 5, 13, 12, 0, 0));

        $this->actingAs($user)->post('/attendance/break-start');

        Carbon::setTestNow(Carbon::create(2026, 5, 13, 13, 0, 0));

        $this->actingAs($user)->post('/attendance/break-end');

        $response = $this->actingAs($user)
        ->withoutExceptionHandling()
            ->get('/attendance/list');
        $response->assertStatus(200);
        $response->assertSee('05/13');
        $response->assertSee('01:00');  // 休憩の合計時間
    }

    /**
     * 退勤機能
     * ・勤務中のユーザーで出勤と退勤の処理を行う → 「退勤済」が表示される
     */
    public function test_user_can_clock_out()
    {
        $user = User::factory()->create();

        Attendance::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => null,
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance');
        $response->assertStatus(200);
        $response->assertSee('退勤');

        $this->actingAs($user)->post('/attendance/clock-out');

        $response = $this->actingAs($user)
            ->get('/attendance');
        $response->assertSee('退勤済');
    }

    /**
     * ・勤務外のユーザで出勤と退勤の処理を行う → 退勤時刻が勤怠一覧画面に表示される
     */
    public function test_clock_out_time_is_displayed_in_attendance_list()
    {
        $user = User::factory()->create();

        Carbon::setTestNow(Carbon::create(2026, 5, 13, 9, 0, 0));

        $this->actingAs($user)->post('/attendance/clock-in');

        Carbon::setTestNow(Carbon::create(2026, 5, 13, 18, 0, 0));

        $this->actingAs($user)->post('/attendance/clock-out');

        $response = $this->actingAs($user)
            ->get('/attendance/list');
        $response->assertStatus(200);
        $response->assertSee('05/13');
        $response->assertSee('18:00');
    }
}
