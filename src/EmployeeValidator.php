<?php
declare(strict_types=1);

final class EmployeeValidator
{
    // Keep these lists in sync with the <select> options in public/index.html.
    public const GENDERS = ['Male', 'Female'];
    public const MARITAL_STATUSES = ['Single', 'Married', 'Divorced', 'Widowed'];
    public const DEPARTMENTS = ['Engineering', 'Finance', 'Human Resources', 'Marketing', 'Operations', 'Sales'];
    private const MIN_AGE = 18;
    private const MAX_AGE = 100;

    /**
     * @param array<string, mixed> $input
     * @return array{0: array<string, string>, 1: array<string, string>} [clean data, field => error]
     */
    public static function validate(array $input, ?DateTimeImmutable $today = null): array
    {
        $today ??= new DateTimeImmutable('today');
        $d = [];
        foreach (['name', 'gender', 'maritalStatus', 'phone', 'email', 'address', 'dob', 'nationality', 'hireDate', 'department'] as $f) {
            $d[$f] = is_string($input[$f] ?? null) ? trim($input[$f]) : '';
        }
        $e = [];

        if (!preg_match("/^[\p{L} .'-]{2,100}$/u", $d['name'])) {
            $e['name'] = 'Name must be 2-100 letters (spaces, . \' - allowed).';
        }
        if (!in_array($d['gender'], self::GENDERS, true)) {
            $e['gender'] = 'Please select a gender.';
        }
        if (!in_array($d['maritalStatus'], self::MARITAL_STATUSES, true)) {
            $e['maritalStatus'] = 'Please select a marital status.';
        }
        if (!preg_match('/^\+?\d(?:[ -]?\d){7,19}$/', $d['phone'])) {
            $e['phone'] = 'Phone must be 8-20 digits, optionally starting with +.';
        }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || strlen($d['email']) > 100) {
            $e['email'] = 'Please enter a valid email address.';
        }
        $len = mb_strlen($d['address']);
        if ($len < 5 || $len > 255) {
            $e['address'] = 'Address must be 5-255 characters.';
        }
        $len = mb_strlen($d['nationality']);
        if ($len < 2 || $len > 50) {
            $e['nationality'] = 'Nationality must be 2-50 characters.';
        }
        if (!in_array($d['department'], self::DEPARTMENTS, true)) {
            $e['department'] = 'Please select a department.';
        }

        $dob = self::parseDate($d['dob']);
        if (!$dob) {
            $e['dob'] = 'Please enter a valid date of birth.';
        } elseif ($dob->modify('+' . self::MIN_AGE . ' years') > $today) {
            $e['dob'] = 'Employee must be at least ' . self::MIN_AGE . ' years old.';
        } elseif ($dob->modify('+' . self::MAX_AGE . ' years') < $today) {
            $e['dob'] = 'Date of birth cannot be more than ' . self::MAX_AGE . ' years ago.';
        }

        $hire = self::parseDate($d['hireDate']);
        if (!$hire) {
            $e['hireDate'] = 'Please enter a valid hire date.';
        } elseif ($hire > $today->modify('+1 year')) {
            $e['hireDate'] = 'Hire date cannot be more than 1 year from today.';
        } elseif ($dob && !isset($e['dob']) && $hire < $dob->modify('+' . self::MIN_AGE . ' years')) {
            $e['hireDate'] = 'Hire date must be on or after the employee turned ' . self::MIN_AGE . '.';
        }

        return [$d, $e];
    }

    private static function parseDate(string $s): ?DateTimeImmutable
    {
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $s);
        // round-trip check rejects overflow dates like 2023-02-31
        return $dt && $dt->format('Y-m-d') === $s ? $dt : null;
    }
}
