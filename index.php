<?php require 'config.php'; require 'includes/header.php'; $logged = ($_SESSION['role'] ?? '') === 'user'; $demoLocation = ($_GET['demo_location'] ?? '') === 'marwadi'; ?>
<section class="hero text-center text-white py-5"><div class="container">
<h1 class="fw-bold display-5">Vehicle broke down? <span class="text-amber">Help is within 5 km.</span></h1>
<p class="lead">Use GPS or search any place to find nearby mechanics and spare-parts shops.</p>
<button class="btn btn-amber btn-lg" onclick="locate()"><i class="fa-solid fa-location-crosshairs"></i> Detect my location</button>
</div></section>
<div class="container my-4">
<form id="locationSearch" class="input-group mb-2">
<input id="placeQuery" class="form-control" type="search" placeholder="Search a city, address, or landmark" aria-label="Search a location" required>
<button id="searchButton" class="btn btn-navy" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
</form>
<div class="btn-group mb-3" id="flt"><button class="btn btn-outline-dark active" data-f="All">All</button>
<button class="btn btn-outline-dark" data-f="Bike"><i class="fa-solid fa-motorcycle"></i> Bike</button>
<button class="btn btn-outline-dark" data-f="Car"><i class="fa-solid fa-car"></i> Car</button></div>
<div class="provider-layout">
<div class="provider-map-column"><div id="map" aria-label="Map showing the selected location and OnWay providers"></div></div>
<aside class="provider-results-column"><div id="list" class="list-scroll"><p class="text-muted">Detect your location or search a Gujarat city to see providers within 5 km.</p></div></aside>
</div></div>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const logged = <?= json_encode($logged) ?>, demoLocation = <?= json_encode($demoLocation) ?>, $ = id => document.getElementById(id);
const map = L.map('map').setView([22.3676011, 70.7970918], 13), pins = L.layerGroup().addTo(map);
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {attribution: '&copy; OpenStreetMap contributors'}).addTo(map);
let mapResizeTimer;
window.addEventListener('resize', () => {
  clearTimeout(mapResizeTimer);
  mapResizeTimer = setTimeout(() => map.invalidateSize({pan: false}), 150);
});
let data = null, f = 'All', pos = null, locationName = 'Selected location', searchVersion = 0;
const requestRadiusKm = 5;
const e = s => String(s).replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';');

async function loadNearby(lat, lng, label) {
  const version = ++searchVersion;
  pos = [lat, lng];
  locationName = label;
  document.cookie = `lat=${lat};path=/`;
  document.cookie = `lng=${lng};path=/`;
  $('locationStatus').textContent = `Searching for providers within 5 km of ${label}...`;

  try {
    const response = await fetch(`api/nearby.php?lat=${encodeURIComponent(lat)}&lng=${encodeURIComponent(lng)}`);
    const result = await response.json();
    if (!Array.isArray(result.mechanics) || !Array.isArray(result.shops)) {
      throw new Error(result.error || `Provider search failed (${response.status}).`);
    }
    if (version !== searchVersion) return;
    data = result;
    const googleError = typeof result.google_error === 'string' ? result.google_error : '';
    $('locationStatus').textContent = googleError
      ? `Showing approved OnWay providers within 5 km of ${label}. ${googleError}`
      : `Showing OnWay providers and Google Maps listings within 5 km of ${label}.`;
    render();
  } catch (error) {
    console.error('Nearby provider search failed:', error);
    if (version !== searchVersion) return;
    $('locationStatus').textContent = 'Could not load providers near this location. Please try again.';
  }
}

function locate() {
  if (!navigator.geolocation) {
    $('locationStatus').textContent = 'This browser does not support location detection.';
    return;
  }
  navigator.geolocation.getCurrentPosition(p => {
    loadNearby(p.coords.latitude, p.coords.longitude, 'your current location');
  }, error => {
    const message = error.code === error.PERMISSION_DENIED
      ? 'Location permission was denied. Allow location access or search for a place.'
      : 'Could not detect your location. Try again or search for a place.';
    $('locationStatus').textContent = message;
  }, {enableHighAccuracy: true, timeout: 15000});
}

const card = (x, btn) => `<div class="card p-3 mb-2 shadow-sm ${x.source === 'google' ? 'google-place-card' : ''}"><div class="d-flex justify-content-between">
  <div><b>${e(x.name)}</b><br><small class="text-muted">${x.source === 'google' ? '<span class="google-maps-attribution" translate="no">Google Maps</span> listing · confirm before visiting' : `${e(x.vehicle_type)} &bull; <i class="fa-solid fa-star text-amber"></i> ${e(x.rating)}`}</small>
  ${x.address ? `<br><small class="text-muted">${e(x.address)}</small>` : ''}</div>
  <span class="badge bg-dark align-self-start">${(+x.dist).toFixed(1)} km away</span></div>
  <div class="mt-2 d-flex flex-wrap gap-2">${x.phone ? `<a class="btn btn-sm btn-amber" href="tel:${e(x.phone)}"><i class="fa-solid fa-phone"></i> Call Now</a>` : ''}${btn}</div></div>`;
const mark = (x, c) => L.circleMarker([x.lat, x.lng], {color: c, radius: 9, fillOpacity: .9}).addTo(pins).bindPopup(e(x.name));
const directions = x => `<a class="btn btn-sm btn-outline-dark" target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat=${x.lat}&mlon=${x.lng}#map=16/${x.lat}/${x.lng}">Directions</a>`;
const googleDirections = x => `<a class="btn btn-sm btn-outline-dark" target="_blank" rel="noopener" href="${e(x.google_maps_uri)}">View on Google Maps</a>`;

function render() {
  pins.clearLayers();
  map.setView(pos, 14);
  L.marker(pos).addTo(pins).bindPopup(`<b>${e(locationName)}</b>`).openPopup();
  L.circle(pos, {radius: requestRadiusKm * 1000, color: '#FF9800', fillOpacity: .05}).addTo(pins);
  const isVisible = item => f == 'All' || item.vehicle_type == 'Both' || item.vehicle_type == f;
  const ms = data.mechanics.filter(isVisible);
  const shops = data.shops.filter(isVisible);
  const registeredMechanics = ms.filter(m => m.source !== 'google');
  const googleMechanics = ms.filter(m => m.source === 'google');
  const registeredShops = shops.filter(s => s.source !== 'google');
  const googleShops = shops.filter(s => s.source === 'google');
  let h = `<h6 class="fw-bold"><i class="fa-solid fa-wrench text-amber"></i> OnWay mechanics (${registeredMechanics.length})</h6>`;
  if (!registeredMechanics.length) h += `<p class="text-muted">No approved OnWay mechanics within ${requestRadiusKm} km.</p>`;
  registeredMechanics.forEach(m => { h += card(m, `<button class="btn btn-sm btn-navy" onclick="req(${m.id})">Request mechanic</button>${directions(m)}`); mark(m, '#FF9800'); });
  h += `<h6 class="fw-bold mt-3"><i class="fa-solid fa-store text-amber"></i> OnWay parts shops (${registeredShops.length})</h6>`;
  if (!registeredShops.length) h += `<p class="text-muted">No approved OnWay parts shops within ${requestRadiusKm} km.</p>`;
  registeredShops.forEach(s => { h += card(s, `<a class="btn btn-sm btn-navy" href="parts.php">Order parts</a>${directions(s)}`); mark(s, '#0B1F3A'); });
  h += `<h6 class="fw-bold mt-3"><i class="fa-solid fa-wrench text-amber"></i> Google Maps mechanics (${googleMechanics.length})</h6>`;
  if (!googleMechanics.length) h += `<p class="text-muted small">${data.google_error ? e(data.google_error) : `No Google Maps mechanic listings found within ${requestRadiusKm} km.`}</p>`;
  googleMechanics.forEach(m => { h += card(m, googleDirections(m)); });
  h += `<h6 class="fw-bold mt-3"><i class="fa-solid fa-store text-amber"></i> Google Maps parts shops (${googleShops.length})</h6>`;
  if (!googleShops.length) h += `<p class="text-muted small">${data.google_error ? e(data.google_error) : `No Google Maps parts shop listings found within ${requestRadiusKm} km.`}</p>`;
  googleShops.forEach(s => { h += card(s, googleDirections(s)); });
  $('list').innerHTML = h;
}

let lastGeocodeAt = 0;
$('locationSearch').addEventListener('submit', async event => {
  event.preventDefault();
  const query = $('placeQuery').value.trim();
  if (!query) return;
  const wait = 1000 - (Date.now() - lastGeocodeAt);
  if (wait > 0) await new Promise(resolve => setTimeout(resolve, wait));
  lastGeocodeAt = Date.now();
  $('searchButton').disabled = true;
  $('locationStatus').textContent = 'Searching for that place...';
  try {
    const response = await fetch(`https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&countrycodes=in&viewbox=68.0,24.8,74.6,20.0&bounded=1&q=${encodeURIComponent(query)}`, {headers: {Accept: 'application/json'}});
    if (!response.ok) throw new Error(`Location search failed (${response.status}).`);
    const places = await response.json();
    if (!places.length) {
      $('locationStatus').textContent = 'No matching place found. Try a nearby city, address, or landmark.';
      return;
    }
    await loadNearby(Number(places[0].lat), Number(places[0].lon), places[0].display_name);
  } catch (error) {
    console.error('Location search failed:', error);
    $('locationStatus').textContent = 'Location search is temporarily unavailable. Try GPS or search again later.';
  } finally {
    $('searchButton').disabled = false;
  }
});

async function req(id) {
  if (!logged) return location.href = 'login.php';
  const issue = prompt('Describe the problem (e.g. flat tyre, engine stalled):'); if (!issue) return;
  const r = await fetch('request.php', {method: 'POST', body: new URLSearchParams({mechanic_id: id, issue})});
  if (r.ok) location.href = 'track.php';
  else alert(await r.text() || 'The repair request could not be sent. Please try again.');
}
document.querySelectorAll('#flt button').forEach(b => b.onclick = () => {
  document.querySelector('#flt .active').classList.remove('active'); b.classList.add('active'); f = b.dataset.f; if (data) render();
});
if (demoLocation) loadNearby(22.3676011, 70.7970918, 'Marwadi University demo location');
</script>
<footer class="road-footer" aria-label="OnWay road animation">
  <div class="road-sky">
    <span class="road-cloud road-cloud-one"></span>
    <span class="road-cloud road-cloud-two"></span>
  </div>
  <div class="road-strip">
    <div class="road-vehicle" aria-label="Moving red car">
      <svg viewBox="0 0 120 62" role="img" aria-label="Red car">
        <defs>
          <linearGradient id="roadCarRed" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#ff5a4e"/>
            <stop offset=".55" stop-color="#d62828"/>
            <stop offset="1" stop-color="#981818"/>
          </linearGradient>
        </defs>
        <path d="M18 36l9-16c2-4 6-6 10-6h39c5 0 9 2 12 6l10 16 12 3c5 1 8 5 8 10v4H6v-5c0-6 5-11 12-12z" fill="url(#roadCarRed)" stroke="#8d1717" stroke-width="2"/>
        <path d="M35 18h18v17H27l5-13c1-2 2-4 3-4zm22 0h17c4 0 7 2 9 5l7 12H57z" fill="#b9d9ed" stroke="#851616" stroke-width="2"/>
        <path d="M57 18v17" stroke="#851616" stroke-width="2"/>
        <rect x="8" y="39" width="11" height="7" rx="3" fill="#fff1aa"/>
        <rect x="102" y="39" width="10" height="7" rx="3" fill="#ff3b30"/>
        <rect x="58" y="38" width="12" height="3" rx="1.5" fill="#fff" opacity=".75"/>
        <circle cx="33" cy="50" r="10" fill="#202124"/>
        <circle cx="33" cy="50" r="5" fill="#aeb8c2"/>
        <circle cx="33" cy="50" r="2" fill="#4b5156"/>
        <circle cx="91" cy="50" r="10" fill="#202124"/>
        <circle cx="91" cy="50" r="5" fill="#aeb8c2"/>
        <circle cx="91" cy="50" r="2" fill="#4b5156"/>
      </svg>
    </div>
  </div>
</footer>
<?php require 'includes/footer.php'; ?>
