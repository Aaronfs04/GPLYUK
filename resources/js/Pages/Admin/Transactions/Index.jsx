import React, { useState } from 'react';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import axios from 'axios';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

export default function TransactionsIndex({
    transactions = { data: [], links: [] },
    summary = {},
    paymentConfig = {},
    filters = {},
}) {
    const { flash, errors: pageErrors = {} } = usePage().props;
    const [search, setSearch] = useState(filters.search || '');
    const [statusFilter, setStatusFilter] = useState(filters.status || '');
    const [typeFilter, setTypeFilter] = useState(filters.type || '');
    const [proofModal, setProofModal] = useState(null);
    const [decisionModal, setDecisionModal] = useState(null);
    const [adminNote, setAdminNote] = useState('');

    const settingsForm = useForm({
        bank_name: paymentConfig.bank_name || '',
        bank_account: paymentConfig.bank_account || '',
        bank_holder: paymentConfig.bank_holder || '',
        qris_file: null,
    });

    const formatRupiah = (val) =>
        new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);

    const applyFilters = (nextStatus = statusFilter, nextType = typeFilter, nextSearch = search) => {
        router.get(
            route('admin.transactions.index'),
            {
                status: nextStatus || undefined,
                type: nextType || undefined,
                search: nextSearch || undefined,
            },
            { preserveState: true }
        );
    };

    const handleViewProof = async (trx) => {
        try {
            const res = await axios.get(route('admin.transactions.proof-url', trx.id));
            setProofModal({ trx, url: res.data.url });
        } catch {
            alert('Gagal mengambil tautan bukti transfer.');
        }
    };

    const handleSubmitDecision = (e) => {
        e.preventDefault();
        router.patch(
            route('admin.transactions.verify', decisionModal.trx.id),
            { status: decisionModal.action, admin_note: adminNote || null },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setDecisionModal(null);
                    setAdminNote('');
                },
            }
        );
    };

    const handleSaveSettings = (e) => {
        e.preventDefault();
        settingsForm.post(route('admin.transactions.settings.update'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => settingsForm.setData('qris_file', null),
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <h2 className="text-xl font-bold text-gray-800">Verifikasi Transaksi & Donasi</h2>
                    <div className="flex gap-2">
                        <a
                            href={route('admin.transactions.export', { format: 'xlsx', status: statusFilter || 'verified' })}
                            className="px-3 py-1.5 rounded-lg bg-[#1B4D3E] text-white text-xs font-semibold hover:bg-[#12352B]"
                        >
                            Export XLSX
                        </a>
                        <a
                            href={route('admin.transactions.export', { format: 'csv', status: statusFilter || 'verified' })}
                            className="px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-gray-700 text-xs font-semibold hover:bg-gray-50"
                        >
                            Export CSV
                        </a>
                    </div>
                </div>
            }
        >
            <Head title="Transaksi & Donasi — Admin" />

            <div className="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                {flash?.success && (
                    <div className="rounded-lg bg-emerald-50 border border-emerald-200 p-3 text-sm text-emerald-800">
                        {flash.success}
                    </div>
                )}
                {flash?.error && (
                    <div className="rounded-lg bg-red-50 border border-red-200 p-3 text-sm text-red-800">
                        {flash.error}
                    </div>
                )}
                {(pageErrors.status || pageErrors.admin_note) && (
                    <div className="rounded-lg bg-red-50 border border-red-200 p-3 text-sm text-red-800">
                        {pageErrors.status || pageErrors.admin_note}
                    </div>
                )}

                <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div className="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
                        <p className="text-xs font-semibold text-gray-500 uppercase">Total Terverifikasi</p>
                        <p className="text-2xl font-bold text-[#1B4D3E] mt-1">{formatRupiah(summary.total_verified)}</p>
                    </div>
                    <div className="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
                        <p className="text-xs font-semibold text-gray-500 uppercase">Total Menunggu (Pending)</p>
                        <p className="text-2xl font-bold text-amber-600 mt-1">{formatRupiah(summary.total_pending)}</p>
                    </div>
                    <div className="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
                        <p className="text-xs font-semibold text-gray-500 uppercase">Antrean Verifikasi</p>
                        <p className="text-2xl font-bold text-gray-900 mt-1">{summary.count_pending || 0} transaksi</p>
                    </div>
                </div>

                <form onSubmit={handleSaveSettings} className="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                    <h3 className="font-bold text-gray-900 mb-4">Pengaturan Rekening & QRIS Resmi</h3>
                    <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <input
                                type="text"
                                placeholder="Nama Bank"
                                value={settingsForm.data.bank_name}
                                onChange={(e) => settingsForm.setData('bank_name', e.target.value)}
                                className="w-full rounded-lg border-gray-300 text-sm"
                                required
                            />
                            {settingsForm.errors.bank_name && <p className="text-xs text-red-600 mt-1">{settingsForm.errors.bank_name}</p>}
                        </div>
                        <div>
                            <input
                                type="text"
                                placeholder="Nomor Rekening"
                                value={settingsForm.data.bank_account}
                                onChange={(e) => settingsForm.setData('bank_account', e.target.value)}
                                className="w-full rounded-lg border-gray-300 text-sm"
                                required
                            />
                            {settingsForm.errors.bank_account && <p className="text-xs text-red-600 mt-1">{settingsForm.errors.bank_account}</p>}
                        </div>
                        <div>
                            <input
                                type="text"
                                placeholder="Atas Nama"
                                value={settingsForm.data.bank_holder}
                                onChange={(e) => settingsForm.setData('bank_holder', e.target.value)}
                                className="w-full rounded-lg border-gray-300 text-sm"
                                required
                            />
                            {settingsForm.errors.bank_holder && <p className="text-xs text-red-600 mt-1">{settingsForm.errors.bank_holder}</p>}
                        </div>
                        <div className="self-center">
                            <input
                                type="file"
                                accept=".jpg,.jpeg,.png,.webp"
                                onChange={(e) => settingsForm.setData('qris_file', e.target.files[0])}
                                className="text-xs text-gray-500 w-full"
                            />
                            {settingsForm.errors.qris_file && <p className="text-xs text-red-600 mt-1">{settingsForm.errors.qris_file}</p>}
                        </div>
                    </div>
                    <div className="flex justify-end mt-4">
                        <button
                            type="submit"
                            disabled={settingsForm.processing}
                            className="px-4 py-2 rounded-lg bg-[#1B4D3E] text-white text-xs font-semibold hover:bg-[#12352B]"
                        >
                            Simpan Pengaturan
                        </button>
                    </div>
                </form>

                <div className="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                    <div className="p-4 border-b border-gray-100 flex flex-col sm:flex-row gap-3 justify-between">
                        <div className="flex flex-wrap gap-2">
                            <select
                                value={statusFilter}
                                onChange={(e) => {
                                    setStatusFilter(e.target.value);
                                    applyFilters(e.target.value, typeFilter, search);
                                }}
                                className="rounded-lg border-gray-300 text-sm"
                            >
                                <option value="">Semua Status</option>
                                <option value="pending">Pending</option>
                                <option value="verified">Verified</option>
                                <option value="rejected">Rejected</option>
                            </select>
                            <select
                                value={typeFilter}
                                onChange={(e) => {
                                    setTypeFilter(e.target.value);
                                    applyFilters(statusFilter, e.target.value, search);
                                }}
                                className="rounded-lg border-gray-300 text-sm"
                            >
                                <option value="">Semua Tipe</option>
                                <option value="donation">Donasi</option>
                                <option value="event_ticket">Tiket Kegiatan</option>
                            </select>
                        </div>
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                applyFilters(statusFilter, typeFilter, search);
                            }}
                            className="flex gap-2"
                        >
                            <input
                                type="text"
                                placeholder="Cari kode TRX / nama / email..."
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                className="rounded-lg border-gray-300 text-sm w-64"
                            />
                            <button type="submit" className="px-3 py-1.5 rounded-lg border text-sm hover:bg-gray-50">
                                Cari
                            </button>
                        </form>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-xs uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3 text-left">Kode TRX</th>
                                    <th className="px-4 py-3 text-left">Pengirim</th>
                                    <th className="px-4 py-3 text-left">Tipe / Kegiatan</th>
                                    <th className="px-4 py-3 text-right">Nominal</th>
                                    <th className="px-4 py-3 text-center">Status</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {transactions.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={6} className="px-4 py-8 text-center text-gray-500">
                                            Belum ada transaksi.
                                        </td>
                                    </tr>
                                ) : (
                                    transactions.data.map((trx) => (
                                        <tr key={trx.id} className="hover:bg-gray-50">
                                            <td className="px-4 py-3 font-mono text-xs font-semibold">{trx.trx_code || `#${trx.id}`}</td>
                                            <td className="px-4 py-3">
                                                <p className="font-semibold text-gray-900">{trx.donor_name}</p>
                                                <p className="text-xs text-gray-500">{trx.donor_email}</p>
                                            </td>
                                            <td className="px-4 py-3 text-xs">
                                                <span className="font-medium">{trx.type === 'event_ticket' ? 'Tiket Event' : 'Donasi'}</span>
                                                {trx.event && <p className="text-gray-500">{trx.event.title}</p>}
                                            </td>
                                            <td className="px-4 py-3 text-right font-semibold">{formatRupiah(trx.amount)}</td>
                                            <td className="px-4 py-3 text-center">
                                                <span
                                                    className={`px-2.5 py-0.5 rounded-full text-xs font-semibold ${
                                                        trx.status === 'verified'
                                                            ? 'bg-emerald-100 text-emerald-800'
                                                            : trx.status === 'rejected'
                                                            ? 'bg-red-100 text-red-800'
                                                            : 'bg-amber-100 text-amber-800'
                                                    }`}
                                                >
                                                    {trx.status}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                                <button
                                                    type="button"
                                                    onClick={() => handleViewProof(trx)}
                                                    className="text-xs font-semibold text-blue-700 hover:underline"
                                                >
                                                    Lihat Bukti
                                                </button>
                                                {trx.status === 'pending' && (
                                                    <>
                                                        <button
                                                            type="button"
                                                            onClick={() => setDecisionModal({ trx, action: 'verified' })}
                                                            className="text-xs font-semibold text-emerald-700 hover:underline"
                                                        >
                                                            Verify
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => setDecisionModal({ trx, action: 'rejected' })}
                                                            className="text-xs font-semibold text-red-700 hover:underline"
                                                        >
                                                            Reject
                                                        </button>
                                                    </>
                                                )}
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    {transactions.links && transactions.links.length > 3 && (
                        <div className="p-4 border-t border-gray-100 flex flex-wrap gap-1 justify-end">
                            {transactions.links.map((link, idx) => (
                                <Link
                                    key={idx}
                                    href={link.url || '#'}
                                    preserveScroll
                                    preserveState
                                    className={`px-3 py-1 rounded text-xs font-medium border ${
                                        link.active
                                            ? 'bg-[#1B4D3E] text-white border-[#1B4D3E]'
                                            : link.url
                                            ? 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50'
                                            : 'bg-gray-50 text-gray-400 border-gray-200 pointer-events-none'
                                    }`}
                                    dangerouslySetInnerHTML={{ __html: link.label }}
                                />
                            ))}
                        </div>
                    )}
                </div>
            </div>

            {proofModal && (
                <div className="fixed inset-0 z-50 bg-black/70 flex items-center justify-center p-4" onClick={() => setProofModal(null)}>
                    <div className="bg-white rounded-xl max-w-2xl w-full p-6 space-y-4" onClick={(e) => e.stopPropagation()}>
                        <div className="flex justify-between items-center">
                            <h4 className="font-bold text-gray-900">Bukti Transfer {proofModal.trx.trx_code}</h4>
                            <span className="text-xs text-gray-500">Tautan berlaku 15 menit</span>
                        </div>
                        <div className="border rounded-lg overflow-hidden bg-gray-100 max-h-[65vh] flex items-center justify-center">
                            <a href={proofModal.url} target="_blank" rel="noopener noreferrer" className="text-sm text-blue-700 underline p-6">
                                Buka Bukti Transfer di Tab Baru →
                            </a>
                        </div>
                        <div className="flex justify-end">
                            <button type="button" onClick={() => setProofModal(null)} className="px-4 py-1.5 border rounded-lg text-sm">
                                Tutup
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {decisionModal && (
                <div className="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4">
                    <form onSubmit={handleSubmitDecision} className="bg-white rounded-xl max-w-md w-full p-6 space-y-4">
                        <h4 className="font-bold text-gray-900">
                            {decisionModal.action === 'verified' ? 'Verifikasi' : 'Tolak'} Transaksi {decisionModal.trx.trx_code}
                        </h4>
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Catatan Admin (Opsional)</label>
                            <textarea
                                rows={3}
                                value={adminNote}
                                onChange={(e) => setAdminNote(e.target.value)}
                                className="w-full rounded-lg border-gray-300 text-sm"
                            />
                        </div>
                        <div className="flex justify-end gap-2">
                            <button type="button" onClick={() => setDecisionModal(null)} className="px-4 py-1.5 border rounded-lg text-sm">
                                Batal
                            </button>
                            <button
                                type="submit"
                                className={`px-4 py-1.5 rounded-lg text-sm text-white font-semibold ${
                                    decisionModal.action === 'verified' ? 'bg-emerald-700 hover:bg-emerald-800' : 'bg-red-700 hover:bg-red-800'
                                }`}
                            >
                                Konfirmasi
                            </button>
                        </div>
                    </form>
                </div>
            )}
        </AuthenticatedLayout>
    );
}
