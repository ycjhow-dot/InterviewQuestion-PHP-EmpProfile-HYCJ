<?php
declare(strict_types=1);
// Run: php tests/validator_test.php
require __DIR__ . '/../src/EmployeeValidator.php';

$today = new DateTimeImmutable('2026-12-03');
$valid = [
    'name' => "Siti Nur'aini", 'gender' => 'Female', 'maritalStatus' => 'Single',
    'phone' => '+60 12-345 6789', 'email' => 'siti@example.com', 'address' => '12 Jalan Ampang, KL',
    'dob' => '1995-06-15', 'nationality' => 'Malaysian', 'hireDate' => '2020-01-02', 'department' => 'Engineering',
];

function errorsFor(array $override, DateTimeImmutable $today, array $base): array
{
    return EmployeeValidator::validate(array_merge($base, $override), $today)[1];
}

[$clean, $errors] = EmployeeValidator::validate($valid + ['extra' => 'x'], $today);
assert($errors === [], 'valid input passes');
assert(!isset($clean['extra']), 'unknown fields are dropped');

$cases = [
    'name' => ['A', '<script>', ''],
    'gender' => ['Other', ''],
    'maritalStatus' => ['Complicated'],
    'phone' => ['12345', 'abc-defg-hij', '+60 12-345 6789 0000 000000' /* 21 digits */, '1------2','1  2 3 4 5 6 7 8'],
    'email' => ['nope', 'a@'],
    'address' => ['abc'],
    'nationality' => ['M'],
    'department' => ['IT'],
    'dob' => ['2023-02-31', '15/06/1995', '2010-01-01', '1800-01-01'],  // invalid day, wrong format, under 18, over 100
    'hireDate' => ['2000-01-01', '', '9999-12-31', '2027-12-04'],        // before 18th birthday, missing, far future, 1 year + 1 day
];
foreach ($cases as $field => $bad) {
    foreach ($bad as $v) {
        assert(isset(errorsFor([$field => $v], $today, $valid)[$field]), "$field rejects " . var_export($v, true));
    }
}

assert(errorsFor(['dob' => '2008-12-03', 'hireDate' => '2026-12-03'], $today, $valid) === [], 'exactly 18 today is allowed');
assert(isset(errorsFor(['dob' => '2008-12-04'], $today, $valid)['dob']), 'one day short of 18 is rejected');
assert(isset(errorsFor(['name' => ['array']], $today, $valid)['name']), 'non-string input rejected');
assert(errorsFor(['phone' => '0123456789'], $today, $valid) === [], 'plain 10-digit phone allowed');
assert(errorsFor(['hireDate' => '2027-12-03'], $today, $valid) === [], 'hire date exactly 1 year ahead allowed');
assert(errorsFor(['dob' => '1926-12-03'], $today, $valid) === [], 'exactly 100 years old allowed');

echo "All validator tests passed\n";
