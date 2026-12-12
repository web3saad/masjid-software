<?php

namespace App\Core\Reports;

use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * One registered report: its permission, filters, columns and rows.
 * The same definition drives the on-screen preview, the CSV download and the print view,
 * so adding a report is one class in ReportRegistry and no new routes.
 */
abstract class Report
{
    /** URL key, e.g. "residents". Also the lang key under reports.items. */
    abstract public function key(): string;

    /** jamaat | madrasa */
    abstract public function group(): string;

    abstract public function permission(): string;

    /** @return list<string> column headings */
    abstract public function columns(): array;

    /**
     * @param  array<string, string>  $filters  validated filter values
     * @return list<list<mixed>>
     */
    abstract public function rows(array $filters, User $user): array;

    /**
     * What the on-screen preview needs: the first $limit rows, the full row count and the totals row.
     * Downloads still use rows(). A report whose rows are expensive to build (thousands of people)
     * overrides this to load only the preview and count the rest in the database.
     *
     * @param  array<string, string>  $filters
     * @return array{rows: list<list<mixed>>, total: int, totals: list<mixed>|null}
     */
    public function preview(array $filters, User $user, int $limit): array
    {
        $rows = $this->rows($filters, $user);

        return ['rows' => array_slice($rows, 0, $limit), 'total' => count($rows), 'totals' => $rows ? $this->totals($rows) : null];
    }

    /**
     * Filter definitions: name => [type: date|month|select, label, options?, default?].
     *
     * @return array<string, array<string, mixed>>
     */
    public function filters(): array
    {
        return [];
    }

    /**
     * An optional totals row, aligned with columns().
     *
     * @param  list<list<mixed>>  $rows
     * @return list<mixed>|null
     */
    public function totals(array $rows): ?array
    {
        return null;
    }

    /** Columns (0-based) that hold numbers and are right-aligned. @return list<int> */
    public function numericColumns(): array
    {
        return [];
    }

    public function title(): string
    {
        return __('reports.items.'.$this->key().'.title');
    }

    public function description(): string
    {
        return __('reports.items.'.$this->key().'.description');
    }

    public function landscape(): bool
    {
        return count($this->columns()) > 7;
    }

    /**
     * Applies defaults and keeps only valid values.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, string>
     */
    public function resolveFilters(array $input): array
    {
        $out = [];

        foreach ($this->filters() as $name => $def) {
            $value = trim((string) ($input[$name] ?? ''));
            $valid = match ($def['type']) {
                'date' => $this->isDate($value, 'Y-m-d'),
                'month' => $this->isDate($value.'-01', 'Y-m-d'),
                'select' => array_key_exists($value, $def['options'] ?? []),
                default => $value !== '',
            };

            $out[$name] = $valid ? $value : (string) ($def['default'] ?? '');
        }

        return $out;
    }

    private function isDate(string $value, string $format): bool
    {
        try {
            return $value !== '' && CarbonImmutable::createFromFormat('!'.$format, $value)?->format($format) === $value;
        } catch (\Throwable) {
            return false;
        }
    }

    /** Helper for the common "from / to" filter pair (defaults: start of month to today). */
    protected function dateRange(): array
    {
        return [
            'from' => ['type' => 'date', 'label' => __('reports.filters.from'), 'default' => now()->startOfMonth()->toDateString()],
            'to' => ['type' => 'date', 'label' => __('reports.filters.to'), 'default' => now()->toDateString()],
        ];
    }

    protected function date(mixed $value): string
    {
        return $value instanceof \DateTimeInterface ? $value->format('d/m/Y') : (string) ($value ?? '');
    }
}
