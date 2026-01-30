<?php
error_reporting(0);
ini_set('display_errors', 0);

header("Content-Type: application/json");

define('API_URL', "https://draw.ar-lottery01.com/WinGo/WinGo_1M/GetHistoryIssuePage.json?ts=" . time());
define('SAVE_FILE', __DIR__ . "/WinGo_1M.json"); // Fixed: use __DIR__

// ----- Load saved history -----
$savedList = [];
if (file_exists(SAVE_FILE)) {
    $history = json_decode(file_get_contents(SAVE_FILE), true);
    $savedList = $history['data']['list'] ?? [];
}

// Create a set of existing issueNumbers for fast lookup
$existingIssues = array_column($savedList, 'issueNumber');
$existingIssues = array_flip($existingIssues); // O(1) lookup

// ----- Fetch LIVE API result -----
$ch = curl_init(API_URL);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
$apiResponse = curl_exec($ch);
curl_close($ch);

$apiData = json_decode($apiResponse, true);
$liveList = $apiData["data"]["list"] ?? [];

// ----- Merge new items (avoid duplicates) -----
foreach ($liveList as $item) {
    $issue = $item["issueNumber"] ?? null;
    if ($issue && !isset($existingIssues[$issue])) {
        $savedList[] = $item;
        $existingIssues[$issue] = true; // prevent duplicate in same run
    }
}

// ----- Sort DESC by issueNumber (assuming newer = higher number) -----
usort($savedList, function($a, $b) {
    return strcmp($b['issueNumber'], $a['issueNumber']); // descending
});

// ----- Keep ONLY latest 1000 records -----
$savedList = array_slice($savedList, 0, 1000);

// ----- Build final structure -----
$finalData = [
    "total_record" => count($savedList),
    "data" => [
        "list" => $savedList
    ]
];

// ----- Save to file -----
file_put_contents(SAVE_FILE, json_encode($finalData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

// ----- Output the stored latest 1000 (not just live!) -----
echo json_encode($finalData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
?>
