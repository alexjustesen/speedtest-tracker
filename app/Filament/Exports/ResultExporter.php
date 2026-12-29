<?php

namespace App\Filament\Exports;

use App\Enums\ResultStatus;
use App\Models\Result;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class ResultExporter extends Exporter
{
    protected static ?string $model = Result::class;

    public function getFormats(): array
    {
        return [
            ExportFormat::Csv,
        ];
    }

    public static function getColumns(): array
    {
        $columns = [
            ExportColumn::make('id')->label('ID'),
            ExportColumn::make('service')->state(fn (Result $r) => $r->service->getLabel()),
            ExportColumn::make('status')->state(fn (Result $r) => $r->status->getLabel()),
            ExportColumn::make('scheduled')->state(fn (Result $r) => $r->scheduled ? 'Yes' : 'No'),
            ExportColumn::make('healthy')->state(fn (Result $r) => $r->healthy ? 'Yes' : 'No'),
            ExportColumn::make('created_at'),
            ExportColumn::make('updated_at'),
            ExportColumn::make('comments')->preventFormulaInjection(),
        ];

        $columns = array_merge($columns, self::generateDataColumns());

        return $columns;
    }

    protected static function generateDataColumns(): array
    {
        // Failed and skipped results have different data than completed ones.
        $samples = Result::query()
            ->whereIn('id', Result::query()
                ->selectRaw('min(id)')
                ->whereNotNull('data')
                ->whereIn('status', [ResultStatus::Completed, ResultStatus::Failed, ResultStatus::Skipped])
                ->groupBy('status'))
            ->orderBy('id')
            ->get();

        $flattened = [];

        foreach ($samples as $sample) {
            $flattened += self::flatten($sample->data);
        }

        $columns = [];

        foreach ($flattened as $key => $default) {
            $columns[] = ExportColumn::make($key)
                ->label(str_replace('_', ' ', ucfirst($key)))
                ->preventFormulaInjection()
                ->state(function (Result $r) use ($key) {
                    $flattened = self::flatten($r->data ?? []);

                    return $flattened[$key] ?? null;
                });
        }

        return $columns;
    }

    protected static function flatten(array $array, string $prefix = ''): array
    {
        $result = [];

        foreach ($array as $key => $value) {
            $newKey = $prefix ? "{$prefix}_{$key}" : $key;

            if (is_array($value)) {
                $result += self::flatten($value, $newKey);
            } else {
                $result[$newKey] = $value;
            }
        }

        return $result;
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your result export has completed and '.number_format($export->successful_rows).' '.str('row')->plural($export->successful_rows).' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.number_format($failedRowsCount).' '.str('row')->plural($failedRowsCount).' failed to export.';
        }

        return $body;
    }
}
