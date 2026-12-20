'use strict';

document.querySelectorAll('.chi-nhanh-module [data-material-select]').forEach(select => {
    select.addEventListener('change', () => select.form.requestSubmit());
});


const positionPanels = document.querySelectorAll('[data-map-position]');
if (positionPanels.length) {
    const css = document.createElement('link');
    css.rel = 'stylesheet';
    css.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
    document.head.append(css);

    const script = document.createElement('script');
    script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
    script.onload = () => positionPanels.forEach(panel => {
        const canvas = panel.querySelector('[data-map-canvas]');
        const status = panel.querySelector('[data-map-status]');
        const latitude = panel.querySelector('[name="viDo"]');
        const longitude = panel.querySelector('[name="kinhDo"]');
        const saved = latitude.value !== '' && longitude.value !== '';
        const center = saved ? [Number(latitude.value), Number(longitude.value)] : [10.7769, 106.7009];
        const map = L.map(canvas).setView(center, saved ? 17 : 12);
        const readOnly = panel.hasAttribute('data-map-readonly');
        const instruction = readOnly ? '' : saved
            ? 'Ghim đang ở vị trí đã lưu. Bấm điểm khác để đổi.'
            : 'Kéo hoặc phóng to bản đồ, rồi bấm đúng vị trí chi nhánh để đặt ghim.';
        status.textContent = instruction;
        const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            referrerPolicy: 'strict-origin-when-cross-origin',
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        }).addTo(map);
        tiles.on('tileerror', () => {
            status.textContent = 'Một phần bản đồ chưa tải được. Kiểm tra mạng rồi tải lại trang nếu chưa thấy vị trí.';
        });
        tiles.on('load', () => {
            if (status.textContent.startsWith('Một phần')) status.textContent = instruction;
        });
        let marker = saved ? L.marker(center).addTo(map) : null;
        if (readOnly) return;
        map.on('click', ({latlng}) => {
            const point = latlng.wrap();
            if (marker) marker.setLatLng(point);
            else marker = L.marker(point).addTo(map);
            latitude.value = point.lat.toFixed(7);
            longitude.value = point.lng.toFixed(7);
            status.textContent = 'Đã đặt ghim. Bấm lưu chi nhánh để ghi nhận vị trí.';
        });
    });
    script.onerror = () => positionPanels.forEach(panel => {
        panel.querySelector('[data-map-status]').textContent = 'Chưa tải được bản đồ. Kiểm tra kết nối rồi tải lại trang.';
        panel.querySelector('[data-map-canvas]').hidden = true;
    });
    document.head.append(script);
}
