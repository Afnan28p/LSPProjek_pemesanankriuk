import Alpine from 'alpinejs';
import './tema';
import './toast';
import './keranjang';

// Alpine dipakai untuk interaksi kecil (menu tema, toast, modal, keranjang).
window.Alpine = Alpine;

// Modul tema, toast, dan keranjang mendaftarkan komponen/store lewat event ini, sebelum Alpine dimulai.
document.dispatchEvent(new CustomEvent('kriuk:daftar', { detail: { Alpine } }));

Alpine.start();
