import React, { useState } from 'react';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

export default function OrgMembers({ members, availablePeriods = [], filters = {} }) {
    const { flash } = usePage().props;
    const [showForm, setShowForm] = useState(false);
    const [editingId, setEditingId] = useState(null);

    const { data, setData, processing, errors, reset, clearErrors } = useForm({
        name: '',
        position: '',
        division: 'DPI',
        period: availablePeriods[0] || '2026/2027',
        sort_order: 1,
        photo_file: null,
        social_links: { instagram: '', linkedin: '' },
    });

    const openCreate = () => {
        setEditingId(null);
        reset();
        clearErrors();
        setShowForm(true);
    };

    const openEdit = (m) => {
        setEditingId(m.id);
        clearErrors();
        setData({
            name: m.name || '',
            position: m.position || '',
            division: m.division || 'DPI',
            period: m.period || '2026/2027',
            sort_order: m.sort_order ?? 0,
            photo_file: null,
            social_links: {
                instagram: m.social_links?.instagram || '',
                linkedin: m.social_links?.linkedin || '',
            },
        });
        setShowForm(true);
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        const url = editingId ? route('admin.org-members.update', editingId) : route('admin.org-members.store');
        const payload = editingId ? { ...data, _method: 'put' } : data;
        router.post(url, payload, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setShowForm(false);
                setEditingId(null);
                reset();
            },
        });
    };

    const handleDelete = (m) => {
        if (!window.confirm(`Hapus pengurus "${m.name}"?`)) return;
        router.delete(route('admin.org-members.destroy', m.id), { preserveScroll: true });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex justify-between items-center">
                    <h2 className="text-xl font-semibold text-gray-800">CMS Struktur Organisasi</h2>
                    <button
                        type="button"
                        onClick={openCreate}
                        className="px-4 py-2 bg-emerald-700 text-white rounded-md text-xs font-semibold hover:bg-emerald-800"
                    >
                        + Tambah Pengurus
                    </button>
                </div>
            }
        >
            <Head title="Manajemen Struktur Organisasi - Admin CMS" />

            <div className="py-8">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                    {flash?.success && (
                        <div className="rounded-lg bg-emerald-50 p-4 border border-emerald-200 text-emerald-800 text-sm">
                            {flash.success}
                        </div>
                    )}

                    <div className="bg-white p-4 rounded-lg shadow-sm flex items-center gap-3">
                        <label className="text-xs font-medium text-gray-600">Filter Periode:</label>
                        <select
                            value={filters.period || ''}
                            onChange={(e) =>
                                router.get(
                                    route('admin.org-members.index'),
                                    { period: e.target.value || undefined },
                                    { preserveState: true }
                                )
                            }
                            className="rounded-md border-gray-300 text-sm"
                        >
                            <option value="">Semua Periode</option>
                            {availablePeriods.map((p) => (
                                <option key={p} value={p}>{p}</option>
                            ))}
                        </select>
                    </div>

                    {showForm && (
                        <form onSubmit={handleSubmit} className="bg-white p-6 rounded-lg shadow space-y-4 border border-emerald-200">
                            <h3 className="font-bold text-gray-900">{editingId ? 'Edit Pengurus' : 'Tambah Pengurus'}</h3>
                            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label className="block text-xs font-medium text-gray-700">Nama *</label>
                                    <input
                                        type="text"
                                        value={data.name}
                                        onChange={(e) => setData('name', e.target.value)}
                                        className="mt-1 w-full rounded-md border-gray-300 text-sm"
                                        required
                                    />
                                    {errors.name && <p className="text-red-500 text-xs">{errors.name}</p>}
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-gray-700">Jabatan *</label>
                                    <input
                                        type="text"
                                        value={data.position}
                                        onChange={(e) => setData('position', e.target.value)}
                                        className="mt-1 w-full rounded-md border-gray-300 text-sm"
                                        required
                                    />
                                    {errors.position && <p className="text-red-500 text-xs">{errors.position}</p>}
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-gray-700">Divisi * (e.g. DPI, Divisi Acara)</label>
                                    <input
                                        type="text"
                                        value={data.division}
                                        onChange={(e) => setData('division', e.target.value)}
                                        className="mt-1 w-full rounded-md border-gray-300 text-sm"
                                        required
                                    />
                                    {errors.division && <p className="text-red-500 text-xs">{errors.division}</p>}
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-gray-700">Periode *</label>
                                    <input
                                        type="text"
                                        value={data.period}
                                        onChange={(e) => setData('period', e.target.value)}
                                        placeholder="2026/2027"
                                        className="mt-1 w-full rounded-md border-gray-300 text-sm"
                                        required
                                    />
                                    {errors.period && <p className="text-red-500 text-xs">{errors.period}</p>}
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-gray-700">Urutan</label>
                                    <input
                                        type="number"
                                        value={data.sort_order}
                                        onChange={(e) => setData('sort_order', e.target.value)}
                                        className="mt-1 w-full rounded-md border-gray-300 text-sm"
                                    />
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-gray-700">Foto (JPG/PNG/WEBP, max 3MB)</label>
                                    <input
                                        type="file"
                                        accept=".jpg,.jpeg,.png,.webp"
                                        onChange={(e) => setData('photo_file', e.target.files[0] || null)}
                                        className="mt-1 w-full text-xs"
                                    />
                                    {errors.photo_file && <p className="text-red-500 text-xs">{errors.photo_file}</p>}
                                </div>
                            </div>

                            <div className="flex justify-end gap-2">
                                <button type="button" onClick={() => setShowForm(false)} className="px-4 py-2 text-xs text-gray-600">
                                    Batal
                                </button>
                                <button type="submit" disabled={processing} className="px-4 py-2 bg-emerald-700 text-white rounded-md text-xs font-semibold">
                                    Simpan
                                </button>
                            </div>
                        </form>
                    )}

                    <div className="bg-white rounded-lg shadow overflow-x-auto">
                        <table className="min-w-full divide-y divide-gray-200">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Foto & Nama</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jabatan</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Divisi</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Periode</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Urutan</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="bg-white divide-y divide-gray-200">
                                {members.data?.map((m) => (
                                    <tr key={m.id}>
                                        <td className="px-6 py-4 whitespace-nowrap flex items-center space-x-3">
                                            {m.photo_url ? (
                                                <img src={m.photo_url} alt={m.name} className="w-10 h-10 rounded-full object-cover" />
                                            ) : (
                                                <div className="w-10 h-10 rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-sm">
                                                    {m.name.charAt(0)}
                                                </div>
                                            )}
                                            <div className="text-sm font-medium text-gray-900">{m.name}</div>
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{m.position}</td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{m.division}</td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{m.period}</td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{m.sort_order}</td>
                                        <td className="px-6 py-4 whitespace-nowrap text-xs font-medium space-x-2">
                                            <button type="button" onClick={() => openEdit(m)} className="text-amber-700 hover:underline">
                                                Edit
                                            </button>
                                            <button type="button" onClick={() => handleDelete(m)} className="text-red-600 hover:underline">
                                                Hapus
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {(!members.data || members.data.length === 0) && (
                                    <tr>
                                        <td colSpan="6" className="px-6 py-8 text-center text-sm text-gray-500">
                                            Belum ada anggota organisasi.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>

                    {members.links && members.links.length > 3 && (
                        <div className="flex gap-1 justify-end">
                            {members.links.map((link, i) => (
                                <button
                                    key={i}
                                    disabled={!link.url}
                                    onClick={() => link.url && router.get(link.url, {}, { preserveState: true })}
                                    dangerouslySetInnerHTML={{ __html: link.label }}
                                    className={`px-3 py-1 rounded text-xs ${link.active ? 'bg-emerald-700 text-white' : 'bg-white border text-gray-700'}`}
                                />
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
