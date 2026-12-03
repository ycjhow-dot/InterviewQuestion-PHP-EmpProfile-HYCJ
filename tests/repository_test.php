<?php
declare(strict_types=1);
// Run: php -d zend.assertions=1 tests/repository_test.php
require __DIR__ . '/../src/EmployeeRepository.php';

$file = sys_get_temp_dir() . '/emp_test_' . bin2hex(random_bytes(4)) . '/employees.json';
$repo = new EmployeeRepository($file);

try {
    assert($repo->all() === [], 'missing file reads as empty list');

    $a = $repo->add(['name' => 'Alice']);
    $b = $repo->add(['name' => 'Bob']);
    $all = $repo->all();

    assert(count($all) === 2, 'both records kept');
    assert($all[0]['name'] === 'Alice' && $all[1]['name'] === 'Bob', 'insertion order kept');
    assert($a['id'] !== $b['id'] && $all[0]['id'] === $a['id'], 'unique ids returned and stored');
    assert(isset($all[0]['createdAt']), 'createdAt stamped');
} finally {
    @unlink($file);
    @rmdir(dirname($file));
}

echo "All repository tests passed\n";
