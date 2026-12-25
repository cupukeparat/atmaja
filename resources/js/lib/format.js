const nf = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
const nf2 = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });

export const rp = (n) => (Number(n) < 0 ? '− Rp ' : 'Rp ') + nf.format(Math.abs(Number(n) || 0));
export const num = (n, dec = 0) => (dec ? nf2 : nf).format(Number(n) || 0);
export const fx = (n, cur) => `${cur} ${nf2.format(Number(n) || 0)}`;
/** Ringkas: Rp 12,4 jt / Rp 1,25 M */
export const short = (n) => {
    const a = Math.abs(Number(n) || 0), s = Number(n) < 0 ? '− ' : '';
    if (a >= 1e9) return `${s}Rp ${(a / 1e9).toFixed(2).replace('.', ',')} M`;
    if (a >= 1e6) return `${s}Rp ${(a / 1e6).toFixed(1).replace('.', ',')} jt`;
    return s + 'Rp ' + nf.format(a);
};
const BL = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
export const months = BL;
export const date = (d) => {
    if (!d) return '—';
    const x = new Date(String(d).length <= 10 ? `${d}T00:00:00` : d);
    return isNaN(x) ? d : `${x.getDate()} ${BL[x.getMonth()]} ${x.getFullYear()}`;
};
export const datetime = (d) => {
    if (!d) return '—';
    const x = new Date(d);
    return `${date(d)}, ${String(x.getHours()).padStart(2, '0')}.${String(x.getMinutes()).padStart(2, '0')}`;
};
export const today = () => {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

export const STATUS = {
    // tagihan
    unpaid: ['Belum bayar', '#FDECEA', '#A3261B'], partial: ['Sebagian', '#FCF3DC', '#7A5200'], paid: ['Lunas', '#E5F4EC', '#17633D'], void: ['Batal', '#EEF1F5', '#3D4757'],
    // persetujuan / biaya
    pending: ['Menunggu', '#FCF3DC', '#7A5200'], approved: ['Disetujui', '#E5F4EC', '#17633D'], rejected: ['Ditolak', '#FDECEA', '#A3261B'],
    // dokumen
    none: ['Belum ada', '#EEF1F5', '#3D4757'], review: ['Menunggu review', '#FCF3DC', '#7A5200'], revision: ['Perlu revisi', '#FDECEA', '#A3261B'], verified: ['Terverifikasi', '#E5F4EC', '#17633D'],
    // link bayar
    expired: ['Kedaluwarsa', '#EEF1F5', '#3D4757'], failed: ['Gagal', '#FDECEA', '#A3261B'],
    // komisi kampus
    recognized: ['Diakui', '#E8F0FB', '#1F4F8A'], received: ['Diterima', '#E5F4EC', '#17633D'],
    // WA
    sent: ['Terkirim', '#E5F4EC', '#17633D'], logged: ['Dicatat (uji)', '#E8F0FB', '#1F4F8A'], queued: ['Antre', '#FCF3DC', '#7A5200'],
    // lead
    new: ['Baru', '#E8F0FB', '#1F4F8A'], contacted: ['Dihubungi', '#FCF3DC', '#7A5200'], consult: ['Konsultasi', '#F1ECFA', '#5B3FA0'], converted: ['Jadi siswa', '#E5F4EC', '#17633D'], lost: ['Batal', '#EEF1F5', '#3D4757'],
    // program/mitra
    active: ['Aktif', '#E5F4EC', '#17633D'], draft: ['Draf', '#EEF1F5', '#3D4757'], closed: ['Ditutup', '#EEF1F5', '#3D4757'], inactive: ['Nonaktif', '#EEF1F5', '#3D4757'],
};
