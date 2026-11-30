import React, { useState } from 'react';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import axios from 'axios';

export default function RecruitmentIndex({ applications, divisions = [], filters = {} }) {
    const { flash } = usePage().props;

    const [statusFilter, setStatusFilter] = useState(filters.status || '');
    const [divisionFilter, setDivisionFilter] = useState(filters.division_id || '');
    const [search, setSearch] = useState(filters.search || '');

    // State for Decision Modal
    const [selectedApp, setSelectedApp] = useState(null);
    const [decisionType, setDecisionType] = useState('approve'); // 'approve' | 'reject'
    const [adminNote, setAdminNote] = useState('');
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [loadingCvId, setLoadingCvId] = useState(null);

    const handleFilterChange = (newStatus, newDivision, newSearch) => {
        router.get(
            route('admin.recruitment.index'),
            {
                status: newStatus !== undefined ? newStatus : statusFilter,
                division_id: newDivision !== undefined ? newDivision : divisionFilter,
                search: newSearch !== undefined ? newSearch : search,
            },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const handleViewCv = async (applicationId) => {
        setLoadingCvId(applicationId);
        try {
            const res = await axios.get(route('admin.recruitment.cv-url', applicationId));
            if (res.data?.url) {
                window.open(res.data.url, '_blank', 'noopener,noreferrer');
            }
        } catch (err) {
            alert('Gagal memuat berkas CV: ' + (err.response?.data?.message || err.message));
        } finally {
            setLoadingCvId(null);
        }
    };

    const openDecisionModal = (app, type) => {
        setSelectedApp(app);
        setDecisionType(type);
        setAdminNote('');
        setIsModalOpen(true);
    };

    const submitDecision = (e) => {
        e.preventDefault();
        if (!selectedApp) return;

        setIsSubmitting(true);
        router.patch(
            route('admin.recruitment.decision', selectedApp.id),
            {
                decision: decisionType,
                admin_note: adminNote,
            },
            {
                onSuccess: () => {
                    setIsModalOpen(false);
                    setSelectedApp(null);
                },
                onFinish: () => setIsSubmitting(false),
            }
        );
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        Seleksi Pendaftaran Relawan (Rekrutmen)
                    </h2>
                </div>
            }
        >
            <Head title="Kelola Rekrutmen Relawan" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8 space-y-6">
                    {flash?.success && (
                        <div className="rounded-lg bg-emerald-50 p-4 border border-emerald-200 text-emerald-800 text-sm">
                            {flash.success}
                        </div>
                    )}
                    {flash?.error && (
                        <div className="rounded-lg bg-red-50 p-4 border border-red-200 text-red-800 text-sm">
                            {flash.error}
                        </div>
                    )}

                    {/* Filter & Search Toolbar */}
                    <div className="bg-white p-6 rounded-xl shadow-sm border border-gray-100 flex flex-col md:flex-row md:items-center gap-4 justify-between">
                        <div className="flex flex-wrap items-center gap-3">
                            <div>
                                <select
                                    value={statusFilter}
                                    onChange={(e) => {
                                        setStatusFilter(e.target.value);
                                        handleFilterChange(e.target.value, undefined, undefined);
                                    }}
                                    className="rounded-lg border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                >
                                    <option value="">Semua Status</option>
                                    <option value="pending">Menunggu (Pending)</option>
                                    <option value="approved">Diterima (Approved)</option>
                                    <option value="rejected">Ditolak (Rejected)</option>
                                </select>
                            </div>

                            <div>
                                <select
                                    value={divisionFilter}
                                    onChange={(e) => {
                                        setDivisionFilter(e.target.value);
                                        handleFilterChange(undefined, e.target.value, undefined);
                                    }}
                                    className="rounded-lg border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                >
                                    <option value="">Semua Divisi</option>
                                    {divisions.map((div) => (
                                        <option key={div.id} value={div.id}>
                                            {div.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        </div>

                        <div className="w-full md:w-72">
                            <input
                                type="text"
                                placeholder="Cari nama, email, no WA..."
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                onKeyDown={(e) => {
                                    if (e.key === 'Enter') {
                                        handleFilterChange(undefined, undefined, search);
                                    }
                                }}
                                className="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            />
                        </div>
                    </div>

                    {/* Applications Data Table */}
                    <div className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200 text-left text-sm">
                                <thead className="bg-gray-50 text-gray-600 font-semibold text-xs uppercase tracking-wider">
                                    <tr>
                                        <th className="px-6 py-4">Pelamar</th>
                                        <th className="px-6 py-4">Kontak</th>
                                        <th className="px-6 py-4">Divisi Pilihan</th>
                                        <th className="px-6 py-4">Tanggal Daftar</th>
                                        <th className="px-6 py-4">Status</th>
                                        <th className="px-6 py-4 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100 text-gray-700">
                                    {applications.data.length === 0 ? (
                                        <tr>
                                            <td colSpan="6" className="px-6 py-12 text-center text-gray-400">
                                                Tidak ada data pelamar relawan yang ditemukan.
                                            </td>
                                        </tr>
                                    ) : (
                                        applications.data.map((app) => (
                                            <tr key={app.id} className="hover:bg-gray-50/70 transition-colors">
                                                <td className="px-6 py-4 font-medium text-gray-900">
                                                    {app.user?.name || '-'}
                                                </td>
                                                <td className="px-6 py-4">
                                                    <div className="text-gray-900">{app.user?.email}</div>
                                                    <div className="text-xs text-gray-500">{app.user?.phone_number || '-'}</div>
                                                </td>
                                                <td className="px-6 py-4">
                                                    <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-800 border border-emerald-200">
                                                        {app.division_choice?.name || '-'}
                                                    </span>
                                                </td>
                                                <td className="px-6 py-4 text-xs text-gray-500">
                                                    {new Date(app.created_at).toLocaleDateString('id-ID', {
                                                        day: 'numeric',
                                                        month: 'short',
                                                        year: 'numeric',
                                                    })}
                                                </td>
                                                <td className="px-6 py-4">
                                                    {app.status === 'pending' && (
                                                        <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                                            Pending
                                                        </span>
                                                    )}
                                                    {app.status === 'approved' && (
                                                        <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                                            Diterima
                                                        </span>
                                                    )}
                                                    {app.status === 'rejected' && (
                                                        <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                                            Ditolak
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="px-6 py-4 text-right space-x-2 whitespace-nowrap">
                                                    <button
                                                        type="button"
                                                        onClick={() => handleViewCv(app.id)}
                                                        disabled={loadingCvId === app.id}
                                                        className="inline-flex items-center text-xs font-medium text-blue-600 hover:text-blue-800 bg-blue-50 hover:bg-blue-100 px-3 py-1.5 rounded-md transition-colors"
                                                    >
                                                        {loadingCvId === app.id ? 'Memuat...' : 'Lihat CV'}
                                                    </button>

                                                    {app.status === 'pending' && (
                                                        <>
                                                            <button
                                                                type="button"
                                                                onClick={() => openDecisionModal(app, 'approve')}
                                                                className="inline-flex items-center text-xs font-medium text-emerald-700 hover:text-emerald-900 bg-emerald-50 hover:bg-emerald-100 px-3 py-1.5 rounded-md transition-colors"
                                                            >
                                                                Terima
                                                            </button>
                                                            <button
                                                                type="button"
                                                                onClick={() => openDecisionModal(app, 'reject')}
                                                                className="inline-flex items-center text-xs font-medium text-red-600 hover:text-red-800 bg-red-50 hover:bg-red-100 px-3 py-1.5 rounded-md transition-colors"
                                                            >
                                                                Tolak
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

                        {/* Pagination */}
                        {applications.links && applications.links.length > 3 && (
                            <div className="px-6 py-4 border-t border-gray-100 flex items-center justify-between text-xs text-gray-500">
                                <div>Menampilkan {applications.from || 0} - {applications.to || 0} dari {applications.total || 0} pelamar</div>
                                <div className="flex gap-1">
                                    {applications.links.map((link, idx) => (
                                        <button
                                            key={idx}
                                            disabled={!link.url}
                                            onClick={() => link.url && router.get(link.url, {}, { preserveState: true, preserveScroll: true })}
                                            dangerouslySetInnerHTML={{ __html: link.label }}
                                            className={`px-3 py-1.5 rounded text-xs transition-colors ${
                                                link.active
                                                    ? 'bg-emerald-700 text-white font-medium'
                                                    : link.url
                                                    ? 'bg-gray-50 text-gray-700 hover:bg-gray-100'
                                                    : 'text-gray-300 cursor-not-allowed'
                                            }`}
                                        />
                                    ))}
                                </div>
                            </div>
                        )}
                    </div>
                </div>
            </div>

            {/* Decision Confirmation Modal */}
            {isModalOpen && selectedApp && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
                    <div className="bg-white rounded-xl max-w-md w-full p-6 shadow-xl space-y-4">
                        <h3 className="text-lg font-bold text-gray-900">
                            {decisionType === 'approve' ? 'Terima Calon Relawan' : 'Tolak Pendaftaran Relawan'}
                        </h3>
                        <p className="text-sm text-gray-600">
                            {decisionType === 'approve'
                                ? `Apakah Anda yakin ingin menerima ${selectedApp.user?.name} ke dalam ${selectedApp.division_choice?.name}? Akun akan otomatis dipromosikan menjadi Relawan Resmi.`
                                : `Apakah Anda yakin ingin menolak pendaftaran dari ${selectedApp.user?.name}?`}
                        </p>

                        <form onSubmit={submitDecision} className="space-y-4">
                            <div>
                                <label className="block text-xs font-semibold text-gray-700 mb-1">
                                    {decisionType === 'approve' ? 'Catatan Tambahan (Opsional)' : 'Alasan Penolakan (Wajib/Disarankan)'}
                                </label>
                                <textarea
                                    value={adminNote}
                                    onChange={(e) => setAdminNote(e.target.value)}
                                    rows="3"
                                    placeholder={decisionType === 'approve' ? 'Selamat bergabung di keluarga GPL...' : 'Alasan berkas belum memenuhi kualifikasi...'}
                                    className="w-full text-sm rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                />
                            </div>

                            <div className="flex justify-end gap-3 pt-2">
                                <button
                                    type="button"
                                    disabled={isSubmitting}
                                    onClick={() => setIsModalOpen(false)}
                                    className="px-4 py-2 text-sm text-gray-600 hover:text-gray-800"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    disabled={isSubmitting}
                                    className={`px-4 py-2 text-sm font-semibold text-white rounded-lg transition-colors shadow-sm ${
                                        decisionType === 'approve'
                                            ? 'bg-emerald-700 hover:bg-emerald-800'
                                            : 'bg-red-600 hover:bg-red-700'
                                    }`}
                                >
                                    {isSubmitting ? 'Memproses...' : decisionType === 'approve' ? 'Ya, Terima Relawan' : 'Ya, Tolak Pendaftaran'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </AuthenticatedLayout>
    );
}
