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
    unpaid: ['Belum bayar', 'var(--danger-soft)', 'var(--danger)'], partial: ['Sebagian', 'var(--warning-soft)', 'var(--warning)'], paid: ['Lunas', 'var(--success-soft)', 'var(--success)'], void: ['Batal', 'var(--surface-200)', 'var(--ink-muted)'],
    // persetujuan / biaya
    pending: ['Menunggu', 'var(--warning-soft)', 'var(--warning)'], approved: ['Disetujui', 'var(--success-soft)', 'var(--success)'], rejected: ['Ditolak', 'var(--danger-soft)', 'var(--danger)'],
    // dokumen
    none: ['Belum ada', 'var(--surface-200)', 'var(--ink-muted)'], review: ['Menunggu review', 'var(--warning-soft)', 'var(--warning)'], revision: ['Perlu revisi', 'var(--danger-soft)', 'var(--danger)'], verified: ['Terverifikasi', 'var(--success-soft)', 'var(--success)'],
    // link bayar
    expired: ['Kedaluwarsa', 'var(--surface-200)', 'var(--ink-muted)'], failed: ['Gagal', 'var(--danger-soft)', 'var(--danger)'],
    // komisi kampus
    recognized: ['Diakui', 'var(--info-soft)', 'var(--info)'], received: ['Diterima', 'var(--success-soft)', 'var(--success)'],
    // WA
    sent: ['Terkirim', 'var(--info-soft)', 'var(--info)'], delivered: ['Diterima', 'var(--success-soft)', 'var(--success)'], read: ['Dibaca', 'var(--success-soft)', 'var(--success)'], logged: ['Dicatat (uji)', 'var(--info-soft)', 'var(--info)'], queued: ['Antre', 'var(--warning-soft)', 'var(--warning)'],
    // lead
    new: ['Baru', 'var(--info-soft)', 'var(--info)'], contacted: ['Dihubungi', 'var(--warning-soft)', 'var(--warning)'], consult: ['Konsultasi', 'var(--brand-soft)', 'var(--brand)'], converted: ['Jadi siswa', 'var(--success-soft)', 'var(--success)'], lost: ['Batal', 'var(--surface-200)', 'var(--ink-muted)'],
    // program/mitra
    active: ['Aktif', 'var(--success-soft)', 'var(--success)'], draft: ['Draf', 'var(--surface-200)', 'var(--ink-muted)'], closed: ['Ditutup', 'var(--surface-200)', 'var(--ink-muted)'], inactive: ['Nonaktif', 'var(--surface-200)', 'var(--ink-muted)'],
};
