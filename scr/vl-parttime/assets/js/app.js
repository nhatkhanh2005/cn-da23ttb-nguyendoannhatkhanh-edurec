document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile navigation toggle
    const navToggle = document.getElementById('navToggle');
    const mainNav = document.getElementById('mainNav');
    if (navToggle && mainNav) {
        navToggle.addEventListener('click', () => {
            mainNav.classList.toggle('open');
        });
    }

    // 2. Dynamic Ward dropdown by District (Vĩnh Long)
    const baseUrl = document.body.getAttribute('data-base-url') || '';
    document.querySelectorAll('select[data-ward-target]').forEach((districtSelect) => {
        const targetId = districtSelect.getAttribute('data-ward-target');
        const wardSelect = document.getElementById(targetId);
        if (!wardSelect) return;

        districtSelect.addEventListener('change', async () => {
            const districtId = districtSelect.value;
            const defaultLabel = wardSelect.getAttribute('data-default-label') || '-- Tất cả Phường/Xã --';
            wardSelect.innerHTML = `<option value="">${defaultLabel}</option>`;

            if (!districtId) return;

            try {
                const res = await fetch(`${baseUrl}/api/wards.php?district_id=${encodeURIComponent(districtId)}`);
                if (!res.ok) return;
                const data = await res.json();
                (data.wards || []).forEach((w) => {
                    const opt = document.createElement('option');
                    opt.value = w.id;
                    opt.textContent = w.name;
                    wardSelect.appendChild(opt);
                });
            } catch (err) {
                console.error('Lỗi tải danh sách Phường/Xã:', err);
            }
        });
    });
});
