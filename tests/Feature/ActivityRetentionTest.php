<?php

declare(strict_types=1);

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Schema;
use VergilLai\DailyActivity\Tests\Fixtures\Models\CustomDailyActivity;
use VergilLai\DailyActivity\Tests\Fixtures\Models\OtherSubject;
use VergilLai\DailyActivity\Tests\Fixtures\Models\Subject;

beforeEach(function () {
    $this->createActivityTables();
});

it('requires every distinct date across bytes and years in a single query', function () {
    $dates = ['2024-01-01', '2024-01-02', '2024-01-08', '2024-01-09', '2024-12-31', '2025-01-01'];
    $all = Subject::create();
    foreach ($dates as $date) {
        $all->recordDailyActivity('login', $date);
        $partial = Subject::create();
        foreach (array_diff($dates, [$date]) as $other) {
            $partial->recordDailyActivity('login', $other);
        }
        $partial->recordDailyActivity('purchase', $date);
        OtherSubject::findOrFail($partial->id)->recordDailyActivity('login', $date);
    }

    $this->expectsDatabaseQueryCount(1);
    expect(Subject::whereActivityOnAll('login', ['2025-01-01', ...$dates])->orderBy('id')->pluck('id')->all())
        ->toBe([$all->id]);
});

it('counts exact calendar offsets in one query and retains the full starting cohort', function () {
    $first = Subject::create();
    $second = Subject::create();
    $third = Subject::create();
    foreach ([$first, $second, $third] as $subject) {
        $subject->recordDailyActivity('login', '2023-12-30');
    }
    $first->recordDailyActivity('login', '2023-12-31');
    $first->recordDailyActivity('login', '2024-01-01');
    $first->recordDailyActivity('login', '2024-02-29');
    $second->recordDailyActivity('login', '2024-01-01');
    $second->recordDailyActivity('login', '2025-01-01');
    $third->recordDailyActivity('purchase', '2024-01-01');
    OtherSubject::findOrFail($third->id)->recordDailyActivity('login', '2024-01-01');
    Subject::create()->recordDailyActivity('login', '2024-01-01');

    $this->expectsDatabaseQueryCount(1);
    expect(Subject::activityRetention('login', '2023-12-30', days: [1, 2, 7, 61, 368, 2]))->toBe([
        1 => ['total' => 3, 'retained' => 1, 'rate' => 33.33],
        2 => ['total' => 3, 'retained' => 2, 'rate' => 66.67],
        7 => ['total' => 3, 'retained' => 0, 'rate' => 0.0],
        61 => ['total' => 3, 'retained' => 1, 'rate' => 33.33],
        368 => ['total' => 3, 'retained' => 1, 'rate' => 33.33],
    ]);
});

it('respects the subject query and ignores deleted subjects', function () {
    $a = Subject::create();
    $b = Subject::create();
    $deleted = Subject::create();
    foreach ([$a, $b, $deleted] as $subject) {
        $subject->recordDailyActivity('login', '2026-05-30');
    }
    $a->recordDailyActivity('login', '2026-05-31');
    $deleted->delete();

    expect(Subject::activityRetention('login', '2026-05-30', days: 1))
        ->toBe(['total' => 2, 'retained' => 1, 'rate' => 50.0]);
    expect(Subject::whereKey($a)->activityRetention('login', '2026-05-30'))
        ->toBe(['total' => 1, 'retained' => 1, 'rate' => 100.0]);
    expect(Subject::whereKey($a)->orWhere('id', $b->id)->activityRetention('login', '2026-05-30'))
        ->toBe(['total' => 2, 'retained' => 1, 'rate' => 50.0]);
    expect(Subject::activityRetention('login', '2026-06-01'))
        ->toBe(['total' => 0, 'retained' => 0, 'rate' => null]);
});

it('uses the configured activity table, morph map and local dates without mutating inputs', function () {
    Schema::rename('daily_activities', 'custom_activities');
    config()->set('daily-activity.model', CustomDailyActivity::class);
    config()->set('app.timezone', 'Asia/Shanghai');
    Relation::morphMap(['person' => Subject::class]);

    try {
        $subject = Subject::create();
        $subject->recordDailyActivity('login', '2024-02-29');
        $subject->recordDailyActivity('login', '2024-03-01');
        $start = Carbon::parse('2024-02-28 16:30 UTC');
        expect(Subject::whereActivityOnAll('login', [$start, '2024-03-01'])->sole()->is($subject))->toBeTrue();
        expect(Subject::activityRetention('login', $start, [1]))
            ->toBe([1 => ['total' => 1, 'retained' => 1, 'rate' => 100.0]]);
        expect($start->toDateTimeString())->toBe('2024-02-28 16:30:00');
    } finally {
        Relation::morphMap([], false);
    }
});

it('rejects invalid retention periods', function (int|array $days) {
    expect(fn () => Subject::activityRetention('login', '2024-01-01', $days))
        ->toThrow(InvalidArgumentException::class);
})->with([[0], [-1], [[]], [[1, '2']], [[1, 0]]]);

it('rejects missing dates and invalid activity identifiers', function () {
    expect(fn () => Subject::whereActivityOnAll('login', []))->toThrow(InvalidArgumentException::class);
    expect(fn () => Subject::whereActivityOnAll('login', [null]))->toThrow(InvalidArgumentException::class);
    expect(fn () => Subject::whereActivityOnAll('Invalid', ['2024-01-01']))->toThrow(InvalidArgumentException::class);
    expect(fn () => Subject::activityRetention('Invalid', '2024-01-01'))->toThrow(InvalidArgumentException::class);
});
