<div align="center">
    <h1>Laravel Daily Activity</h1>
</div>

<p align="center">
    <a href="https://packagist.org/packages/vergil-lai/laravel-daily-activity"><img src="https://img.shields.io/packagist/v/vergil-lai/laravel-daily-activity.svg?style=flat-square" alt="Packagist"></a>
    <a href="https://packagist.org/packages/vergil-lai/laravel-daily-activity"><img src="https://img.shields.io/packagist/php-v/vergil-lai/laravel-daily-activity.svg?style=flat-square" alt="Packagist PHP 版本要求"></a>
    <a href="https://packagist.org/packages/vergil-lai/laravel-daily-activity"><img src="https://badge.laravel.cloud/badge/vergil-lai/laravel-daily-activity?style=flat" alt="支持的 Laravel 版本"></a>
    <a href="https://github.com/vergil-lai/laravel-daily-activity/actions"><img alt="GitHub 工作流状态（main）" src="https://img.shields.io/github/actions/workflow/status/vergil-lai/laravel-daily-activity/tests.yml?branch=main&label=Tests&style=flat-square"></a>
    <a href="https://packagist.org/packages/vergil-lai/laravel-daily-activity"><img src="https://img.shields.io/packagist/dt/vergil-lai/laravel-daily-activity.svg?style=flat-square" alt="总下载量"></a>
</p>

基于 **Bitmap（位图）** 的 Laravel 每日活动记录扩展包。**每天只用 1 bit，每个主体、每种活动一整年的活动状态仅需 46 字节位图**，支持签到、补签、活动日历、连续天数、活跃用户和留存率统计。

## 核心特性

- **按年压缩存储**：将全年的每日活动状态放入一个固定 46 字节的位图，每个主体、活动类型和年份只占一行记录，减少逐日记录带来的行与索引开销。
- **按天去重**：同一天的同一种活动只标记一次，首次标记返回 `true`，重复标记返回 `false`；当天访问多次也只计一个活动日。
- **活动日历与天数统计**：查询指定区间、本周或本月的每日状态、活动总天数和最长连续天数，也可统计当前连续天数及历史最长连续天数。
- **按日期筛选主体**：查询某天、本周、本月或指定区间内登录过的用户，支持去重计数和分页。
- **多日筛选与留存率**：查询指定日期都登录过的用户，或一次统计首日用户在多个目标日期的回访人数和比例。
- **指定日期与补签**：默认记录今天，也可传入指定日期，补签后自动纳入活动天数与连续天数统计。
- **接入 Eloquent 模型**：通过 `HasDailyActivities` trait 接入用户等已持久化模型，以多态关联区分主体，以 `login`、`check-in` 等标识区分活动类型。
- **缓存与并发保护**：缓存减少重复标记的数据库访问，唯一约束和比较后更新保护并发写入；事务中的成功缓存延迟至最外层事务提交后写入。
- **跨数据库支持**：支持 MySQL、PostgreSQL 和 SQLite，按应用时区处理日历日期，并支持跨年和闰年统计。

## 为什么使用 Bitmap？

如果只需要知道某一天是否发生过活动，一个二进制位就足以表达：`1` 表示有活动，`0` 表示没有活动。例如，连续五天的状态 `11010` 表示第 1、2、4 天有活动，共 3 个活动日，最长连续 2 天。

一年最多 366 天，需要 366 bit，向上取整为 **46 字节**。活动次数增加时，只需更新当天对应的位；同一年度位图不会随着活动天数增加而变大。

| 对比项 | 每个活动日存一行 | 本扩展包的年度 Bitmap |
| --- | --- | --- |
| 同一主体、同一活动一年的记录行数 | 随活动天数增加，最多 365 / 366 行 | 有记录的年份仅需 1 行 |
| 每日状态的存储方式 | 每行保存主体、活动类型与日期等字段 | 每天 1 bit，全年位图固定 46 字节 |
| 主体与活动类型等信息 | 每个活动日重复保存 | 每年保存一次 |
| 活动日历查询 | 读取区间内的逐日记录并补齐空缺日期 | 读取相关年份位图并解析每日状态 |

例如，**100 万个主体各记录一种活动、每个主体都在同一年有活动**，位图字段的数据量合计为 `1,000,000 × 46 = 46,000,000` 字节，约 **43.9 MiB**。如果每个主体全年每天都活跃，按活动日逐行存储则需要 3.65 亿行记录（平年），年度 Bitmap 只需 100 万行。

上述 46 字节仅指 `days` 位图的原始数据，不包含主键、主体、活动类型、年份、索引和数据库自身的存储开销。实际节省比例取决于表结构与活动密度；对于每年仅有少量活动日的主体，固定长度位图未必更省空间。

## 适用场景

| 场景 | 使用方式 |
| --- | --- |
| 每日签到与补签 | 标记 `check-in`，展示本月签到日历、累计签到天数和连续签到天数 |
| 登录活跃记录 | 登录成功时标记 `login`，查询某个用户在指定区间内的活跃日期与天数 |
| 活跃人数与留存率 | 按业务定义标记 `active`，统计日活、周活、月活及首日用户在指定日期的回访率 |
| 学习、阅读或运动打卡 | 分别标记 `study`、`read`、`workout`，独立统计各类习惯的活动日与连续记录 |
| 每日任务完成记录 | 用 `task:daily` 等活动标识记录当天是否完成，查询本周完成天数 |
| 活动日历与热力图 | 获取日期到布尔值的映射，展示“当天是否活跃”的日历或两级热力图 |

适合关注**“哪几天发生过”以及“持续了多少天”**的业务。若还需保存每次事件的时间、次数、内容、金额或审计轨迹，应另外保留事件明细；位图可作为按天状态的补充。积分发放、补签权限和次数限制等业务规则由应用自行处理。

## 安装

通过 Composer 安装：

```bash
composer require vergil-lai/laravel-daily-activity
```

可以一次性发布此扩展包的所有资源：

```bash
php artisan vendor:publish --tag="laravel-daily-activity"
```

也可以分别发布各项资源：

### 发布配置文件

```bash
php artisan vendor:publish --tag="laravel-daily-activity-config"
```

### 发布并执行数据库迁移

```bash
php artisan vendor:publish --tag="laravel-daily-activity-migrations"
php artisan migrate
```

## 使用方法

在任意已持久化的 Eloquent 模型中引入以下 trait：

```php
use Illuminate\Database\Eloquent\Model;
use VergilLai\DailyActivity\Concerns\HasDailyActivities;

class User extends Model
{
    use HasDailyActivities;
}

$user->recordDailyActivity('login'); // 今天首次标记时返回 true，否则返回 false
$user->recordDailyActivity('check-in'); // 独立的活动类型
$user->currentActivityStreak('login'); // int
$user->longestActivityStreak('login'); // int
$user->dailyActivities; // MorphMany，包含所有活动类型和年份
```

在登录事件、需要身份认证的接口或其他业务入口中调用 `recordDailyActivity()`。此扩展包不会注册应用路由或定时器。活动记录的 `subject()` 关联可解析出原始模型，并遵循 Laravel 的多态映射（morph map）。

活动类型（action）是区分大小写的机器标识符，长度为 1–64 个字符，仅允许小写 ASCII 字母、数字以及 `.`, `_`, `-`, `:`。无效的活动类型或尚未保存的主体模型会触发 `InvalidArgumentException`。此扩展包不会隐式保存主体模型，也不支持取消标记或统计重复事件次数。

### 指定日期与补签

`recordDailyActivity(string $action, Carbon\CarbonInterface|string|null $date = null): bool` 的日期参数可选，省略或传入 `null` 时记录今天。传入历史日期可用于补签：

```php
$user->recordDailyActivity('login'); // 记录今天
$user->recordDailyActivity('login', '2026-10-21'); // 补签指定日期
$user->recordDailyActivity('login', Carbon\CarbonImmutable::parse('2026-10-20'));
```

日期会转换到 `app.timezone` 后取对应的日历日期，传入的 Carbon 对象不会被修改。首次标记目标日期返回 `true`，重复标记返回 `false`；补签后，活动天数和连续天数统计会包含该日期。扩展包不限制可指定的日期范围或补签次数，相关业务规则由调用方控制。

活动模型对应方法为 `recordFor($subject, $action, $date = null)`，日期参数与 trait 方法一致。

### 查询活动日期

以下方法都通过 `$action` 指定要查询的活动类型，例如 `login`。每日状态映射的键默认为 `Y-m-d` 格式的日期，值为布尔值：`true` 表示当天有活动，`false` 表示当天没有活动。

```php
$user->activityDateRange('login', '2026-10-01', '2026-10-03');
// ['2026-10-01' => true, '2026-10-02' => false, '2026-10-03' => false]

$user->currentMonthActivity('login'); // 返回相同结构的映射，覆盖当前整个月
$user->currentWeekActivity('login'); // 本周一至周日的每日活动状态
$user->hasActivityOn('login', '2026-10-01'); // bool

$user->activityDateRange('login', $start, $end, format: 'd/m/Y');
$user->currentMonthActivity('login', format: 'd/m/Y');
$user->currentWeekActivity('login', format: 'd/m/Y');
```

查询范围包含起止日期，并按日期升序返回。没有记录的日期和年份返回 `false`。查询当前月份的方法会以当月第一天和最后一天为边界调用范围查询，结果包含尚未到来的日期。每次范围查询只执行一次数据库查询，获取涉及年份的位图。

日期参数支持字符串或 `Carbon\CarbonInterface` 实例（包括可变的 Carbon 和 CarbonImmutable）。输入会先转换到 `app.timezone` 时区，再忽略时分秒；传入的对象不会被修改。如果开始日期晚于结束日期，会抛出 `InvalidArgumentException`。请使用能唯一标识每一天的日期格式；重复的键会覆盖先前的条目，数字键则遵循 PHP 的数组键转换规则。

活动模型还提供对应的 `dateRangeFor($subject, $action, $start, $end, $format = 'Y-m-d')`、`currentMonthFor($subject, $action, $format = 'Y-m-d')` 和 `hasActivityOnFor($subject, $action, $date)` 方法。这些查询与已有统计方法一样，使用配置中指定的活动模型和数据库连接。

`currentWeekActivity()` 按应用时区查询本周，固定以周一开始、周日结束，包含尚未到来的日期，模型对应方法为 `currentWeekFor($subject, $action, $format = 'Y-m-d')`。

### 按日期或区间查询登录用户

在用户登录成功时调用 `$user->recordDailyActivity('login')`。使用了 `HasDailyActivities` 的模型可通过 `whereActivityOn($action, $date = null)` 筛选当天有该活动的主体。省略日期或传入 `null` 时，默认查询应用时区的今天。

```php
$users = User::whereActivityOn('login')->get(); // 今天登录过的用户
$count = User::whereActivityOn('login')->count(); // 今天登录过的用户数，每人只计一次

$page = User::whereActivityOn('login', '2026-10-01')
    ->orderBy('id')
    ->paginate(20);

// 区间内至少登录过一天的用户，包含起止日期，可跨年
$users = User::whereActivityBetween('login', '2025-12-29', '2026-01-04')->get();

// 本周和本月的去重登录人数
$weekly = User::whereActivityThisWeek('login')->count();
$monthly = User::whereActivityThisMonth('login')->count();
```

区间内任意一天有标记即命中。同一主体即使多日或跨年登录，也只匹配一次。`whereActivityThisWeek()` 覆盖本周一至周日，`whereActivityThisMonth()` 覆盖本月第一天至最后一天，均包含已标记的未来日期。如需最近 7 天或截至今天的统计，请用 `whereActivityBetween()` 明确指定起止日期。

如果用户保持登录状态也能使用系统，单看 `login` 会漏掉当天没有重新登录的用户。可以在用户完成符合业务定义的操作时调用 `$user->recordDailyActivity('active')`，再按同一口径统计活跃人数：

```php
$dau = User::whereActivityOn('active')->count();        // 今天
$wau = User::whereActivityThisWeek('active')->count();  // 本自然周
$mau = User::whereActivityThisMonth('active')->count(); // 本自然月
```

日期可以是字符串或 `Carbon\CarbonInterface` 实例，按 `app.timezone` 换算。起始日期晚于结束日期时会抛出 `InvalidArgumentException`。这些作用域返回 Eloquent 查询构建器，可以继续追加筛选条件。主体和活动模型必须使用同一数据库连接，跨连接调用会抛出 `InvalidArgumentException`。

MySQL、PostgreSQL 和 SQLite 均通过一个关联子查询在数据库内检查年度位图。区间查询批量比较完整字节，首尾按位掩码判断，跨年时合并处理中间年份。查询条件数量不随天数增长，也无需将位图加载到 PHP。现有索引无法直接定位某一天的位，查询大量主体时仍需检查候选记录。

### 查询多个日期都登录过的用户

`whereActivityOnAll($action, $dates)` 要求主体在每个指定日期都有该活动。日期可以不连续，支持跨年。日期数组不能为空，元素可以是日期字符串或 `Carbon\CarbonInterface` 实例。按应用时区换算后，重复日期只检查一次。

```php
// 同时在这三天登录过的用户
$users = User::whereActivityOnAll('login', [
    '2025-12-31', '2026-01-01', '2026-01-07',
])->orderBy('id')->paginate(20);
```

每个年份只生成一个关联子查询，同一字节内的日期会合并掩码（SQLite 按半字节合并）。如需匹配区间内任意一天，请用 `whereActivityBetween()`。

### 统计次日和多周期留存率

`activityRetention($action, $date, $days = 1)` 统计首日有该活动的主体中，有多少在 **N 个日历日后当天** 再次发生同一活动。首日由 `$date` 指定，曾经登录过的老用户也计入首日登录人数。例如，5 月 30 日的 7 日留存只看 6 月 6 日是否回访，中间几天无需连续登录。

```php
// 5 月 30 日登录的用户中，有多少人在 5 月 31 日再次登录
$nextDay = User::activityRetention('login', '2026-05-30');
// 例如 ['total' => 16226, 'retained' => 253, 'rate' => 1.56]

// 一条 SQL 同时统计多个周期，结果以相隔天数为键
$report = User::activityRetention('login', '2026-05-30', days: [1, 3, 7, 14, 30]);
$day7 = $report[7]; // 例如 ['total' => 16226, 'retained' => 210, 'rate' => 1.29]

// 如需查看第 7 天回访的具体用户，用相同的两个日期筛选名单
$users = User::whereActivityOnAll('login', ['2026-05-30', '2026-06-06'])
    ->orderBy('id')
    ->paginate(20);
```

| 字段 | 含义 |
| --- | --- |
| `total` | 满足主体筛选条件且首日有活动的人数 |
| `retained` | 上述人群中在目标日期再次发生同一活动的人数 |
| `rate` | `retained / total × 100`，四舍五入到小数点后两位。例如 `1.56` 表示 1.56%。首日无人时两项人数均为 `0`，留存率为 `null` |

传入正整数时直接返回一组统计。传入非空正整数数组时，结果以天数为键，重复周期自动合并。即使只传入 `[7]`，也要用 `$report[7]` 取值。

可以在调用 `activityRetention()` 之前筛选主体。例如，如果注册时也记录了 `register`，以下查询将首日人群限定为当天注册且当天登录的用户：

```php
$nextDay = User::whereActivityOn('register', '2026-05-30')
    ->activityRetention('login', '2026-05-30');
```

`activityRetention()` 直接执行一条 SQL，通过条件聚合同时计算首日人数和各周期回访人数。主体和活动模型须使用同一数据库连接。跨年时，每个额外年份只左连接一次，次年没有记录的主体仍计入首日人数。目标日期尚未到来时，查询也会按已有标记计算，建议在目标日结束后再解读该周期的留存率。

### 活动总天数与区间最长连续天数

以下六个统计方法均返回整数，连续活动时长以天为单位：

```php
$start = '2026-10-01';
$end = '2026-10-31';

$user->activityDaysInRange('login', $start, $end); // 区间内活动总天数，int
$user->currentMonthActivityDays('login'); // 本月活动总天数，int
$user->currentWeekActivityDays('login'); // 本周活动总天数，int

$user->longestActivityStreakInRange('login', $start, $end); // 区间内最长连续活动天数，int
$user->currentMonthLongestActivityStreak('login'); // 本月内最长连续活动天数，int
$user->currentWeekLongestActivityStreak('login'); // 本周内最长连续活动天数，int
```

以上统计复用每日活动状态查询，每次调用只查询一次数据库。总天数只统计已标记的日期，同一天的重复活动不重复计数。最长连续天数仅计算选定区间内的记录，区间外的连续活动不计入；未活动的日期或缺失的年份会中断连续记录。没有活动时返回 `0`，范围方法包含起止日期，并沿用上述日期类型、时区和范围校验规则。

例如，10 月只有 1 日、2 日、4 日有 `login` 活动，查询整个 10 月时，活动总天数为 `3`，最长连续活动天数为 `2`。如果只查询 10 月 2 日至 4 日，活动总天数为 `2`，最长连续活动天数为 `1`，因为 1 日不在所选区间内。

模型对应方法为 `daysInRangeFor($subject, $action, $start, $end)`、`currentMonthDaysFor($subject, $action)`、`longestStreakInRangeFor($subject, $action, $start, $end)` 和 `currentMonthLongestStreakFor($subject, $action)`。

本周统计使用周一至周日的范围，不计入上周的连续记录；模型对应方法为 `currentWeekDaysFor($subject, $action)` 和 `currentWeekLongestStreakFor($subject, $action)`。

### 配置与自定义模型

发布后的 `config/daily-activity.php` 包含以下配置：

```php
return [
    'model' => \VergilLai\DailyActivity\DailyActivity::class,
    'cache_key' => 'daily-activity',
];
```

如需自定义存储，请继承此扩展包的模型，并修改上述配置值：

```php
class Activity extends \VergilLai\DailyActivity\DailyActivity
{
    protected $table = 'custom_activities';
    // protected $connection = 'analytics';
}
```

关联、活动记录和统计均使用配置中指定的模型。活动模型显式指定的数据库连接优先；否则继承主体模型的连接。若反向 `subject()` 关联涉及不同数据库，主体模型必须显式声明自身的连接（例如 `protected $connection = 'primary';`）。否则，Eloquent 原生多态关联会继承活动模型的连接；仅在某个主体实例上设置的连接，无法通过已存储的多态类型和 ID 还原。活动模型本身还提供 `recordFor($subject, $action)`、`currentStreakFor($subject, $action)` 和 `longestStreakFor($subject, $action)` 方法。

### 使用整数、UUID 或 ULID 主键的主体模型

发布的迁移默认使用 `$table->morphs('subject')`。如果主体模型使用其他主键格式，请**在执行迁移之前**替换这一行：

```php
$table->uuidMorphs('subject'); // UUID 主键
// 或者
$table->ulidMorphs('subject'); // ULID 主键
```

存储在此表中的所有主体模型，其主键都必须与所选的 `subject_id` 列类型兼容。唯一键由 `subject_type`、`subject_id`、`action` 和 `year` 组成。如果使用自定义表或连接，请相应调整发布的迁移。此扩展包不会自动执行迁移；重新发布时若不使用 `--force`，将保留已发布的文件。请勿强制覆盖已经自定义或执行过的迁移文件。

### 日期与连续天数的计算规则

日期使用宿主应用的 `app.timezone` 时区（未配置时使用 UTC）。每次操作只获取一次当前日期。

- 如果今天已标记，当前连续天数计算至今天。
- 如果今天尚未标记，昨天结束的连续记录仍视为当前连续记录。
- 如果今天和昨天都未标记，当前连续天数为零。
- 最长连续天数可以跨年；缺少某一天或某一年的记录都会使连续记录中断。未来日期和未使用的位会被忽略。

例如，10 月 19 日和 20 日都有标记，则 10 月 21 日的当前连续天数为 2，10 月 22 日变为 0。最长连续天数仍为 2。没有记录时，连续天数查询返回 0。

当前连续天数从今天或昨天向前扫描，遇到未标记日期即停止。每次只查询一个年份的位图，仅当连续记录延伸至年初时才查询上一年，不加载无关的历史年份；跨年连续记录会产生多次年度查询。扫描使用整数日期偏移，不为每一天创建日期对象。

历史最长连续天数通过一次查询加载截至今年的年度位图，使用进程内复用的 256 项字节查表合并连续记录，最后不足一个字节的有效日期逐位处理。扫描不逐日创建日期对象，并忽略未来日期、预留位和填充位。可运行 `php tests/Support/benchmark-longest-streak.php` 对比优化前后的查询与扫描耗时；基准使用独立的 SQLite 内存数据库。

### 存储、缓存与事务

每个主体、活动类型和年份的组合占用一行记录，在 `days` 字段中存储一个 **46 字节的位图**：MySQL/SQLite 使用可移植的 BLOB 类型，PostgreSQL 使用 BYTEA。1 月 1 日对应第 0 个字节的最高位；前 366 位表示日历日期，剩余两位用于填充。平年仅使用其中的 365 个日期位。年份列使用 Laravel 的 `year()` 建表方法（MySQL 使用原生 YEAR 类型，PostgreSQL/SQLite 使用框架映射的类型）。新记录的位图字节均初始化为零；记录不包含时间戳。此二进制属性不会出现在数组或 JSON 输出中，但可以通过 `$activity->days` 访问。

宿主应用的默认缓存用于对目标日期成功的标记去重，有效期至本次操作当天结束（补签时也如此）。缓存键格式为 `{cache_key}:{action}:<哈希>`，例如 `daily-activity:login:<哈希>`。前缀通过 `daily-activity.cache_key` 配置，默认为 `daily-activity`；活动类型直接显示在键中，不参与哈希计算。哈希包含连接、数据库、表、模型、主体、目标日期和时区。缓存出错时会报告错误，并回退到数据库完成记录。使用相同存储标识的无关应用之间，请配置不同的 `cache_key` 或隔离缓存命名空间。

记录活动时通过写连接读取数据，冲突重试时也如此，以避免副本延迟。统计使用常规查询连接，并遵循宿主应用的读写一致性设置。即使没有缓存，数据库唯一约束和二进制比较后设置（compare-and-set）更新也能保留并发标记。比较失败时会重新加载数据并重试，最多尝试五次，之后抛出 `RuntimeException`，避免静默丢弃事件。批量记录会绕过逐行触发的 Eloquent 更新事件。此机制不需要长时间的内部事务或行锁支持。

如果调用方处于尚未提交的事务中，成功缓存仅在最外层事务提交后写入。事务回滚不会写入成功缓存。数据库错误会向上传播；发生死锁、SQLite busy/snapshot 错误或重试次数耗尽时，调用方必须重试**整个外层事务**。返回的布尔值表示本次调用是否设置了对应位，并不表示外层事务已经提交。

## 百万用户留存查询性能

以下结果来自 100 万名模拟用户，每人一条 2026 年的 `login` 年度位图，全年随机标记 6 次，允许同日重复。5 月 30 日有 16,226 人登录，其中 253 人在次日再次登录，次日留存率为 1.56%。所有方案均沿用现有表和索引。

| 查询内容 | MySQL 8.0.46 | PostgreSQL 17.4 | SQLite 3.54.1 |
| --- | ---: | ---: | ---: |
| 两天均登录的人数，串联两次 `whereActivityOn()` | 1,282.68 ms | 152.71 ms | 739.47 ms |
| 两天均登录的人数，使用 `whereActivityOnAll()` | 1,209.61 ms | 52.25 ms | 682.84 ms |
| 次日留存，分别查询首日人数与次日回访人数 | 2,572.96 ms | 245.39 ms | 1,426.91 ms |
| 次日留存，使用 `activityRetention()` | 1,283.62 ms | 93.09 ms | 288.10 ms |
| 同时统计第 1、3、7、14、30 天留存，使用 `activityRetention()` | 1,251.65 ms | 92.97 ms | 296.79 ms |

表中为预热后 5 轮 Eloquent 调用的中位耗时。前两行只统计回访人数，后三行同时统计首日人数和回访人数。本次各周期均在同一年内，五周期查询与单周期查询共用首日筛选，两者耗时接近。

测试环境为 Apple M1 Pro、PHP 8.6.0、Laravel 13.38.0。MySQL 和 PostgreSQL 分别运行在限 4 核、2 GiB 内存的 ARM64 Docker 容器中，InnoDB 缓冲池和 PostgreSQL `shared_buffers` 均设为 1 GiB。SQLite 使用本地文件。实际耗时受数据分布、缓存和执行计划影响。

## 更新日志

近期变更详情请参阅[更新日志](CHANGELOG.md)。

## 许可证

[MIT](LICENSE.md)
