
<?php

function getServicesFromFastAPI(): array
{
    // FastAPI endpoint
    $apiUrl = "http://127.0.0.1:8000/api/services";

    // Initialize cURL
    $ch = curl_init($apiUrl);

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);

    // Send HTTP GET request
    $response = curl_exec($ch);

    // Check for connection errors
    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);

        return [
            "success" => false,
            "message" => "FastAPI connection failed: " . $error,
            "data" => []
        ];
    }

    // Get HTTP status code
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    // Convert JSON response into PHP array
    $data = json_decode($response, true);

    if ($httpCode !== 200 || !is_array($data)) {
        return [
            "success" => false,
            "message" => "Unable to retrieve services from FastAPI.",
            "data" => []
        ];
    }

    // Return actual API response
    return [
        "success" => true,
        "message" => $data["message"] ?? "Services retrieved.",
        "data" => $data["data"] ?? []
    ];
}
