<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\Attendance;
use App\Models\BreakTime;
use App\Models\User;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        // 管理者
        User::factory()->create([
            'name' => '管理者',
            'email' => 'admin@example.com',
            'password' => Hash::make('admin000'),
            'role' => User::ROLE_ADMIN,
        ]);

        // 一般ユーザー3件
        $users = User::factory()->count(3)->sequence(
            ['name' => 'テストユーザ1', 'email' => 'test1@example.com', 'password' => Hash::make('test1111')],
            ['name' => 'テストユーザ2', 'email' => 'test2@example.com', 'password' => Hash::make('test2222')],
            ['name' => 'テストユーザ3', 'email' => 'test3@example.com', 'password' => Hash::make('test3333')],
        )->create(['role' => User::ROLE_USER]);

        // 2ヶ月分のデータ作成(当日は除く)
        $users->each(function ($user) {
            for ($i = 1; $i <= 60; $i++) {
                $date = now()->subDays($i);

                // 土日は除外
                if ($date->isWeekend()) continue;

                // 勤怠データの作成
                $attendance = Attendance::factory()->create([
                    'user_id' => $user->id,
                    'date'    => $date->toDateString(),
                ]);

                // 休憩データの作成（0〜2件）
                if (rand(1, 10) <= 1) {
                    BreakTime::factory()->create([
                        'attendance_id' => $attendance->id,
                        'break_start'    => '15:30:00',
                        'break_end'      => '16:00:00',
                    ]);
                }
                $random = rand(1, 30);

                // 申請データの作成
                if ($random === 1) {
                    $attendance->attendanceRequests()->create([
                        'requested_clock_in'  => '09:30:00',
                        'requested_clock_out' => '18:30:00',
                        'status' => 1,
                        'note'   => '承認待ちデータ',
                    ]);
                } elseif ($random === 2) {
                    $attendance->attendanceRequests()->create([
                        'requested_clock_in'  => '10:00:00',
                        'requested_clock_out' => '19:00:00',
                        'status' => 2,
                        'note'   => '承認済みデータ',
                    ]);
                } elseif ($random === 3) {
                    $request = $attendance->attendanceRequests()->create([
                        'requested_clock_in'  => '08:00:00',
                        'requested_clock_out' => '19:00:00',
                        'status' => 1,
                        'note'   => '追加休憩の申請',
                    ]);
                    $request->breakRequests()->create([
                        'requested_break_start' => '15:30:00',
                        'requested_break_end'   => '16:00:00',
                    ]);
                }
            }
        });
    }
}
