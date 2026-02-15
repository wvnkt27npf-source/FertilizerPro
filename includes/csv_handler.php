<?php

function readCSV($filepath) {
    $rows = [];
    if (!file_exists($filepath)) return $rows;
    $handle = fopen($filepath, 'r');
    if ($handle === false) return $rows;
    flock($handle, LOCK_SH);
    $headers = fgetcsv($handle);
    if ($headers === false) { fclose($handle); return $rows; }
    while (($data = fgetcsv($handle)) !== false) {
        if (count($data) === count($headers)) {
            $rows[] = array_combine($headers, $data);
        }
    }
    flock($handle, LOCK_UN);
    fclose($handle);
    return $rows;
}

function writeCSV($filepath, $rows) {
    if (empty($rows)) return false;
    $handle = fopen($filepath, 'w');
    if ($handle === false) return false;
    flock($handle, LOCK_EX);
    fputcsv($handle, array_keys($rows[0]));
    foreach ($rows as $row) {
        fputcsv($handle, array_values($row));
    }
    flock($handle, LOCK_UN);
    fclose($handle);
    return true;
}

function appendCSV($filepath, $row) {
    $fileExists = file_exists($filepath) && filesize($filepath) > 0;
    $handle = fopen($filepath, 'a');
    if ($handle === false) return false;
    flock($handle, LOCK_EX);
    if (!$fileExists) {
        fputcsv($handle, array_keys($row));
    }
    fputcsv($handle, array_values($row));
    flock($handle, LOCK_UN);
    fclose($handle);
    return true;
}

function getNextId($filepath, $idField) {
    $rows = readCSV($filepath);
    if (empty($rows)) return 1;
    $maxId = 0;
    foreach ($rows as $row) {
        if (isset($row[$idField]) && (int)$row[$idField] > $maxId) {
            $maxId = (int)$row[$idField];
        }
    }
    return $maxId + 1;
}

function updateCSVRow($filepath, $idField, $idValue, $updates) {
    $rows = readCSV($filepath);
    $found = false;
    foreach ($rows as &$row) {
        if (isset($row[$idField]) && $row[$idField] == $idValue) {
            foreach ($updates as $key => $value) {
                if (array_key_exists($key, $row)) {
                    $row[$key] = $value;
                }
            }
            $found = true;
            break;
        }
    }
    if ($found && !empty($rows)) {
        return writeCSV($filepath, $rows);
    }
    return false;
}

function deleteCSVRow($filepath, $idField, $idValue) {
    $rows = readCSV($filepath);
    if (empty($rows)) return false;
    $headers = array_keys($rows[0]);
    $filtered = array_filter($rows, fn($row) => $row[$idField] != $idValue);
    if (count($filtered) === count($rows)) return false;
    if (empty($filtered)) {
        $handle = fopen($filepath, 'w');
        if ($handle === false) return false;
        flock($handle, LOCK_EX);
        fputcsv($handle, $headers);
        flock($handle, LOCK_UN);
        fclose($handle);
        return true;
    }
    return writeCSV($filepath, array_values($filtered));
}

function updateOrAppendLocation($filepath, $employeeId, $data) {
    $rows = readCSV($filepath);
    $found = false;
    foreach ($rows as &$row) {
        if (isset($row['employee_id']) && $row['employee_id'] == $employeeId) {
            foreach ($data as $key => $value) {
                if (array_key_exists($key, $row)) {
                    $row[$key] = $value;
                }
            }
            $found = true;
            break;
        }
    }
    if ($found) {
        return writeCSV($filepath, $rows);
    } else {
        return appendCSV($filepath, $data);
    }
}
