import React, { useState } from 'react';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

const toLocalDatetimeInput = (iso) => (iso ? iso.slice(0, 16) : '');

export default function Index({ events, filters = {} }) {
    const { flash } = usePage().props;
    const [search, setSearch] = useState(filters.search || '');
    const [status, setStatus] = useState(filters.status || '');
    const [showForm, setShowForm] = useState(false);
    const [editingId, setEditingId] = useState(null);

    const { data, setData, processing, errors, reset, clearErrors } = useForm({
        title: '',
        description: '',
        location: '',
        location_type: 'physical',
        category: 'public',
        start_at: '',
        end_at: '',
        quota: 30,
        price: 0,
        banner_file: null,
        is_featured: false,
        form_schema: [],
    });

    const applyFilters = (nextStatus = status, nextSearch = search) => {
        router.get(
            route('admin.events.index'),
            { status: nextStatus || undefined, search: nextSearch || undefined },
            { preserveState: true, preserveScroll: true }
        );
    };

    const openCreate = () => {
        setEditingId(null);
        reset();
        clearErrors();
        setShowForm(true);
    };

    const openEdit = (evt) => {
        setEditingId(evt.id);
        clearErrors();
        setData({
            title: evt.title || '',
            description: evt.description || '',
            location: evt.location || '',
            location_type: evt.location_type || 'physical',
            category: evt.category || 'public',
            start_at: toLocalDatetimeInput(evt.start_at),
            end_at: toLocalDatetimeInput(evt.end_at),
            quota: evt.quota ?? 30,
            price: evt.price ?? 0,
            banner_file: null,
            is_featured: Boolean(evt.is_featured),
            form_schema: Array.isArray(evt.form_schema) ? evt.form_schema : [],
        });
        setShowForm(true);
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        const url = editingId ? route('admin.events.update', editingId) : route('admin.events.store');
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

    const handleDelete = (evt) => {
        if (!window.confirm(`Hapus / batalkan kegiatan "${evt.title}"?`)) return;
        router.delete(route('admin.events.destroy', evt.id), { preserveScroll: true });
    };

    const addQuestion = () => {
        setData('form_schema', [
            ...data.form_schema,
            { id: `q_${Date.now()}`, label: '', type: 'text', required: false, options: [] },
        ]);
    };

    const updateQuestion = (idx, patch) => {
        setData(
            'form_schema',
            data.form_schema.map((q, i) => (i === idx ? { ...q, ...patch } : q))
        );
    };

    const removeQuestion = (idx) => {
        setData(
            'form_schema',
            data.form_schema.filter((_, i) => i !== idx)
        );
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex justify-between items-center">
                    <h2 className="text-xl font-semibold text-gray-800">Manajemen Kegiatan</h2>
                    <button
                        type="button"
                        onClick={openCreate}
                        className="px-4 py-2 bg-emerald-700 text-white rounded-md text-xs font-semibold hover:bg-emerald-800"
                    >
                        + Buat Kegiatan
                    </button>
                </div>
            }
        >
            <Head title="Manajemen Kegiatan - Admin GPL Yuk!" />

            <div className="py-8">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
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

                    {/* Filter Bar */}
                    <div className="bg-white p-4 rounded-lg shadow-sm flex flex-wrap gap-3 items-center justify-between">
                        <select
                            value={status}
                            onChange={(e) => {
                                setStatus(e.target.value);
                                applyFilters(e.target.value, search);
                            }}
                            className="rounded-md border-gray-300 text-sm"
                        >
                            <option value="">Semua Status</option>
                            <option value="upcoming">Upcoming</option>
                            <option value="ongoing">Ongoing</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>

                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                applyFilters(status, search);
                            }}
                            className="flex gap-2"
                        >
                            <input
                                type="text"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Cari judul/lokasi..."
                                className="rounded-md border-gray-300 text-sm"
                            />
                            <button type="submit" className="px-3 py-1.5 bg-gray-800 text-white rounded-md text-xs">
                                Cari
                            </button>
                        </form>
                    </div>

                    {/* Minimal Create/Edit Form */}
                    {showForm && (
                        <form onSubmit={handleSubmit} className="bg-white p-6 rounded-lg shadow space-y-4 border border-emerald-200">
                            <div className="flex justify-between items-center">
                                <h3 className="font-bold text-gray-900">{editingId ? 'Edit Kegiatan' : 'Buat Kegiatan Baru'}</h3>
                                <button type="button" onClick={() => setShowForm(false)} className="text-xs text-gray-500">
                                    Tutup
                                </button>
                            </div>

                            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label className="block text-xs font-medium text-gray-700">Judul *</label>
                                    <input
                                        type="text"
                                        value={data.title}
                                        onChange={(e) => setData('title', e.target.value)}
                                        className="mt-1 w-full rounded-md border-gray-300 text-sm"
                                        required
                                    />
                                    {errors.title && <p className="text-red-500 text-xs mt-1">{errors.title}</p>}
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-gray-700">Lokasi *</label>
                                    <input
                                        type="text"
                                        value={data.location}
                                        onChange={(e) => setData('location', e.target.value)}
                                        className="mt-1 w-full rounded-md border-gray-300 text-sm"
                                        required
                                    />
                                    {errors.location && <p className="text-red-500 text-xs mt-1">{errors.location}</p>}
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-gray-700">Tipe Lokasi</label>
                                    <select
                                        value={data.location_type}
                                        onChange={(e) => setData('location_type', e.target.value)}
                                        className="mt-1 w-full rounded-md border-gray-300 text-sm"
                                    >
                                        <option value="physical">Physical</option>
                                        <option value="virtual">Virtual</option>
                                    </select>
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-gray-700">Kategori</label>
                                    <select
                                        value={data.category}
                                        onChange={(e) => setData('category', e.target.value)}
                                        className="mt-1 w-full rounded-md border-gray-300 text-sm"
                                    >
                                        <option value="public">Public (Umum & Relawan)</option>
                                        <option value="internal">Internal (Khusus Relawan)</option>
                                    </select>
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-gray-700">Waktu Mulai *</label>
                                    <input
                                        type="datetime-local"
                                        value={data.start_at}
                                        onChange={(e) => setData('start_at', e.target.value)}
                                        className="mt-1 w-full rounded-md border-gray-300 text-sm"
                                        required
                                    />
                                    {errors.start_at && <p className="text-red-500 text-xs mt-1">{errors.start_at}</p>}
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-gray-700">Waktu Selesai *</label>
                                    <input
                                        type="datetime-local"
                                        value={data.end_at}
                                        onChange={(e) => setData('end_at', e.target.value)}
                                        className="mt-1 w-full rounded-md border-gray-300 text-sm"
                                        required
                                    />
                                    {errors.end_at && <p className="text-red-500 text-xs mt-1">{errors.end_at}</p>}
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-gray-700">Kuota *</label>
                                    <input
                                        type="number"
                                        min="1"
                                        value={data.quota}
                                        onChange={(e) => setData('quota', e.target.value)}
                                        className="mt-1 w-full rounded-md border-gray-300 text-sm"
                                        required
                                    />
                                    {errors.quota && <p className="text-red-500 text-xs mt-1">{errors.quota}</p>}
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-gray-700">Banner (JPG/PNG/WEBP, max 3MB)</label>
                                    <input
                                        type="file"
                                        accept=".jpg,.jpeg,.png,.webp"
                                        onChange={(e) => setData('banner_file', e.target.files[0] || null)}
                                        className="mt-1 w-full text-xs"
                                    />
                                    {errors.banner_file && <p className="text-red-500 text-xs mt-1">{errors.banner_file}</p>}
                                </div>
                            </div>

                            <div>
                                <label className="block text-xs font-medium text-gray-700">Deskripsi *</label>
                                <textarea
                                    rows="3"
                                    value={data.description}
                                    onChange={(e) => setData('description', e.target.value)}
                                    className="mt-1 w-full rounded-md border-gray-300 text-sm"
                                    required
                                />
                            </div>

                            <div className="flex items-center gap-2">
                                <input
                                    id="is_featured"
                                    type="checkbox"
                                    checked={data.is_featured}
                                    onChange={(e) => setData('is_featured', e.target.checked)}
                                    className="rounded border-gray-300"
                                />
                                <label htmlFor="is_featured" className="text-sm text-gray-700">
                                    Tampilkan sebagai Featured Event (Maks. 2 aktif)
                                </label>
                                {errors.is_featured && <span className="text-red-500 text-xs ml-2">{errors.is_featured}</span>}
                            </div>

                            {/* Form Schema Builder */}
                            <div className="border-t pt-3 space-y-2">
                                <div className="flex justify-between items-center">
                                    <span className="text-xs font-semibold text-gray-700">Pertanyaan Kustom (Form Schema)</span>
                                    <button type="button" onClick={addQuestion} className="text-xs text-emerald-700 font-semibold">
                                        + Tambah Pertanyaan
                                    </button>
                                </div>
                                {data.form_schema.map((q, idx) => (
                                    <div key={idx} className="flex flex-wrap gap-2 items-center bg-gray-50 p-2 rounded">
                                        <input
                                            type="text"
                                            placeholder="Label pertanyaan"
                                            value={q.label}
                                            onChange={(e) => updateQuestion(idx, { label: e.target.value })}
                                            className="rounded border-gray-300 text-xs flex-1"
                                        />
                                        <select
                                            value={q.type}
                                            onChange={(e) => updateQuestion(idx, { type: e.target.value })}
                                            className="rounded border-gray-300 text-xs"
                                        >
                                            <option value="text">Text</option>
                                            <option value="textarea">Textarea</option>
                                            <option value="select">Select</option>
                                        </select>
                                        <label className="text-xs flex items-center gap-1">
                                            <input
                                                type="checkbox"
                                                checked={Boolean(q.required)}
                                                onChange={(e) => updateQuestion(idx, { required: e.target.checked })}
                                            />
                                            Wajib
                                        </label>
                                        <button type="button" onClick={() => removeQuestion(idx)} className="text-xs text-red-600">
                                            Hapus
                                        </button>
                                    </div>
                                ))}
                            </div>

                            <div className="flex justify-end gap-2">
                                <button type="button" onClick={() => setShowForm(false)} className="px-4 py-2 text-xs text-gray-600">
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="px-4 py-2 bg-emerald-700 text-white rounded-md text-xs font-semibold hover:bg-emerald-800"
                                >
                                    {editingId ? 'Simpan Perubahan' : 'Buat Kegiatan'}
                                </button>
                            </div>
                        </form>
                    )}

                    {/* Table */}
                    <div className="bg-white rounded-lg shadow overflow-x-auto">
                        <table className="min-w-full divide-y divide-gray-200">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Judul</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kategori</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sisa Kuota</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="bg-white divide-y divide-gray-200">
                                {events.data?.map((event) => (
                                    <tr key={event.id}>
                                        <td className="px-6 py-4 text-sm font-medium text-gray-900">
                                            {event.title}
                                            {event.is_featured && (
                                                <span className="ml-2 px-2 py-0.5 text-xs bg-amber-100 text-amber-800 rounded-full">
                                                    Featured
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-6 py-4 text-sm text-gray-500">{event.category}</td>
                                        <td className="px-6 py-4 text-sm text-gray-500">{event.computed_status || event.status}</td>
                                        <td className="px-6 py-4 text-sm text-gray-500">{event.remaining_quota} / {event.quota}</td>
                                        <td className="px-6 py-4 whitespace-nowrap text-xs font-medium space-x-2">
                                            <Link href={route('admin.events.registrants', event.id)} className="text-emerald-700 hover:underline">
                                                Pendaftar
                                            </Link>
                                            <a href={route('admin.events.export', { event: event.id, format: 'csv' })} className="text-blue-600 hover:underline">
                                                CSV
                                            </a>
                                            <a href={route('admin.events.export', { event: event.id, format: 'xlsx' })} className="text-indigo-600 hover:underline">
                                                XLSX
                                            </a>
                                            <button type="button" onClick={() => openEdit(event)} className="text-amber-700 hover:underline">
                                                Edit
                                            </button>
                                            <button type="button" onClick={() => handleDelete(event)} className="text-red-600 hover:underline">
                                                Hapus
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {(!events.data || events.data.length === 0) && (
                                    <tr>
                                        <td colSpan="5" className="px-6 py-8 text-center text-sm text-gray-500">
                                            Belum ada kegiatan yang dibuat.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>

                    {events.links && events.links.length > 3 && (
                        <div className="flex gap-1 justify-end">
                            {events.links.map((link, i) => (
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
