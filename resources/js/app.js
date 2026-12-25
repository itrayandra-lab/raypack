import Alpine from 'alpinejs';
import Swal from 'sweetalert2';
import { registerForms } from './forms';

const toast = Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 3500, timerProgressBar: true });

function showFlash() {
    const node = document.getElementById('flash');
    if (!node) return;
    const flash = JSON.parse(node.textContent);
    node.remove();
    if (flash.error) Swal.fire('Gagal!', flash.error, 'error');
    else if (flash.ok) toast.fire({ icon: 'success', title: flash.ok });
    else if (flash.invalid) toast.fire({ icon: 'warning', title: flash.invalid });
}

// Ganti hanya isi halaman dan menu, tanpa memuat ulang seluruh dokumen.
async function swapPage(response) {
    const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
    const next = doc.getElementById('page');
    if (!next) {
        window.location.assign(response.url);
        return;
    }
    const samePage = response.url === window.location.href;
    document.getElementById('page').innerHTML = next.innerHTML;
    document.getElementById('nav').innerHTML = doc.getElementById('nav').innerHTML;
    document.title = doc.title;
    if (!samePage) {
        window.history.pushState({}, '', response.url);
        window.scrollTo(0, 0);
    }
    // Form di luar isi halaman (mis. tombol Keluar) ikut memakai token keamanan terbaru.
    const token = doc.querySelector('input[name="_token"]')?.value;
    if (token) document.querySelectorAll('input[name="_token"]').forEach((input) => (input.value = token));
    showFlash();
}

const errorMessages = {
    403: 'Anda tidak punya akses untuk aksi ini, atau status dokumen sudah berubah.',
    404: 'Data tidak ditemukan. Mungkin sudah dihapus.',
    413: 'File terlalu besar.',
    419: 'Sesi kedaluwarsa. Halaman akan dimuat ulang.',
};

async function confirmAction(form) {
    if (form.hasAttribute('data-delete')) {
        const result = await Swal.fire({
            title: 'Apakah Anda yakin?',
            text: 'Data yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#b23a48',
            cancelButtonColor: '#6b665f',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal',
        });
        return result.isConfirmed;
    }
    // Pembatalan wajib menyebut alasan; alasan ikut dikirim bersama form.
    if (form.hasAttribute('data-reason')) {
        const result = await Swal.fire({
            title: 'Batalkan pembayaran?',
            text: 'Tulis alasannya. Catatan pembayaran tetap tersimpan sebagai batal.',
            icon: 'warning',
            input: 'text',
            inputAttributes: { maxlength: 200, 'aria-label': 'Alasan' },
            inputValidator: (value) => (value.trim() ? undefined : 'Alasan wajib diisi.'),
            showCancelButton: true,
            confirmButtonColor: '#b23a48',
            confirmButtonText: 'Ya, batalkan',
            cancelButtonText: 'Tidak',
        });
        if (result.isConfirmed) form.elements.reason.value = result.value.trim();
        return result.isConfirmed;
    }
    if (form.dataset.confirm) {
        const result = await Swal.fire({
            title: 'Lanjutkan?',
            text: form.dataset.confirm,
            icon: form.hasAttribute('data-danger') ? 'warning' : 'question',
            showCancelButton: true,
            confirmButtonColor: form.hasAttribute('data-danger') ? '#b23a48' : '#0f2747',
            confirmButtonText: 'Ya, lanjutkan',
            cancelButtonText: 'Batal',
        });
        return result.isConfirmed;
    }
    return true;
}

// Semua form POST dikirim lewat AJAX dengan tombol loading.
document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (event.defaultPrevented || form.getAttribute('method')?.toUpperCase() !== 'POST' || form.hasAttribute('data-native')) return;
    event.preventDefault();
    if (form.dataset.busy) return;
    form.dataset.busy = '1';

    const button = event.submitter;
    let original = null;
    try {
        if (!(await confirmAction(form))) return;
        const body = new FormData(form);
        if (button) {
            original = button.innerHTML;
            button.disabled = true;
            button.innerHTML = '<span class="size-4 animate-spin rounded-full border-2 border-current border-t-transparent"></span> Memproses...';
        }
        const response = await fetch(form.getAttribute('action'), {
            method: 'POST',
            body,
            headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
        });
        if (!response.ok) {
            await Swal.fire('Gagal!', errorMessages[response.status] ?? 'Terjadi kesalahan. Coba lagi.', 'error');
            if (response.status === 419) window.location.reload();
            return;
        }
        await swapPage(response);
    } catch (error) {
        console.error(error);
        Swal.fire('Gagal!', 'Koneksi bermasalah. Coba lagi.', 'error');
    } finally {
        delete form.dataset.busy;
        if (button && original !== null) {
            button.disabled = false;
            button.innerHTML = original;
        }
    }
});

window.addEventListener('popstate', () => window.location.reload());

registerForms(Alpine);
window.Alpine = Alpine;
Alpine.start();
showFlash();
