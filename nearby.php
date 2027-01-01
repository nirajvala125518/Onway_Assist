<?php
require '../config.php';
header('Content-Type: application/json');

$lat = filter_var($_GET['lat'] ?? null, FILTER_VALIDATE_FLOAT);
$lng = filter_var($_GET['lng'] ?? null, FILTER_VALIDATE_FLOAT);
if ($lat === false || $lng === false || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
    http_response_code(400);
    echo json_encode(['error' => 'A valid latitude and longitude are required.']);
    exit;
}

$demoProviderEmails = [
    'mech1@onway.com', 'mech2@onway.com', 'mech3@onway.com', 'mech4@onway.com', 'mech5@onway.com', 'mech6@onway.com',
    'shop1@onway.com', 'shop2@onway.com', 'shop3@onway.com',
    'campus-m1@onway.com', 'campus-m2@onway.com', 'campus-m3@onway.com',
    'campus-s1@onway.com', 'campus-s2@onway.com'
];
$emailPlaceholders = implode(',', array_fill(0, count($demoProviderEmails), '?'));

$providersNear = static function ($role) use ($lat, $lng, $demoProviderEmails, $emailPlaceholders) {
    $sql = "SELECT id,name,phone,vehicle_type,rating,lat,lng,
                   (6371*ACOS(LEAST(1,COS(RADIANS(?))*COS(RADIANS(lat))*COS(RADIANS(lng)-RADIANS(?))+SIN(RADIANS(?))*SIN(RADIANS(lat))))) AS dist
            FROM users
            WHERE role=? AND approved=1 AND email NOT IN ($emailPlaceholders)
            HAVING dist<=5
            ORDER BY dist";
    $types = 'ddds' . str_repeat('s', count($demoProviderEmails));
    return array_map(static function ($provider) {
        $provider['source'] = 'registered';
        return $provider;
    }, rows(q($sql, $types, $lat, $lng, $lat, $role, ...$demoProviderEmails)));
};

function googlePlacesRequest($url, array $payload, $apiKey)
{
    if (!function_exists('curl_init')) {
        return ['result' => null, 'error' => 'The PHP cURL extension is not enabled.'];
    }

    $curl = curl_init($url);
    if ($curl === false) {
        return ['result' => null, 'error' => 'Could not initialize the Google Places request.'];
    }

    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'X-Goog-Api-Key: ' . $apiKey,
            'X-Goog-FieldMask: places.displayName,places.formattedAddress,places.location,places.nationalPhoneNumber,places.googleMapsUri'
        ],
        CURLOPT_POSTFIELDS => json_encode($payload)
    ]);

    $body = curl_exec($curl);
    if ($body === false) {
        $error = curl_error($curl);
        curl_close($curl);
        error_log('Google Places request failed: ' . $error);
        return ['result' => null, 'error' => 'Google Places could not be reached from the server.'];
    }

    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    $result = json_decode($body, true);
    if ($status < 200 || $status >= 300 || !is_array($result)) {
        $apiMessage = is_array($result) ? ($result['error']['message'] ?? 'Invalid response') : 'Invalid JSON response';
        error_log('Google Places returned HTTP ' . $status . ': ' . $apiMessage);
        return ['result' => null, 'error' => 'Google Places search failed. Check the API key, Places API access, and billing.'];
    }

    return ['result' => $result, 'error' => null];
}

function distanceKm($lat1, $lng1, $lat2, $lng2)
{
    $toRadians = static function ($degrees) {
        return $degrees * M_PI / 180;
    };
    $dLat = $toRadians($lat2 - $lat1);
    $dLng = $toRadians($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2 + cos($toRadians($lat1)) * cos($toRadians($lat2)) * sin($dLng / 2) ** 2;
    return 6371 * 2 * asin(min(1, sqrt($a)));
}

function normalizeGooglePlaces(array $places, $kind, $lat, $lng)
{
    $normalized = [];
    foreach ($places as $place) {
        $point = $place['location'] ?? [];
        if (!isset($point['latitude'], $point['longitude']) ||
            !is_numeric($point['latitude']) || !is_numeric($point['longitude'])) {
            continue;
        }

        $placeLat = (float) $point['latitude'];
        $placeLng = (float) $point['longitude'];
        if ($placeLat < -90 || $placeLat > 90 || $placeLng < -180 || $placeLng > 180) {
            continue;
        }
        $distance = distanceKm($lat, $lng, $placeLat, $placeLng);
        if ($distance > 5) {
            continue;
        }

        $name = trim($place['displayName']['text'] ?? '');
        $mapsUri = $place['googleMapsUri'] ?? '';
        if ($name === '' || !is_string($mapsUri) || strpos($mapsUri, 'https://') !== 0) {
            continue;
        }

        $normalized[] = [
            'name' => $name,
            'phone' => $place['nationalPhoneNumber'] ?? '',
            'vehicle_type' => 'Both',
            'dist' => round($distance, 2),
            'address' => $place['formattedAddress'] ?? '',
            'google_maps_uri' => $mapsUri,
            'source' => 'google',
            'kind' => $kind
        ];
    }

    usort($normalized, static function ($a, $b) {
        return $a['dist'] <=> $b['dist'];
    });
    return $normalized;
}

$mechanics = $providersNear('mechanic');
$shops = $providersNear('shop');
$googleError = null;
$apiKey = trim((string) getenv('GOOGLE_MAPS_API_KEY'));

if ($apiKey === '') {
    $googleError = 'Google Places is not configured on the server. Set GOOGLE_MAPS_API_KEY to enable real nearby listings.';
    http_response_code(503);
} else {
    $nearbyResult = googlePlacesRequest('https://places.googleapis.com/v1/places:searchNearby', [
        'includedTypes' => ['car_repair', 'tire_shop'],
        'maxResultCount' => 20,
        'languageCode' => 'en',
        'locationRestriction' => [
            'circle' => [
                'center' => ['latitude' => (float) $lat, 'longitude' => (float) $lng],
                'radius' => 5000
            ]
        ]
    ], $apiKey);

    $latDelta = 5000 / 111320;
    $lngDelta = 5000 / (111320 * max(abs(cos(deg2rad((float) $lat))), 0.01));
    $partsResult = googlePlacesRequest('https://places.googleapis.com/v1/places:searchText', [
        'textQuery' => 'auto parts store',
        'regionCode' => 'IN',
        'maxResultCount' => 20,
        'locationRestriction' => [
            'rectangle' => [
                'low' => [
                    'latitude' => max(-90, (float) $lat - $latDelta),
                    'longitude' => max(-180, (float) $lng - $lngDelta)
                ],
                'high' => [
                    'latitude' => min(90, (float) $lat + $latDelta),
                    'longitude' => min(180, (float) $lng + $lngDelta)
                ]
            ]
        ]
    ], $apiKey);

    if ($nearbyResult['error'] !== null) {
        $googleError = $nearbyResult['error'];
    } else {
        $mechanics = array_merge($mechanics, normalizeGooglePlaces($nearbyResult['result']['places'] ?? [], 'mechanic', $lat, $lng));
    }

    if ($partsResult['error'] !== null) {
        $googleError = $googleError === null ? $partsResult['error'] : $googleError . ' ' . $partsResult['error'];
    } else {
        $shops = array_merge($shops, normalizeGooglePlaces($partsResult['result']['places'] ?? [], 'shop', $lat, $lng));
    }

    if ($googleError !== null) {
        http_response_code(502);
    }
}

echo json_encode([
    'mechanics' => $mechanics,
    'shops' => $shops,
    'google_error' => $googleError
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
