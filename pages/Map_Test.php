
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Del Carmen Auto Assist - Map Test</title>

    <!-- Leaflet CSS -->
    <link rel="stylesheet"
          href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

    <style>
        body {
            margin: 0;
            padding: 20px;
            font-family: Arial, sans-serif;
        }

        h2 {
            color: #168486;
        }

        #map {
            width: 100%;
            height: 500px;
            border-radius: 12px;
        }
    </style>
</head>

<body>

    <h2>Del Carmen Poblacion Auto Assist</h2>
    <p>Our Service Location Map</p>

    <!-- Map Container -->
    <div id="map"></div>

    <!-- Leaflet JavaScript -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <script>
        // Create map centered around Del Carmen, Siargao
        const map = L.map('map').setView(
            [9.7400, 125.9650],
            14
        );

        // Load OpenStreetMap
        L.tileLayer(
            'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
            {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }
        ).addTo(map);

        // Add location marker
        L.marker([9.7400, 125.9650])
            .addTo(map)
            .bindPopup('Del Carmen Poblacion')
            .openPopup();
    </script>

</body>
</html>
