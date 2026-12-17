# Release Notes

## v1.1.1 - 2026-12-17

通过 Composer 安装或升级时，请使用 `v1.1.1` 或更高版本。Packagist 保留了 `v1.1.0` 首次发布时的源码，该版本缺少 GitHub 发布说明中的活跃用户筛选和留存统计接口。

### 修复

- 补齐 Composer 安装包中的 `whereActivityOn()`、`whereActivityBetween()`、`whereActivityThisWeek()`、`whereActivityThisMonth()`、`whereActivityOnAll()` 和 `activityRetention()`。
- 调整活动区间查询作用域的调用方式，兼容最低依赖组合下的 Larastan 静态分析。

### 升级

```bash
composer require vergil-lai/laravel-daily-activity:^1.1.1
```
无需新增表、执行迁移或重建已有位图。

## v1.1.0 - 2026-12-17

Laravel Daily Activity 现在可以直接从年度位图筛选活跃用户，并用一条 SQL 统计多个周期的留存率。已有用户无需新增表、执行迁移或重建历史数据。

### 新增

- `whereActivityOn()` 按指定日期筛选有活动的主体，省略日期时默认查询应用时区的今天。
- `whereActivityBetween()`、`whereActivityThisWeek()` 和 `whereActivityThisMonth()` 筛选区间内至少活跃一天的主体，支持去重计数、附加筛选和分页。本周按周一至周日计算，本月按自然月计算。
- `whereActivityOnAll()` 筛选在所有指定日期都活跃的主体，支持不连续日期和跨年查询。
- `activityRetention()` 统计首日人数、指定日期的回访人数及留存百分比，支持次日留存和多周期留存。首日无人时留存率为 `null`。

### 使用示例

```php
// 今天登录的用户、本周和本月的去重登录人数
$users = User::whereActivityOn('login')->paginate(20);
$weekly = User::whereActivityThisWeek('login')->count();
$monthly = User::whereActivityThisMonth('login')->count();

// 5 月 30 日登录且次日再次登录的用户
$returning = User::whereActivityOnAll('login', ['2026-05-30', '2026-05-31'])->get();

// 一次查询第 1、7、30 天的留存情况
$report = User::activityRetention('login', '2026-05-30', days: [1, 7, 30]);
$day7 = $report[7]; // 包含 total、retained 和 rate，目标日期为 6 月 6 日
```
### 性能与兼容性

- 在数据库内直接检查位图，合并同一年度的日期条件。多周期留存共用首日筛选，跨年时每个额外年份只关联一次。
- 在 100 万名模拟用户的同年度测试中，单条 SQL 计算次日留存比原先分两次查询的中位耗时降低约 50% 至 80%。具体数据和测试环境见 [README](https://github.com/vergil-lai/laravel-daily-activity/blob/v1.1.0/README.md#%E7%99%BE%E4%B8%87%E7%94%A8%E6%88%B7%E7%95%99%E5%AD%98%E6%9F%A5%E8%AF%A2%E6%80%A7%E8%83%BD)。
- 支持 MySQL、PostgreSQL 和 SQLite。使用这些新接口时，主体模型和活动模型须使用同一数据库连接。

## v1.0.0 - 2026-10-21

首次正式发布 Laravel Daily Activity。

- 使用 46 字节年度位图记录每日活动，支持 Eloquent 多态主体、按天去重、指定日期和补签。
- 提供活动日历、区间/本周/本月活动天数、当前连续天数与历史最长连续天数查询，支持应用时区、跨年及闰年。
- 支持自定义活动模型和缓存键前缀，包含事务提交后缓存与并发更新保护。
- 优化连续天数统计：当前连续记录按需读取年份，历史最长记录使用字节查表扫描，并提供性能对比脚本。
- 支持 PHP 8.3+、Laravel 12/13，以及 SQLite、MySQL、PostgreSQL。

安装：

```bash
composer require vergil-lai/laravel-daily-activity:^1.0
php artisan vendor:publish --tag="laravel-daily-activity"
php artisan migrate

```
## Unreleased
