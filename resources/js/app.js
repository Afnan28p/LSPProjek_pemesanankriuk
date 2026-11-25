import Alpine from 'alpinejs';
import './tema';
import './toast';
import './gerak';
import './keranjang';
import './pesanan';
import './pembayaran';
import './admin';
import './menu-admin';

// Alpine dipakai untuk interaksi kecil (menu tema, toast, modal, keranjang).
window.Alpine = Alpine;

// Modul tema, toast, keranjang, dan pantau pesanan mendaftarkan komponen/store lewat event ini, sebelum Alpine dimulai.
document.dispatchEvent(new CustomEvent('kriuk:daftar', { detail: { Alpine } }));

Alpine.start();
