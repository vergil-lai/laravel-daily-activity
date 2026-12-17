<?php

declare(strict_types=1);

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use VergilLai\DailyActivity\DailyActivity;
use VergilLai\DailyActivity\Tests\Fixtures\Models\OtherSubject;
use VergilLai\DailyActivity\Tests\Fixtures\Models\Subject;

beforeEach(function () {
    $this->createActivityTables();
});

afterEach(function () {
    CarbonImmutable::setTestNow();
});

it('returns each matching subject once in one query across years', function () {
    $both = Subject::create();
    $middle = Subject::create();
    $last = Subject::create();
    $outside = Subject::create();
    $both->recordDailyActivity('login', '2023-12-30');
    $both->recordDailyActivity('login', '2025-01-02');
    $middle->recordDailyActivity('login', '2024-12-31');
    $last->recordDailyActivity('login', '2025-01-02');
    $outside->recordDailyActivity('login', '2023-12-29');
    $outside->recordDailyActivity('login', '2025-01-03');
    $outside->recordDailyActivity('other', '2024-06-01');
    OtherSubject::findOrFail($outside->id)->recordDailyActivity('login', '2024-06-01');

    $this->expectsDatabaseQueryCount(1);
    expect(Subject::whereActivityBetween('login', '2023-12-30', '2025-01-02')->orderBy('id')->pluck('id')->all())
        ->toBe([$both->id, $middle->id, $last->id]);
});

it('matches only the requested bits at both ends and in complete bytes', function () {
    $ids = [];
    foreach (range(1, 25) as $day) {
        $subject = Subject::create();
        $subject->recordDailyActivity('login', sprintf('2024-01-%02d', $day));
        $ids[] = $subject->id;
    }

    foreach ([[1, 1], [2, 3], [3, 6], [1, 8], [8, 9], [5, 13], [9, 24], [4, 23], [25, 25]] as [$first, $last]) {
        $start = sprintf('2024-01-%02d', $first);
        $end = sprintf('2024-01-%02d', $last);
        expect(Subject::whereActivityBetween('login', $start, $end)->orderBy('id')->pluck('id')->all())
            ->toBe(array_slice($ids, $first - 1, $last - $first + 1));
    }
});

it('ignores empty years, reserved days and padding bits', function () {
    $subject = Subject::create();
    foreach ([2022 => 0, 2023 => 7, 2024 => 3, 2025 => 7, 2026 => 7] as $year => $tail) {
        DailyActivity::create([
            'subject_type' => $subject->getMorphClass(), 'subject_id' => $subject->id,
            'action' => 'login', 'year' => $year, 'days' => str_repeat("\0", 45).chr($tail),
        ]);
    }

    expect(Subject::whereActivityBetween('login', '2022-01-01', '2026-12-31')->exists())->toBeFalse();
    $subject->recordDailyActivity('login', '2024-02-29');
    expect(Subject::whereActivityBetween('login', '2022-01-01', '2026-12-31')->exists())->toBeTrue();
});

it('uses the whole local calendar week and month including future marks', function () {
    config()->set('app.timezone', 'Asia/Shanghai');
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2025-12-31 16:30 UTC'));
    $ids = [];
    foreach (['2025-12-28', '2025-12-29', '2026-01-01', '2026-01-04', '2026-01-05', '2026-01-31', '2026-02-01'] as $date) {
        $subject = Subject::create();
        $subject->recordDailyActivity('login', $date);
        $ids[] = $subject->id;
    }

    expect(Subject::whereActivityThisWeek('login')->orderBy('id')->pluck('id')->all())->toBe(array_slice($ids, 1, 3));
    expect(Subject::whereActivityThisMonth('login')->orderBy('id')->pluck('id')->all())->toBe(array_slice($ids, 2, 4));
    $start = Carbon::parse('2025-12-31 16:00 UTC');
    expect(Subject::whereActivityBetween('login', $start, '2026-01-04')->whereKey($ids[2])->count())->toBe(1);
    expect(Subject::whereActivityBetween('login', '2025-12-31', $start)->pluck('id')->all())->toBe([$ids[2]]);
    expect($start->toDateTimeString())->toBe('2025-12-31 16:00:00');
});

it('combines scopes without leaking matches outside the subject query', function () {
    CarbonImmutable::setTestNow('2024-02-29 12:00:00');
    $both = Subject::create();
    $both->recordDailyActivity('login', '2024-02-29');
    $both->recordDailyActivity('purchase', '2024-03-03');
    Subject::create()->recordDailyActivity('login', '2024-02-29');
    Subject::create()->recordDailyActivity('purchase', '2024-03-03');

    expect(Subject::whereActivityThisMonth('login')->whereActivityThisWeek('purchase')->sole()->is($both))->toBeTrue();
});

it('rejects reversed ranges and invalid actions', function () {
    expect(fn () => Subject::whereActivityBetween('login', '2026-02-01', '2026-01-31'))
        ->toThrow(InvalidArgumentException::class);
    expect(fn () => Subject::whereActivityThisWeek('Invalid'))->toThrow(InvalidArgumentException::class);
});
