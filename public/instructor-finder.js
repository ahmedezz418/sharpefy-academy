/**
 * Afiidah Platform — Spec 009 WP7 Interactive Instructor Finder (Leaflet + OpenStreetMap)
 * Loaded ONLY on the Instructor Finder page so other pages pay zero bytes for Leaflet.
 */
(function () {
    function initInstructorFinder() {
        var mapEl = document.getElementById('af-instructor-map');
        var dataEl = document.getElementById('af-instructor-finder-data');
        if (!mapEl || !window.L) return;

        var payload = { instructors: [], locale: document.documentElement.lang || 'ar' };
        if (dataEl) {
            try {
                payload = JSON.parse(dataEl.textContent || '{}');
            } catch (e) {
                console.warn('Could not parse instructor finder JSON', e);
            }
        }

        var instructors = Array.isArray(payload.instructors) ? payload.instructors : [];
        var map = window.L.map(mapEl, {
            center: [28.0, 25.0],
            zoom: 3,
            scrollWheelZoom: false,
        });

        window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 12,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>',
        }).addTo(map);

        var markersLayer = window.L.layerGroup().addTo(map);
        var markerById = {};

        function createPinIcon(count, active) {
            var badge = count > 1 ? '<span class="af-map-pin__count">' + count + '</span>' : '';
            var cls = 'af-map-pin' + (active ? ' af-map-pin--active' : '');
            return window.L.divIcon({
                className: 'af-map-pin-wrap',
                html: '<div class="' + cls + '"><span class="af-map-pin__dot"></span>' + badge + '</div>',
                iconSize: [38, 38],
                iconAnchor: [19, 34],
                popupAnchor: [0, -30],
            });
        }

        function escapeHtml(str) {
            return String(str || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function renderMarkers(filtered) {
            markersLayer.clearLayers();
            markerById = {};
            var bounds = [];

            filtered.forEach(function (inst, idx) {
                var lat = parseFloat(inst.lat);
                var lng = parseFloat(inst.lng);
                if (isNaN(lat) || isNaN(lng)) return;

                // Slight jitter if multiple instructors share identical city centre coordinates
                var jitterLat = lat + ((idx % 3) - 1) * 0.012;
                var jitterLng = lng + (Math.floor(idx / 3) % 3 - 1) * 0.012;

                var marker = window.L.marker([jitterLat, jitterLng], {
                    icon: createPinIcon(1, false),
                });

                var popupHtml =
                    '<div class="af-map-popup">' +
                    '<div class="af-map-popup__name">' + escapeHtml(inst.name) + '</div>' +
                    '<div class="af-map-popup__headline">' + escapeHtml(inst.headline) + '</div>' +
                    '<div class="af-map-popup__city">' + escapeHtml(inst.city_label) + '</div>' +
                    (inst.profile_url
                        ? '<a class="af-map-popup__link" href="' + escapeHtml(inst.profile_url) + '">' + escapeHtml(inst.cta_label || 'View Profile') + '</a>'
                        : '') +
                    '</div>';

                marker.bindPopup(popupHtml);
                marker.on('click', function () {
                    highlightCard(inst.id);
                });

                markersLayer.addLayer(marker);
                markerById[String(inst.id)] = marker;
                bounds.push([jitterLat, jitterLng]);
            });

            if (bounds.length === 1) {
                map.setView(bounds[0], 6);
            } else if (bounds.length > 1) {
                map.fitBounds(bounds, { padding: [40, 40], maxZoom: 6 });
            }
        }

        function highlightCard(id) {
            var cards = document.querySelectorAll('[data-instructor-card]');
            cards.forEach(function (card) {
                var isMatch = card.getAttribute('data-instructor-card') === String(id);
                card.classList.toggle('af-inst-card--active', isMatch);
                if (isMatch) {
                    card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            });
        }

        function focusInstructorOnMap(id) {
            var marker = markerById[String(id)];
            if (marker) {
                var ll = marker.getLatLng();
                map.setView(ll, Math.max(map.getZoom(), 6), { animate: true });
                marker.openPopup();
            }
            highlightCard(id);
        }

        // Bind card clicks and "Focus on map" buttons
        document.querySelectorAll('[data-focus-instructor]').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                var id = btn.getAttribute('data-focus-instructor');
                var layout = document.getElementById('af-finder-layout');
                if (layout && window.innerWidth < 900) {
                    layout.setAttribute('data-mobile-view', 'map');
                    setTimeout(function () {
                        map.invalidateSize();
                        focusInstructorOnMap(id);
                    }, 150);
                } else {
                    focusInstructorOnMap(id);
                }
            });
        });

        // Mobile Map / List View Toggle
        var layoutEl = document.getElementById('af-finder-layout');
        var toggleBtns = document.querySelectorAll('[data-view-toggle]');
        toggleBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var mode = btn.getAttribute('data-view-toggle');
                toggleBtns.forEach(function (b) {
                    b.classList.toggle('is-active', b === btn);
                });
                if (layoutEl) {
                    layoutEl.setAttribute('data-mobile-view', mode);
                }
                if (mode === 'map') {
                    setTimeout(function () {
                        map.invalidateSize();
                    }, 120);
                }
            });
        });

        // Instant Client-Side + URL Filter Sync
        var qInput = document.getElementById('af-filter-q');
        var catSelect = document.getElementById('af-filter-category');
        var langSelect = document.getElementById('af-filter-language');
        var citySelect = document.getElementById('af-filter-city');
        var sortSelect = document.getElementById('af-filter-sort');
        var countEl = document.getElementById('af-finder-count');

        function applyFilters() {
            var q = (qInput ? qInput.value : '').trim().toLowerCase();
            var cat = catSelect ? catSelect.value : '';
            var lang = langSelect ? langSelect.value : '';
            var city = citySelect ? citySelect.value : '';

            var visibleInstructors = [];
            var cards = Array.from(document.querySelectorAll('[data-instructor-card]'));

            cards.forEach(function (card) {
                var id = card.getAttribute('data-instructor-card');
                var cName = (card.getAttribute('data-name') || '').toLowerCase();
                var cCats = (card.getAttribute('data-categories') || '').split(',');
                var cLangs = (card.getAttribute('data-languages') || '').split(',');
                var cCity = card.getAttribute('data-city') || '';

                var matchQ = !q || cName.indexOf(q) !== -1;
                var matchCat = !cat || cCats.indexOf(cat) !== -1;
                var matchLang = !lang || cLangs.indexOf(lang) !== -1;
                var matchCity = !city || cCity === city;

                var show = matchQ && matchCat && matchLang && matchCity;
                card.style.display = show ? '' : 'none';

                if (show) {
                    var found = instructors.find(function (item) {
                        return String(item.id) === String(id);
                    });
                    if (found) visibleInstructors.push(found);
                }
            });

            if (sortSelect && sortSelect.value) {
                var listParent = document.getElementById('af-instructor-list');
                if (listParent) {
                    cards.sort(function (a, b) {
                        if (sortSelect.value === 'exp') {
                            return Number(b.getAttribute('data-exp') || 0) - Number(a.getAttribute('data-exp') || 0);
                        }
                        return (a.getAttribute('data-name') || '').localeCompare(b.getAttribute('data-name') || '');
                    });
                    cards.forEach(function (c) {
                        listParent.appendChild(c);
                    });
                }
            }

            if (countEl) {
                countEl.textContent = String(visibleInstructors.length);
            }

            renderMarkers(visibleInstructors);
        }

        [qInput, catSelect, langSelect, citySelect, sortSelect].forEach(function (el) {
            if (!el) return;
            el.addEventListener('input', applyFilters);
            el.addEventListener('change', applyFilters);
        });

        renderMarkers(instructors);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initInstructorFinder);
    } else {
        initInstructorFinder();
    }
})();

