<?php
declare(strict_types=1);

final class EmployeeRepository
{
    public function __construct(private string $file)
    {
    }

    /** @return list<array<string, string>> */
    public function all(): array
    {
        if (!is_file($this->file)) {
            return [];
        }
        $fh = fopen($this->file, 'r');
        flock($fh, LOCK_SH);
        $json = stream_get_contents($fh);
        flock($fh, LOCK_UN);
        fclose($fh);
        return $json ? json_decode($json, true, 512, JSON_THROW_ON_ERROR) : [];
    }

    /** @param array<string, string> $employee */
    public function add(array $employee): array
    {
        $dir = dirname($this->file);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        // exclusive lock across read-modify-write so concurrent POSTs don't lose records
        $fh = fopen($this->file, 'c+');
        flock($fh, LOCK_EX);
        try {
            $json = stream_get_contents($fh);
            $list = $json ? json_decode($json, true, 512, JSON_THROW_ON_ERROR) : [];
            $employee = ['id' => bin2hex(random_bytes(8))] + $employee + ['createdAt' => date(DATE_ATOM)];
            $list[] = $employee;
            ftruncate($fh, 0);
            rewind($fh);
            fwrite($fh, json_encode($list, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
            fflush($fh);
        } finally {
            flock($fh, LOCK_UN);
            fclose($fh);
        }
        return $employee;
    }
}
