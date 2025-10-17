<?php
require_once 'db_connect.php';
header('Content-Type: application/json');

$response = [
    'success' => false,
    'election_status' => 'not_configured',
    'data' => null
];

try {
    // 1. Check Election Status
    $stmt_status = $conn->query("SELECT setting_value FROM election_settings WHERE setting_key = 'election_status'");
    $status_row = $stmt_status->fetch(PDO::FETCH_ASSOC);
    $election_status = $status_row ? $status_row['setting_value'] : 'not_started';
    $response['election_status'] = $election_status;

    if ($election_status !== 'finished') {
        $response['success'] = true;
        echo json_encode($response);
        exit;
    }

    // 2. Fetch ALL necessary data in one go
    $sql = "SELECT 
                c.id as candidate_id, 
                c.name as candidate_name, 
                c.party as party_name,
                c.party_logo_path,
                u.gender,
                u.region,
                TIMESTAMPDIFF(YEAR, u.dob, CURDATE()) as age
            FROM votes v
            JOIN users u ON v.user_id = u.id
            JOIN candidates c ON v.candidate_id = c.id
            WHERE u.status = 'verified'";

    $stmt = $conn->query($sql);
    $all_votes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 3. Initialize data structures
    $candidates_map = [];
    $regions_list = [];
    $results = ['overall' => []];

    $init_template = [
        'by_candidate' => [],
        'by_gender' => ['male' => [], 'female' => []],
        'by_age' => ['18-30' => [], '31-60' => [], '61+' => []]
    ];

    // 4. Process every single vote into the structured array
    foreach ($all_votes as $vote) {
        $cid = $vote['candidate_id'];
        $region = empty($vote['region']) ? 'Unknown' : $vote['region'];
        $gender = $vote['gender'];
        $age = (int)$vote['age'];

        // A. Build candidate map
        if (!isset($candidates_map[$cid])) {
            $candidates_map[$cid] = [
                'name' => $vote['candidate_name'],
                'party' => $vote['party_name'],
                'logo' => $vote['party_logo_path']
            ];
        }

        // B. Build unique regions list
        if (!in_array($region, $regions_list)) {
            $regions_list[] = $region;
        }

        // C. Initialize structures if they don't exist
        if (!isset($results['overall'])) $results['overall'] = $init_template;
        if (!isset($results[$region])) $results[$region] = $init_template;

        // D. Increment counts for each candidate
        @$results['overall']['by_candidate'][$cid]++;
        @$results[$region]['by_candidate'][$cid]++;
        
        @$results['overall']['by_gender'][$gender][$cid]++;
        @$results[$region]['by_gender'][$gender][$cid]++;

        $age_group = '';
        if ($age >= 18 && $age <= 30) $age_group = '18-30';
        elseif ($age >= 31 && $age <= 60) $age_group = '31-60';
        else $age_group = '61+';
        
        @$results['overall']['by_age'][$age_group][$cid]++;
        @$results[$region]['by_age'][$age_group][$cid]++;
    }
    
    sort($regions_list);
    $response['success'] = true;
    $response['data'] = [
        'candidates' => $candidates_map,
        'regions' => $regions_list,
        'results' => $results
    ];

} catch (PDOException $e) {
    http_response_code(500);
    $response['message'] = 'Database error: ' . $e->getMessage();
}

echo json_encode($response);
?>