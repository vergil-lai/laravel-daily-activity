<?php

declare(strict_types=1);

namespace VergilLai\DailyActivity;

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Grammar;

/** @internal 按数据库语法引用年度位图列和留存周期别名。 */
final readonly class RetentionCount implements Expression
{
    /** @param literal-string $maskSql */
    public function __construct(
        private string $maskSql,
        private string $column,
        private int $offset,
    ) {}

    public function getValue(Grammar $grammar): string
    {
        $value = str_replace('days', $grammar->wrap($this->column), $this->maskSql);

        return 'COUNT(CASE WHEN '.$value.' <> 0 THEN 1 END) AS '.$grammar->wrap('d'.$this->offset);
    }
}
