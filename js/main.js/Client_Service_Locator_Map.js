
document.addEventListener("DOMContentLoaded", function () {

  // Approximate location of Del Carmen Poblacion
  const poblacion = [9.8694, 125.9718];

  // Create the interactive map
  const map = L.map("map", {
    zoomControl: true,
    scrollWheelZoom: true
  }).setView(poblacion, 16);

  // Load street-map tiles from OpenStreetMap





  // Add a marker to the approximate town-center location
  const marker = L.marker(poblacion).addTo(map);

  marker.bindPopup(`
    <div style="text-align:center">
      <strong>Del Carmen Poblacion</strong><br>
      Del Carmen, Surigao del Norte<br>
      <small>Siargao Island, Philippines</small>
    </div>
  `);

  // Show the location information when the map opens
  marker.openPopup();

  // Reset the map to the original town-center view
  document.getElementById("resetMap").addEventListener(
    "click",
    function () {
      map.setView(poblacion, 16);
      marker.openPopup();
    }
  );

  // Fix map sizing if the browser layout changes
  window.addEventListener("resize", function () {
    map.invalidateSize();
  });

});
