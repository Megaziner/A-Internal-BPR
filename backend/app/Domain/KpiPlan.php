<?php

namespace App\Domain;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class KpiPlan
{
    public function effective(int $team, string $month): ?object
    {
        return DB::table('kpi_periods')->where('team_id', $team)
            ->where('month', '<=', $month.'-01')->orderByDesc('month')->first();
    }

    public function rules(?object $period): Collection
    {
        return $period ? DB::table('kpi_metrics')->where('period_id', $period->id)->orderBy('id')->get() : collect();
    }

    public function active(Collection $catalogue): Collection
    {
        $rules = $catalogue->where('retired', false);
        return $rules->where('enabled', true)->filter(function ($rule) use ($rules) {
            if ($rule->method !== 'combined') {
                return true;
            }
            $keys = self::components($rule);
            return count($keys) >= 2 && $rules->whereIn('metric_key', $keys)
                ->whereNotIn('method', ['combined', 'balance'])
                ->filter(fn ($part) => self::unitKey($part->unit) === self::unitKey($rule->unit))->count() === count($keys);
        })->values();
    }

    public static function unitKey(string $unit): string
    {
        return in_array(mb_strtolower(trim($unit)), ['rp', 'rp.', 'rupiah'], true) ? 'Rp' : $unit;
    }

    /** The caller holds the team's row lock for the complete write. */
    public function open(int $team, string $month): object
    {
        $effective = $this->effective($team, $month);
        $date = $month.'-01';
        if ($effective && $effective->month === $date && $effective->managed && $effective->enabled) {
            return $effective;
        }

        $rules = $this->rules($effective);
        $copying = !$effective || $effective->month !== $date;
        $periodId = $copying ? DB::table('kpi_periods')->insertGetId([
            'team_id' => $team, 'month' => $date, 'enabled' => true, 'managed' => true,
        ]) : $effective->id;
        foreach ($rules as $rule) {
            $changes = ['metric_key' => $rule->metric_key ?? Access::id(), 'enabled' => $effective->enabled && $rule->enabled];
            if ($copying) {
                $row = (array) $rule;
                unset($row['id']);
                DB::table('kpi_metrics')->insert($changes + ['period_id' => $periodId] + $row);
            } else {
                DB::table('kpi_metrics')->where('id', $rule->id)->update($changes);
            }
        }

        DB::table('kpi_periods')->where('id', $periodId)->update(['managed' => true, 'enabled' => true]);

        return DB::table('kpi_periods')->where('id', $periodId)->first();
    }

    public function forms(int $team, ?string $keepType = null): Collection
    {
        return DB::table('forms as f')->join('activity_types as t', 't.id', '=', 'f.type_id')
            ->where(['t.team_id' => $team, 'f.state' => 'published'])
            ->where(fn ($query) => $query->whereNull('t.archived_at')->when($keepType, fn ($query) => $query->orWhere('t.id', $keepType)))
            ->orderByDesc('f.version')
            ->get(['t.id', 't.label', 't.archived_at', 'f.fields'])->unique('id')->sortBy('label')->map(function (object $type) {
                $type->fields = json_decode($type->fields, true, flags: JSON_THROW_ON_ERROR);
                return $type;
            })->keyBy('id');
    }

    public function validateFormRule(Collection $forms, array $data): array
    {
        $form = $forms->get($data['form_id'] ?? '');
        if (!$form) {
            throw ValidationException::withMessages(['form_id' => 'Pilih formulir terbit dari tim ini.']);
        }
        $keys = array_column($form->fields, null, 'key');
        $column = $data['calculation'] === 'sum' ? ($data['number_key'] ?? null) : null;
        if ($data['calculation'] === 'sum' && ($keys[$column ?? '']['type'] ?? null) !== 'number') {
            throw ValidationException::withMessages(['number_key' => 'Pilih kolom angka dari formulir ini.']);
        }
        [$choice, $value] = explode(':', $data['filter'] ?? '', 2) + [null, null];
        if ($choice && (($keys[$choice]['type'] ?? null) !== 'choice' || !in_array($value, $keys[$choice]['options'], true))) {
            throw ValidationException::withMessages(['filter' => 'Pilih kondisi dari formulir ini.']);
        }
        return ['activity_type_id' => $form->id, 'method' => $data['calculation'], 'number_key' => $column,
            'choice_key' => $choice ?: null, 'choice_value' => $value];
    }

    public function mappingValid(Collection $forms, object $metric): bool
    {
        if (!in_array($metric->method, ['count', 'sum'], true)) {
            return true;
        }
        try {
            $this->validateFormRule($forms, [
                'form_id' => $metric->activity_type_id, 'calculation' => $metric->method, 'number_key' => $metric->number_key,
                'filter' => $metric->choice_key ? $metric->choice_key.':'.$metric->choice_value : '',
            ]);
            return true;
        } catch (ValidationException) {
            return false;
        }
    }

    public static function components(object $rule): array
    {
        return json_decode($rule->component_keys ?? '[]', true, flags: JSON_THROW_ON_ERROR);
    }
}
