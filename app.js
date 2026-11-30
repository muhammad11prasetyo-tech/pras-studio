const API_URL = 'api.php';
const STUDIO_META = {
    name: 'Pras Studio',
    address: 'Karang Rejo RT 3 RW 3, Sidomukti, Kota Salatiga',
    waDisplay: '083120030782',
    waIntl: '6283120030782',
};

const ROOM_PRICES = {
    reguler: 100000,
    vip: 200000,
    vvip: 300000,
};

function formatRupiah(amount) {
    return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
}

function showAlert(message, type = 'info') {
    const box = document.getElementById('alertBox');
    if (!box) {
        alert(message);
        return;
    }

    const styles = {
        success: 'rounded-xl bg-emerald-500/15 border border-emerald-500/40 p-4 text-sm text-emerald-200',
        error: 'rounded-xl bg-red-500/15 border border-red-500/40 p-4 text-sm text-red-200',
        info: 'rounded-xl bg-amber-500/15 border border-amber-500/40 p-4 text-sm text-amber-200',
    };

    box.className = styles[type] || styles.info;
    box.textContent = message;
    box.classList.remove('hidden');
}

function hideAlert() {
    const box = document.getElementById('alertBox');
    if (box) box.classList.add('hidden');
}

function selectRoom(roomKey) {
    const select = document.getElementById('room_type');
    if (select && ROOM_PRICES[roomKey]) {
        select.value = roomKey;
        recalcTotal();
    }
}

function recalcTotal() {
    const roomSelect = document.getElementById('room_type');
    const durationInput = document.getElementById('duration_hours');
    const totalEl = document.getElementById('total_display');
    if (!roomSelect || !durationInput || !totalEl) return;

    const rate = ROOM_PRICES[roomSelect.value] || 100000;
    const hours = Math.max(1, parseInt(durationInput.value, 10) || 1);
    totalEl.textContent = formatRupiah(rate * hours);
}

function renderTicket(booking) {
    const section = document.getElementById('tiketKonfirmasi');
    if (!section || !booking) return;

    const waDisplay = booking.wa_admin_display || STUDIO_META.waDisplay;
    const waIntl = booking.wa_admin_intl || STUDIO_META.waIntl;
    const address = booking.studio_address || STUDIO_META.address;

    const waMessage =
        `Halo Admin Pras Studio (${waDisplay}), saya ingin konfirmasi reservasi *${booking.booking_code}* ` +
        `a.n *${booking.customer_name}* (${String(booking.room_type).toUpperCase()}) pada tanggal ` +
        `${booking.booking_date} jam ${booking.start_time} selama ${booking.duration_hours} jam. ` +
        `Total Bayar Cash: ${formatRupiah(booking.total_price)}. Lokasi: ${address}.`;

    const waUrl = `https://wa.me/${waIntl}?text=${encodeURIComponent(waMessage)}`;

    section.innerHTML = `
        <div class="rounded-2xl bg-emerald-950/40 border border-emerald-500/40 p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-bold text-emerald-300">Tiket Reservasi: ${booking.booking_code}</h2>
                <span class="text-xs font-semibold px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-200 border border-emerald-500/30">
                    Pembayaran Cash di Tempat
                </span>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 text-sm text-zinc-200">
                <div class="p-3 rounded-xl bg-zinc-950/70 border border-zinc-800">
                    <span class="text-xs text-zinc-400 block">Pemesan</span>
                    <strong>${booking.customer_name}</strong>
                </div>
                <div class="p-3 rounded-xl bg-zinc-950/70 border border-zinc-800">
                    <span class="text-xs text-zinc-400 block">Ruangan</span>
                    <strong class="uppercase text-amber-300">${booking.room_type}</strong>
                </div>
                <div class="p-3 rounded-xl bg-zinc-950/70 border border-zinc-800">
                    <span class="text-xs text-zinc-400 block">Jadwal Main</span>
                    <strong>${booking.booking_date} • ${booking.start_time} (${booking.duration_hours} jam)</strong>
                </div>
                <div class="p-3 rounded-xl bg-zinc-950/70 border border-zinc-800">
                    <span class="text-xs text-zinc-400 block">Total Tunai (Cash)</span>
                    <strong class="text-amber-400">${formatRupiah(booking.total_price)}</strong>
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                <p class="text-xs text-zinc-400">
                    Konfirmasi ke WhatsApp Admin: <strong class="text-zinc-200">${waDisplay}</strong> • Pembayaran Cash saat tiba di studio.
                </p>
                <a href="${waUrl}" target="_blank" rel="noopener noreferrer"
                    class="inline-block px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-zinc-950 font-semibold text-sm transition">
                    Konfirmasi ke WA ${waDisplay}
                </a>
            </div>
        </div>
    `;
    section.classList.remove('hidden');
    section.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function renderBookedSlots(slots) {
    const container = document.getElementById('bookedSlotsList');
    if (!container) return;

    if (!Array.isArray(slots) || slots.length === 0) {
        container.innerHTML = '<p class="text-sm text-zinc-400">Belum ada jadwal aktif. Semua slot masih kosong.</p>';
        return;
    }

    container.innerHTML = slots
        .map(
            (slot) => `
            <div class="p-3 rounded-xl bg-zinc-950 border border-zinc-800 text-xs space-y-1">
                <div class="flex items-center justify-between font-semibold">
                    <span class="uppercase text-amber-300">Ruang ${slot.room_type}</span>
                    <span class="text-zinc-300">${slot.booking_date}</span>
                </div>
                <div class="text-zinc-400">
                    Pukul ${slot.start_time} (${slot.duration_hours} jam) • ${String(slot.status).toUpperCase()}
                </div>
            </div>
        `
        )
        .join('');
}

async function loadBookedSlots() {
    try {
        const res = await fetch(`${API_URL}?scope=active`);
        const data = await res.json();
        if (res.ok && data.ok) {
            renderBookedSlots(data.slots || []);
        }
    } catch (err) {
        console.error('Gagal memuat jadwal aktif:', err);
    }
}

async function handleBookingSubmit(event) {
    event.preventDefault();
    hideAlert();

    const form = event.target;
    const payload = {
        action: 'create_booking',
        customer_name: form.customer_name.value.trim(),
        whatsapp: form.whatsapp.value.trim(),
        room_type: form.room_type.value,
        booking_date: form.booking_date.value,
        start_time: form.start_time.value,
        duration_hours: parseInt(form.duration_hours.value, 10),
        notes: form.notes ? form.notes.value.trim() : '',
    };

    try {
        const res = await fetch(API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
        });
        const data = await res.json();

        if (!res.ok || !data.ok) {
            showAlert(data.message || 'Gagal menyimpan reservasi.', 'error');
            return;
        }

        showAlert(data.message || 'Reservasi berhasil dibuat.', 'success');
        renderTicket(data.booking);
        await loadBookedSlots();
        form.reset();
        if (form.booking_date) {
            form.booking_date.value = new Date().toISOString().split('T')[0];
        }
        if (form.duration_hours) {
            form.duration_hours.value = 2;
        }
        recalcTotal();
    } catch (err) {
        showAlert('Terjadi kesalahan jaringan saat menghubungi server.', 'error');
    }
}

// --- Fungsi Panel Admin (jika elemen admin ada di halaman) ---
function openAdminModal() {
    const modal = document.getElementById('adminModal');
    if (modal) modal.classList.remove('hidden');
}

function closeAdminModal() {
    const modal = document.getElementById('adminModal');
    if (modal) modal.classList.add('hidden');
}

async function handleAdminLogin(event) {
    event.preventDefault();
    const form = event.target;
    const pin = form.pin.value;

    try {
        const res = await fetch(API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'admin_login', pin }),
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
            showAlert(data.message || 'PIN Admin salah.', 'error');
            return;
        }
        closeAdminModal();
        await loadAdminData();
    } catch (err) {
        showAlert('Gagal login admin.', 'error');
    }
}

async function handleAdminLogout() {
    await fetch(API_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'admin_logout' }),
    });
    const panel = document.getElementById('adminPanel');
    if (panel) panel.classList.add('hidden');
    showAlert('Anda telah keluar dari Panel Admin.', 'info');
}

async function updateBookingStatus(id, status) {
    const res = await fetch(API_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'update_status', id, status }),
    });
    const data = await res.json();
    showAlert(data.message || 'Status diperbarui.', data.ok ? 'success' : 'error');
    if (data.ok) await loadAdminData();
}

async function deleteBooking(id) {
    if (!confirm('Hapus reservasi ini?')) return;
    const res = await fetch(API_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'delete', id }),
    });
    const data = await res.json();
    showAlert(data.message || 'Reservasi dihapus.', data.ok ? 'success' : 'error');
    if (data.ok) {
        await loadAdminData();
        await loadBookedSlots();
    }
}

async function loadAdminData() {
    const panel = document.getElementById('adminPanel');
    const tbody = document.getElementById('adminBookingsBody');
    if (!panel || !tbody) return;

    try {
        const res = await fetch(`${API_URL}?scope=admin`);
        if (res.status === 401) return;
        const data = await res.json();
        if (!res.ok || !data.ok) return;

        panel.classList.remove('hidden');
        const totalEl = document.getElementById('statTotal');
        const pendingEl = document.getElementById('statPending');
        const cashEl = document.getElementById('statCash');
        if (totalEl) totalEl.textContent = data.stats?.total ?? 0;
        if (pendingEl) pendingEl.textContent = data.stats?.pending ?? 0;
        if (cashEl) cashEl.textContent = formatRupiah(data.stats?.cash_revenue ?? 0);

        const list = data.bookings || [];
        tbody.innerHTML = list
            .map(
                (b) => `
                <tr class="border-t border-zinc-800">
                    <td class="p-3 font-mono text-xs">${b.booking_code}</td>
                    <td class="p-3">${b.customer_name}<br><span class="text-xs text-zinc-400">${b.whatsapp}</span></td>
                    <td class="p-3 uppercase font-semibold text-amber-300">${b.room_type}</td>
                    <td class="p-3 text-xs">${b.booking_date}<br>${b.start_time} (${b.duration_hours}j)</td>
                    <td class="p-3 font-semibold">${formatRupiah(b.total_price)}</td>
                    <td class="p-3 text-xs uppercase">${b.status}</td>
                    <td class="p-3">
                        <div class="flex items-center gap-2">
                            <select onchange="updateBookingStatus(${b.id}, this.value)" class="rounded bg-zinc-950 border border-zinc-700 text-xs px-2 py-1">
                                ${['pending', 'confirmed', 'completed', 'cancelled']
                                    .map((st) => `<option value="${st}" ${b.status === st ? 'selected' : ''}>${st}</option>`)
                                    .join('')}
                            </select>
                            <button type="button" onclick="deleteBooking(${b.id})" class="px-2 py-1 rounded bg-red-500/20 text-red-300 text-xs">Hapus</button>
                        </div>
                    </td>
                </tr>
            `
            )
            .join('');
    } catch (err) {
        console.error('Gagal memuat data admin:', err);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    recalcTotal();
    loadBookedSlots();
    loadAdminData();

    const bookingForm = document.getElementById('bookingForm');
    if (bookingForm) bookingForm.addEventListener('submit', handleBookingSubmit);

    const adminLoginForm = document.getElementById('adminLoginForm');
    if (adminLoginForm) adminLoginForm.addEventListener('submit', handleAdminLogin);
});