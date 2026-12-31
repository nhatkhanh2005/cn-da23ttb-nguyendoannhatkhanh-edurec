/* ============================================================================
   VL-PartTime Vĩnh Long — Leaflet Map Helpers
   ============================================================================ */
window.VLMap = (() => {
    const REGION_CENTERS = {
        '1': { lat: 10.2508, lng: 105.9718, zoom: 13, name: 'Khu vực Vĩnh Long' },
        '2': { lat: 10.2433, lng: 106.3756, zoom: 12, name: 'Khu vực Bến Tre' },
        '3': { lat: 9.9347, lng: 106.3453, zoom: 12, name: 'Khu vực Trà Vinh' },
    };

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function haversineKm(lat1, lng1, lat2, lng2) {
        const R = 6371;
        const toRad = (d) => (d * Math.PI) / 180;
        const dLat = toRad(lat2 - lat1);
        const dLng = toRad(lng2 - lng1);
        const a =
            Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
            Math.sin(dLng / 2) * Math.sin(dLng / 2);
        return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    function addOsmTiles(map) {
        if (typeof L === 'undefined') return false;
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors',
        }).addTo(map);
        return true;
    }

    function formatDistance(km) {
        return km < 1 ? `${Math.round(km * 1000)} m` : `${km.toFixed(1)} km`;
    }

    // 1. Employer Map Picker (post-job.php / profile.php)
    function initPicker(opts) {
        const container = document.getElementById(opts.mapId);
        if (!container || typeof L === 'undefined') return;

        const latInput = document.getElementById(opts.latInputId);
        const lngInput = document.getElementById(opts.lngInputId);
        const coordBadge = document.getElementById(opts.coordBadgeId);
        const addressInput = document.getElementById(opts.addressInputId);
        const districtSelect = document.getElementById(opts.districtSelectId);
        const wardSelect = document.getElementById(opts.wardSelectId);
        const geocodeBtn = document.getElementById(opts.geocodeBtnId);
        const gpsBtn = document.getElementById(opts.gpsBtnId);
        const clearBtn = document.getElementById(opts.clearBtnId);
        const statusEl = document.getElementById(opts.statusId);

        const initialLat = parseFloat(latInput?.value || '');
        const initialLng = parseFloat(lngInput?.value || '');
        const hasInitial = Number.isFinite(initialLat) && Number.isFinite(initialLng);

        const regionKey = districtSelect?.value || '1';
        const fallbackCenter = REGION_CENTERS[regionKey] || REGION_CENTERS['1'];

        const map = L.map(container).setView(
            hasInitial ? [initialLat, initialLng] : [fallbackCenter.lat, fallbackCenter.lng],
            hasInitial ? 15 : fallbackCenter.zoom
        );
        addOsmTiles(map);

        let marker = null;

        function setStatus(msg, isError = false) {
            if (!statusEl) return;
            statusEl.textContent = msg;
            statusEl.style.color = isError ? 'var(--danger)' : 'var(--text-muted)';
        }

        function setPin(lat, lng, pan = true) {
            const fixedLat = Number(lat).toFixed(6);
            const fixedLng = Number(lng).toFixed(6);
            if (latInput) latInput.value = fixedLat;
            if (lngInput) lngInput.value = fixedLng;
            if (coordBadge) coordBadge.textContent = `${fixedLat}, ${fixedLng}`;

            if (!marker) {
                marker = L.marker([lat, lng], { draggable: true }).addTo(map);
                marker.on('dragend', () => {
                    const pos = marker.getLatLng();
                    setPin(pos.lat, pos.lng, false);
                    setStatus('Đã cập nhật vị trí ghim theo thao tác kéo thả.');
                });
            } else {
                marker.setLatLng([lat, lng]);
            }
            if (pan) {
                map.setView([lat, lng], Math.max(map.getZoom(), 15));
            }
        }

        function clearPin() {
            if (marker) {
                map.removeLayer(marker);
                marker = null;
            }
            if (latInput) latInput.value = '';
            if (lngInput) lngInput.value = '';
            if (coordBadge) coordBadge.textContent = 'Chưa chọn ghim';
            setStatus('Đã xóa ghim vị trí trên bản đồ.');
        }

        if (hasInitial) {
            setPin(initialLat, initialLng, false);
        }

        map.on('click', (e) => {
            setPin(e.latlng.lat, e.latlng.lng, false);
            setStatus('Đã ghim vị trí nơi làm việc tại điểm vừa chọn.');
        });

        if (districtSelect) {
            districtSelect.addEventListener('change', () => {
                if (marker) return;
                const c = REGION_CENTERS[districtSelect.value] || REGION_CENTERS['1'];
                map.setView([c.lat, c.lng], c.zoom);
            });
        }

        if (clearBtn) {
            clearBtn.addEventListener('click', clearPin);
        }

        if (gpsBtn) {
            gpsBtn.addEventListener('click', () => {
                if (!navigator.geolocation) {
                    setStatus('Trình duyệt không hỗ trợ định vị GPS.', true);
                    return;
                }
                setStatus('Đang lấy tọa độ GPS hiện tại...');
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        setPin(pos.coords.latitude, pos.coords.longitude, true);
                        setStatus('Đã ghim đúng vị trí hiện tại của bạn.');
                    },
                    () => setStatus('Không thể truy cập GPS. Bạn hãy bấm trực tiếp lên bản đồ để ghim vị trí.', true),
                    { enableHighAccuracy: true, timeout: 8000 }
                );
            });
        }

        if (geocodeBtn) {
            geocodeBtn.addEventListener('click', async () => {
                const addr = (addressInput?.value || '').trim();
                const wardName = wardSelect?.options[wardSelect.selectedIndex]?.text || '';
                const parts = [addr];
                if (wardName && !wardName.startsWith('--')) parts.push(wardName);
                parts.push('Vĩnh Long, Việt Nam');
                const query = parts.filter(Boolean).join(', ');

                setStatus('Đang tìm vị trí theo địa chỉ...');
                try {
                    const res = await fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(query)}`);
                    const data = await res.json();
                    if (Array.isArray(data) && data.length > 0) {
                        setPin(parseFloat(data[0].lat), parseFloat(data[0].lon), true);
                        setStatus('Đã tìm thấy vị trí gần đúng. Bạn có thể kéo ghim để chỉnh chính xác hơn.');
                    } else {
                        setStatus('Không tìm thấy địa chỉ chi tiết trên bản đồ. Hãy bấm trực tiếp lên bản đồ để ghim thủ công.', true);
                    }
                } catch {
                    setStatus('Không kết nối được dịch vụ tìm địa chỉ. Hãy bấm trực tiếp lên bản đồ để ghim vị trí.', true);
                }
            });
        }
    }

    // 2. Job Detail Map & Directions (job-detail.php)
    function initJobDetailMap(opts) {
        const container = document.getElementById(opts.mapId);
        if (!container || typeof L === 'undefined') return;

        const lat = parseFloat(opts.lat);
        const lng = parseFloat(opts.lng);
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;

        const map = L.map(container).setView([lat, lng], 15);
        addOsmTiles(map);

        const marker = L.marker([lat, lng]).addTo(map);
        marker.bindPopup(
            `<strong>${escapeHtml(opts.title)}</strong><br>` +
            `<span>${escapeHtml(opts.company)}</span><br>` +
            `<small>${escapeHtml(opts.address)}</small>`
        ).openPopup();

        const calcBtn = document.getElementById(opts.calcBtnId);
        const distInfo = document.getElementById(opts.distInfoId);
        let userMarker = null;
        let lineLayer = null;

        if (calcBtn) {
            calcBtn.addEventListener('click', () => {
                if (!navigator.geolocation) {
                    if (distInfo) distInfo.textContent = 'Trình duyệt không hỗ trợ GPS.';
                    return;
                }
                if (distInfo) distInfo.textContent = 'Đang xác định vị trí của bạn...';
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        const uLat = pos.coords.latitude;
                        const uLng = pos.coords.longitude;
                        const km = haversineKm(uLat, uLng, lat, lng);

                        if (userMarker) map.removeLayer(userMarker);
                        if (lineLayer) map.removeLayer(lineLayer);

                        userMarker = L.circleMarker([uLat, uLng], {
                            radius: 8,
                            color: '#1d4ed8',
                            fillColor: '#3b82f6',
                            fillOpacity: 0.9,
                            weight: 2,
                        }).addTo(map).bindPopup('Vị trí của bạn');

                        lineLayer = L.polyline([[uLat, uLng], [lat, lng]], {
                            color: '#0f766e',
                            dashArray: '6, 6',
                            weight: 2.5,
                        }).addTo(map);

                        map.fitBounds([[uLat, uLng], [lat, lng]], { padding: [40, 40] });
                        if (distInfo) {
                            distInfo.innerHTML = `Khoảng cách đường chim bay từ bạn đến nơi làm việc: <strong>${escapeHtml(formatDistance(km))}</strong>`;
                        }
                    },
                    () => {
                        if (distInfo) distInfo.textContent = 'Không lấy được vị trí GPS của bạn. Bạn có thể bấm "Chỉ đường Google Maps" bên dưới.';
                    },
                    { enableHighAccuracy: true, timeout: 8000 }
                );
            });
        }
    }

    // 3. Jobs Explorer Map (jobs.php)
    function initJobsExplorerMap(opts) {
        const container = document.getElementById(opts.mapId);
        if (!container || typeof L === 'undefined') return;

        const jobs = Array.isArray(opts.jobs) ? opts.jobs : [];
        const fallback = REGION_CENTERS[opts.districtId || '1'] || REGION_CENTERS['1'];

        const map = L.map(container).setView([fallback.lat, fallback.lng], fallback.zoom);
        addOsmTiles(map);

        const bounds = [];
        jobs.forEach((job) => {
            const lat = parseFloat(job.latitude);
            const lng = parseFloat(job.longitude);
            if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;

            bounds.push([lat, lng]);
            const m = L.marker([lat, lng]).addTo(map);
            const verifiedBadge = job.verified ? ' <span style="color:#15803d;font-weight:700;">Đã xác thực</span>' : '';
            const dirUrl = `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(lat + ',' + lng)}`;
            m.bindPopup(
                `<div style="min-width:210px;font-family:inherit;">` +
                `<div style="font-weight:700;margin-bottom:3px;"><a href="${escapeHtml(job.url)}">${escapeHtml(job.title)}</a></div>` +
                `<div style="font-size:12px;color:#475569;margin-bottom:4px;">${escapeHtml(job.company)}${verifiedBadge}</div>` +
                `<div style="font-size:12px;font-weight:700;color:#d97706;margin-bottom:4px;">${escapeHtml(job.salary)}</div>` +
                `<div style="font-size:12px;color:#334155;margin-bottom:6px;">${escapeHtml(job.address)}</div>` +
                `<div style="display:flex;gap:8px;font-size:12px;">` +
                `<a href="${escapeHtml(job.url)}" style="font-weight:600;">Xem chi tiết</a> &bull; ` +
                `<a href="${escapeHtml(dirUrl)}" target="_blank" rel="noopener" style="font-weight:600;">Chỉ đường</a>` +
                `</div></div>`
            );
        });

        if (bounds.length > 0) {
            map.fitBounds(bounds, { padding: [36, 36], maxZoom: 14 });
        }

        const nearBtn = document.getElementById(opts.nearBtnId);
        const nearStatus = document.getElementById(opts.nearStatusId);
        let userMarker = null;

        if (nearBtn) {
            nearBtn.addEventListener('click', () => {
                if (!navigator.geolocation) {
                    if (nearStatus) nearStatus.textContent = 'Trình duyệt không hỗ trợ GPS.';
                    return;
                }
                if (nearStatus) nearStatus.textContent = 'Đang xác định vị trí của bạn...';
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        const uLat = pos.coords.latitude;
                        const uLng = pos.coords.longitude;
                        if (userMarker) map.removeLayer(userMarker);

                        userMarker = L.circleMarker([uLat, uLng], {
                            radius: 9,
                            color: '#1d4ed8',
                            fillColor: '#3b82f6',
                            fillOpacity: 0.9,
                            weight: 2,
                        }).addTo(map).bindPopup('<strong>Vị trí hiện tại của bạn</strong>').openPopup();

                        let nearest = null;
                        document.querySelectorAll('[data-job-lat][data-job-lng]').forEach((el) => {
                            const jLat = parseFloat(el.getAttribute('data-job-lat'));
                            const jLng = parseFloat(el.getAttribute('data-job-lng'));
                            if (!Number.isFinite(jLat) || !Number.isFinite(jLng)) return;
                            const km = haversineKm(uLat, uLng, jLat, jLng);
                            const badge = el.querySelector('.distance-badge');
                            if (badge) {
                                badge.textContent = `Cách bạn ${formatDistance(km)}`;
                                badge.style.display = 'inline-flex';
                            }
                            if (!nearest || km < nearest.km) {
                                nearest = { km, title: el.getAttribute('data-job-title') || '' };
                            }
                        });

                        map.setView([uLat, uLng], 13);
                        if (nearStatus) {
                            nearStatus.innerHTML = nearest
                                ? `Đã định vị! Việc làm gần bạn nhất: <strong>${escapeHtml(nearest.title)}</strong> (${escapeHtml(formatDistance(nearest.km))}).`
                                : 'Đã ghim vị trí của bạn lên bản đồ.';
                        }
                    },
                    () => {
                        if (nearStatus) nearStatus.textContent = 'Không thể truy cập GPS. Vui lòng cấp quyền vị trí hoặc chọn trực tiếp trên bản đồ.';
                    },
                    { enableHighAccuracy: true, timeout: 8000 }
                );
            });
        }

        return map;
    }

    return {
        initPicker,
        initJobDetailMap,
        initJobsExplorerMap,
    };
})();
