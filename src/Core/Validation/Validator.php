<?php

declare(strict_types=1);

namespace App\Core\Validation;

use App\Core\Support\Clock;
use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Declarative validation: ['email' => 'required|email|max:190'].
 * Returns only validated keys (trimmed, ints cast) so nothing else can be mass-assigned.
 *
 * Rules: required, nullable, string, email, integer, numeric, boolean, min:n, max:n, between:a,b,
 * in:a,b, date, after:field|today, after_or_equal:field|today, confirmed, regex:/x/, same:field
 */
final class Validator
{
    private const SENSITIVE = ['password', 'password_confirmation', 'current_password', '_token'];

    public function __construct(private readonly Clock $clock)
    {
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, string|list<string>> $rules A rule string 'a|b' or a list (needed for regexes containing |)
     * @param array<string, string> $labels
     * @return array<string, mixed>
     */
    public function validate(array $data, array $rules, ?string $redirectTo = null, array $labels = []): array
    {
        $errors = [];
        $validated = [];

        foreach ($rules as $field => $ruleString) {
            $ruleList = is_array($ruleString) ? $ruleString : explode('|', $ruleString);
            $value = $data[$field] ?? null;
            if (is_string($value)) {
                $value = trim($value);
            }
            $label = $labels[$field] ?? str_replace('_', ' ', $field);
            $isNumeric = in_array('integer', $ruleList, true) || in_array('numeric', $ruleList, true);
            $isEmpty = $value === null || $value === '' || $value === [];

            if ($isEmpty) {
                if (in_array('required', $ruleList, true)) {
                    $errors[$field] = __(':attribute is required.', ['attribute' => __(ucfirst($label))]);
                } elseif (in_array('boolean', $ruleList, true)) {
                    $validated[$field] = false;
                } else {
                    $validated[$field] = null;
                }
                continue;
            }

            foreach ($ruleList as $rule) {
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
                $message = $this->check($name, $param, $value, $data, $label, $isNumeric, $field);
                if ($message !== null) {
                    $errors[$field] = $message;
                    break;
                }
            }

            if (!isset($errors[$field])) {
                $validated[$field] = match (true) {
                    in_array('integer', $ruleList, true) => (int) $value,
                    in_array('boolean', $ruleList, true) => in_array($value, [true, 1, '1', 'on', 'yes', 'true'], true),
                    default => $value,
                };
            }
        }

        if ($errors !== []) {
            $old = array_diff_key($data, array_flip(self::SENSITIVE));
            throw new ValidationException($errors, $old, $redirectTo);
        }

        return $validated;
    }

    /** @param array<string, mixed> $data */
    private function check(string $rule, ?string $param, mixed $value, array $data, string $label, bool $numeric, string $field): ?string
    {
        $label = __(ucfirst($label));
        $t = static fn (string $line, array $extra = []): string => __($line, ['attribute' => $label] + $extra);

        return match ($rule) {
            'required', 'nullable' => null,
            'string' => is_string($value) ? null : $t(':attribute must be text.'),
            'email' => is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL) !== false
                ? null : $t(':attribute must be a valid email address.'),
            'integer' => filter_var($value, FILTER_VALIDATE_INT) !== false ? null : $t(':attribute must be a whole number.'),
            'numeric' => is_numeric($value) ? null : $t(':attribute must be a number.'),
            'boolean' => in_array($value, [true, false, 0, 1, '0', '1', 'on', 'off', 'yes', 'no', 'true', 'false'], true)
                ? null : $t(':attribute is invalid.'),
            'min' => $this->size($value, $numeric) >= (float) $param
                ? null : ($numeric ? $t(':attribute must be at least :param.', ['param' => $param]) : $t(':attribute must be at least :param characters.', ['param' => $param])),
            'max' => $this->size($value, $numeric) <= (float) $param
                ? null : ($numeric ? $t(':attribute may not be greater than :param.', ['param' => $param]) : $t(':attribute may not be longer than :param characters.', ['param' => $param])),
            'between' => $this->between($value, (string) $param, $numeric, $label),
            'in' => in_array((string) $value, explode(',', (string) $param), true) ? null : $t(':attribute is not a valid choice.'),
            'date' => $this->date($value) !== null ? null : $t(':attribute must be a valid date (YYYY-MM-DD).'),
            'after' => $this->compareDate($value, (string) $param, $data, false, $label),
            'after_or_equal' => $this->compareDate($value, (string) $param, $data, true, $label),
            'confirmed' => $value === ($data[$field . '_confirmation'] ?? null) ? null : $t(':attribute confirmation does not match.'),
            'same' => $value === ($data[(string) $param] ?? null) ? null : $t(':attribute must match :other.', ['other' => __(ucfirst(str_replace('_', ' ', (string) $param)))]),
            'regex' => is_string($value) && preg_match((string) $param, $value) === 1 ? null : $t(':attribute format is invalid.'),
            default => throw new InvalidArgumentException("Unknown validation rule [{$rule}]."),
        };
    }

    private function size(mixed $value, bool $numeric): float
    {
        if ($numeric && is_numeric($value)) {
            return (float) $value;
        }

        return is_string($value) ? (float) mb_strlen($value) : (float) (is_array($value) ? count($value) : 0);
    }

    private function between(mixed $value, string $param, bool $numeric, string $label): ?string
    {
        [$min, $max] = array_map('floatval', explode(',', $param));
        $size = $this->size($value, $numeric);

        $replace = ['attribute' => __(ucfirst($label)), 'min' => $min, 'max' => $max];

        return $size >= $min && $size <= $max ? null : __($numeric ? ':attribute must be between :min and :max.' : ':attribute must be between :min and :max characters.', $replace);
    }

    private function date(mixed $value): ?DateTimeImmutable
    {
        if (!is_string($value)) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
    }

    /** @param array<string, mixed> $data */
    private function compareDate(mixed $value, string $other, array $data, bool $orEqual, string $label): ?string
    {
        $date = $this->date($value);
        if ($date === null) {
            return __(':attribute must be a valid date (YYYY-MM-DD).', ['attribute' => __(ucfirst($label))]);
        }

        if ($other === 'today') {
            $reference = $this->clock->now()->setTime(0, 0);
            $otherLabel = __('today');
        } else {
            $reference = $this->date($data[$other] ?? null);
            $otherLabel = __(str_replace('_', ' ', $other));
            if ($reference === null) {
                return null; // the other field reports its own error
            }
        }

        $ok = $orEqual ? $date >= $reference : $date > $reference;

        return $ok ? null : __($orEqual ? ':attribute must be on or after :other.' : ':attribute must be after :other.', ['attribute' => __(ucfirst($label)), 'other' => $otherLabel]);
    }
}
