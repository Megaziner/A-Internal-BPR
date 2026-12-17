<?php

namespace App\Domain;

final class KpiBarScale
{
    private function __construct(
        private float $lower,
        private float $upper,
        private float $step,
        private float $divisor,
        public readonly string $unit,
    ) {
    }

    public static function fromValues(array $values, string $unit): self
    {
        $min = min([0, ...$values]);
        $max = max([0, ...$values]);
        $raw = max(($max - $min) / 4, 0.0001);
        $power = 10 ** floor(log10($raw));
        $fraction = $raw / $power;
        $step = $power * match (true) {
            $fraction <= 1 => 1,
            $fraction <= 2 => 2,
            $fraction <= 2.5 => 2.5,
            $fraction <= 5 => 5,
            default => 10,
        };
        if ($min === 0 && $max === 0) {
            $max = $step = 1;
        } elseif ($step < 1 && $min == floor($min) && $max == floor($max)) {
            $step = 1;
        }
        $lower = floor($min / $step) * $step;
        $upper = ceil($max / $step) * $step;
        [$divisor, $label] = match (true) {
            $unit === 'Rp' && max(abs($min), $max) >= 1e9 => [1e9, 'Rp miliar'],
            $unit === 'Rp' && max(abs($min), $max) >= 1e6 => [1e6, 'Rp juta'],
            $unit === 'Rp' && max(abs($min), $max) >= 1e3 => [1e3, 'Rp ribu'],
            default => [1, $unit],
        };
        return new self($lower, $upper, $step, $divisor, $label);
    }

    public function ticks(): array
    {
        $ticks = [];
        $intervals = (int) round(($this->upper - $this->lower) / $this->step);
        for ($i = 0; $i <= $intervals; $i++) {
            $value = $this->lower + $this->step * $i;
            $ticks[] = ['at' => $this->position($value), 'label' => $this->label($value)];
        }
        return $ticks;
    }

    public function position(float $value): float
    {
        return round(100 * ($value - $this->lower) / ($this->upper - $this->lower), 4);
    }

    public function label(?float $value): string
    {
        if ($value === null) {
            return '—';
        }
        $scaled = round($value / $this->divisor, 3);
        if ($scaled === 0.0 && $value != 0.0) {
            return $value < 0 ? '>−0,001' : '<0,001';
        }
        return rtrim(rtrim(number_format($scaled, 3, ',', '.'), '0'), ',');
    }
}
