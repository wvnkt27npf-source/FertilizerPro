<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csv_handler.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $session = getSession();
    if (!$session || $session['role'] !== 'employee') {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) $input = $_POST;

    $action = $input['action'] ?? '';

    if ($action === 'update_location') {
        $lat = $input['latitude'] ?? '';
        $lng = $input['longitude'] ?? '';
        if (empty($lat) || empty($lng)) {
            echo json_encode(['success' => false, 'message' => 'Invalid coordinates']);
            exit;
        }
        $locationData = [
            'employee_id' => $session['user_id'],
            'employee_name' => $session['name'],
            'latitude' => $lat, 'longitude' => $lng,
            'timestamp' => date('Y-m-d H:i:s'),
            'duty_status' => 'on'
        ];
        $result = updateOrAppendLocation(LOCATIONS_CSV, $session['user_id'], $locationData);
        $historyRow = [
            'id' => getNextId(LOCATION_HISTORY_CSV, 'id'),
            'employee_id' => $session['user_id'],
            'employee_name' => $session['name'],
            'latitude' => $lat,
            'longitude' => $lng,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        appendCSV(LOCATION_HISTORY_CSV, $historyRow);
        echo json_encode(['success' => $result]);
        exit;
    }

    if ($action === 'toggle_duty') {
        $status = $input['status'] ?? 'off';
        $lat = $input['latitude'] ?? '';
        $lng = $input['longitude'] ?? '';
        $locationData = [
            'employee_id' => $session['user_id'],
            'employee_name' => $session['name'],
            'latitude' => $lat, 'longitude' => $lng,
            'timestamp' => date('Y-m-d H:i:s'),
            'duty_status' => $status
        ];
        $result = updateOrAppendLocation(LOCATIONS_CSV, $session['user_id'], $locationData);
        if (!empty($lat) && !empty($lng)) {
            $historyRow = [
                'id' => getNextId(LOCATION_HISTORY_CSV, 'id'),
                'employee_id' => $session['user_id'],
                'employee_name' => $session['name'],
                'latitude' => $lat,
                'longitude' => $lng,
                'timestamp' => date('Y-m-d H:i:s')
            ];
            appendCSV(LOCATION_HISTORY_CSV, $historyRow);
        }
        echo json_encode(['success' => $result, 'status' => $status]);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';

    if ($action === 'get_all') {
        $locations = readCSV(LOCATIONS_CSV);
        echo json_encode(['success' => true, 'locations' => $locations]);
        exit;
    }

    if ($action === 'get_status') {
        $session = getSession();
        if ($session) {
            $locations = readCSV(LOCATIONS_CSV);
            foreach ($locations as $loc) {
                if ($loc['employee_id'] == $session['user_id']) {
                    echo json_encode(['success' => true, 'location' => $loc]);
                    exit;
                }
            }
        }
        echo json_encode(['success' => true, 'location' => null]);
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
