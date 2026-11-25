import Alpine from 'alpinejs';
import './tema';
import './toast';

// Alpine dipakai untuk interaksi kecil (menu tema, toast, modal, stepper).
window.Alpine = Alpine;

// Modul tema dan toast mendaftarkan komponen/store lewat event ini, sebelum Alpine dimulai.
document.dispatchEvent(new CustomEvent('kriuk:daftar', { detail: { Alpine } }));

Alpine.start();
