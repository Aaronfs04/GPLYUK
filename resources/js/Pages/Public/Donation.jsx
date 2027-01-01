import React from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';

export default function Donation({ paymentConfig = {}, events = [], recentDonations = [], preselected = {} }) {
    const { auth, flash } = usePage().props;

    const { data, setData, post, processing, errors, reset } = useForm({
        type: preselected.type || 'donation',
        event_id: preselected.event_id ? String(preselected.event_id) : '',
        donor_name: auth?.user?.name || '',
        donor_email: auth?.user?.email || '',
        donor_wa: auth?.user?.phone_number || '',
        is_anonymous: false,
        amount: '',
        message: '',
        proof_file: null,
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        post(route('donations.store'), {
            forceFormData: true,
            onSuccess: () => reset('amount', 'message', 'proof_file', 'is_anonymous'),
        });
    };

    const formatRupiah = (num) =>
        new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(num || 0);

    return (
        <div className="min-h-screen bg-[#FAF8F5] text-gray-800">
            <Head title="Donasi & Pembayaran Tiket — GPL Yuk!" />

            <header className="bg-white border-b border-gray-200 sticky top-0 z-20">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
                    <Link href={route('home')} className="font-bold text-lg text-[#1B4D3E]">
                        GPL Yuk!
                    </Link>
                    <nav className="flex items-center gap-5 text-sm font-medium text-gray-600">
                        <Link href={route('about')} className="hover:text-[#1B4D3E]">Tentang Kami</Link>
                        <Link href={route('events.index')} className="hover:text-[#1B4D3E]">Kegiatan</Link>
                        <Link href={route('org-structure.index')} className="hover:text-[#1B4D3E]">Struktur Org</Link>
                        <Link href={route('articles.index')} className="hover:text-[#1B4D3E]">Artikel</Link>
                        <Link href={route('gallery.index')} className="hover:text-[#1B4D3E]">Galeri</Link>
                    </nav>
                </div>
            </header>

            <main className="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                <div className="text-center mb-10">
                    <h1 className="text-3xl font-bold text-[#1B4D3E]">Donasi Program & Pembayaran Tiket</h1>
                    <p className="text-sm text-gray-600 mt-2 max-w-2xl mx-auto">
                        Transfer melalui rekening resmi atau QRIS statis Green Planet Leaders, lalu unggah bukti transfer untuk verifikasi manual oleh Admin.
                    </p>
                </div>

                {flash?.success && (
                    <div className="mb-6 rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                        {flash.success}
                    </div>
                )}
                {flash?.error && (
                    <div className="mb-6 rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-800">
                        {flash.error}
                    </div>
                )}

                <div className="grid grid-cols-1 lg:grid-cols-5 gap-8">
                    <div className="lg:col-span-2 space-y-6">
                        <div className="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                            <h2 className="text-lg font-bold text-[#1B4D3E] mb-4">Instruksi Pembayaran Resmi</h2>
                            <div className="space-y-3 text-sm">
                                <div className="p-3 bg-[#E8F5E9] rounded-lg">
                                    <p className="text-xs uppercase font-semibold text-[#1B4D3E]">Transfer Bank</p>
                                    <p className="font-bold text-gray-900 mt-1">{paymentConfig.bank_name}</p>
                                    <p className="font-mono text-lg font-bold text-[#1B4D3E]">{paymentConfig.bank_account}</p>
                                    <p className="text-xs text-gray-700">a.n. {paymentConfig.bank_holder}</p>
                                </div>

                                {paymentConfig.qris_url ? (
                                    <div className="p-3 border border-gray-200 rounded-lg text-center">
                                        <p className="text-xs uppercase font-semibold text-gray-600 mb-2">QRIS Statis GPL</p>
                                        <img
                                            src={paymentConfig.qris_url}
                                            alt="QRIS Green Planet Leaders"
                                            className="mx-auto max-h-60 rounded border"
                                        />
                                    </div>
                                ) : (
                                    <p className="text-xs text-gray-500">
                                        QRIS resmi dapat diperbarui oleh Admin melalui halaman manajemen transaksi.
                                    </p>
                                )}
                            </div>
                        </div>

                        <div className="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                            <h3 className="text-sm font-bold text-gray-900 mb-3">Transparansi Donasi Terverifikasi</h3>
                            {recentDonations.length === 0 ? (
                                <p className="text-xs text-gray-500">Belum ada transaksi terverifikasi.</p>
                            ) : (
                                <ul className="divide-y divide-gray-100 text-xs">
                                    {recentDonations.map((d) => (
                                        <li key={d.id} className="py-2.5 flex justify-between gap-2">
                                            <div>
                                                <p className="font-semibold text-gray-900">{d.donor_name}</p>
                                                {d.event_title && <p className="text-gray-500">{d.event_title}</p>}
                                                {d.message && <p className="text-gray-600 italic mt-0.5">"{d.message}"</p>}
                                            </div>
                                            <span className="font-bold text-[#1B4D3E] whitespace-nowrap">
                                                {formatRupiah(d.amount)}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>
                    </div>

                    <div className="lg:col-span-3">
                        <form onSubmit={handleSubmit} className="bg-white rounded-xl border border-gray-200 p-6 sm:p-8 shadow-sm space-y-5">
                            <h2 className="text-lg font-bold text-gray-900">Formulir Konfirmasi Transfer</h2>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label className="block text-sm font-medium text-gray-700 mb-1">Tipe Transaksi *</label>
                                    <select
                                        value={data.type}
                                        onChange={(e) => setData('type', e.target.value)}
                                        className="w-full rounded-lg border-gray-300 text-sm focus:border-[#1B4D3E] focus:ring-[#1B4D3E]"
                                    >
                                        <option value="donation">Donasi Program Kerja</option>
                                        <option value="event_ticket">Pembayaran Tiket Kegiatan</option>
                                    </select>
                                    {errors.type && <p className="text-xs text-red-600 mt-1">{errors.type}</p>}
                                </div>

                                <div>
                                    <label className="block text-sm font-medium text-gray-700 mb-1">
                                        Program / Kegiatan {data.type === 'event_ticket' ? '*' : '(Opsional)'}
                                    </label>
                                    <select
                                        value={data.event_id}
                                        onChange={(e) => setData('event_id', e.target.value)}
                                        required={data.type === 'event_ticket'}
                                        className="w-full rounded-lg border-gray-300 text-sm focus:border-[#1B4D3E] focus:ring-[#1B4D3E]"
                                    >
                                        <option value="">-- Umum / Tidak Spesifik --</option>
                                        {events.map((ev) => (
                                            <option key={ev.id} value={ev.id}>
                                                {ev.title} {Number(ev.price) > 0 ? `(${formatRupiah(ev.price)})` : ''}
                                            </option>
                                        ))}
                                    </select>
                                    {errors.event_id && <p className="text-xs text-red-600 mt-1">{errors.event_id}</p>}
                                </div>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label className="block text-sm font-medium text-gray-700 mb-1">Nama Pengirim *</label>
                                    <input
                                        type="text"
                                        value={data.donor_name}
                                        onChange={(e) => setData('donor_name', e.target.value)}
                                        required
                                        className="w-full rounded-lg border-gray-300 text-sm focus:border-[#1B4D3E] focus:ring-[#1B4D3E]"
                                    />
                                    {errors.donor_name && <p className="text-xs text-red-600 mt-1">{errors.donor_name}</p>}
                                </div>

                                <div>
                                    <label className="block text-sm font-medium text-gray-700 mb-1">Email *</label>
                                    <input
                                        type="email"
                                        value={data.donor_email}
                                        onChange={(e) => setData('donor_email', e.target.value)}
                                        required
                                        className="w-full rounded-lg border-gray-300 text-sm focus:border-[#1B4D3E] focus:ring-[#1B4D3E]"
                                    />
                                    {errors.donor_email && <p className="text-xs text-red-600 mt-1">{errors.donor_email}</p>}
                                </div>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label className="block text-sm font-medium text-gray-700 mb-1">Nomor WhatsApp *</label>
                                    <input
                                        type="text"
                                        placeholder="081234567890"
                                        value={data.donor_wa}
                                        onChange={(e) => setData('donor_wa', e.target.value)}
                                        required
                                        className="w-full rounded-lg border-gray-300 text-sm focus:border-[#1B4D3E] focus:ring-[#1B4D3E]"
                                    />
                                    {errors.donor_wa && <p className="text-xs text-red-600 mt-1">{errors.donor_wa}</p>}
                                </div>

                                <div>
                                    <label className="block text-sm font-medium text-gray-700 mb-1">Nominal Transfer (Rp) *</label>
                                    <input
                                        type="number"
                                        min="10000"
                                        placeholder="50000"
                                        value={data.amount}
                                        onChange={(e) => setData('amount', e.target.value)}
                                        required
                                        className="w-full rounded-lg border-gray-300 text-sm focus:border-[#1B4D3E] focus:ring-[#1B4D3E]"
                                    />
                                    {errors.amount && <p className="text-xs text-red-600 mt-1">{errors.amount}</p>}
                                </div>
                            </div>

                            {data.type === 'donation' && (
                                <label className="inline-flex items-center gap-2 text-sm text-gray-700">
                                    <input
                                        type="checkbox"
                                        checked={data.is_anonymous}
                                        onChange={(e) => setData('is_anonymous', e.target.checked)}
                                        className="rounded border-gray-300 text-[#1B4D3E] focus:ring-[#1B4D3E]"
                                    />
                                    Sembunyikan nama saya di daftar transparansi publik (Anonim)
                                </label>
                            )}

                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">Pesan Dukungan (Opsional)</label>
                                <textarea
                                    rows={3}
                                    value={data.message}
                                    onChange={(e) => setData('message', e.target.value)}
                                    className="w-full rounded-lg border-gray-300 text-sm focus:border-[#1B4D3E] focus:ring-[#1B4D3E]"
                                />
                                {errors.message && <p className="text-xs text-red-600 mt-1">{errors.message}</p>}
                            </div>

                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">
                                    Upload Bukti Transfer (PDF/JPG/PNG, maks 3 MB) *
                                </label>
                                <input
                                    type="file"
                                    accept=".pdf,.jpg,.jpeg,.png"
                                    required
                                    onChange={(e) => setData('proof_file', e.target.files[0])}
                                    className="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#E8F5E9] file:text-[#1B4D3E]"
                                />
                                <p className="text-xs text-gray-400 mt-1">
                                    File bukti transfer disimpan di storage privat terenkripsi akses dan hanya dapat dilihat oleh Admin GPL.
                                </p>
                                {errors.proof_file && <p className="text-xs text-red-600 mt-1">{errors.proof_file}</p>}
                            </div>

                            <div className="pt-2">
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="w-full py-2.5 px-6 rounded-lg bg-[#1B4D3E] hover:bg-[#12352B] disabled:opacity-50 text-white font-semibold text-sm transition-colors"
                                >
                                    {processing ? 'Mengirim Bukti...' : 'Kirim Konfirmasi Pembayaran'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    );
}
