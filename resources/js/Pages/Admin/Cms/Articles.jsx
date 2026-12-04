import React, { useState } from 'react';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

export default function Articles({ articles, filters = {} }) {
    const { flash } = usePage().props;
    const [status, setStatus] = useState(filters.status || '');
    const [search, setSearch] = useState(filters.search || '');
    const [showForm, setShowForm] = useState(false);
    const [editingId, setEditingId] = useState(null);

    const { data, setData, processing, errors, reset, clearErrors } = useForm({
        title: '',
        content: '',
        status: 'draft',
        cover_file: null,
        pdf_file: null,
    });

    const applyFilters = (nextStatus = status, nextSearch = search) => {
        router.get(
            route('admin.articles.index'),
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

    const openEdit = (art) => {
        setEditingId(art.id);
        clearErrors();
        setData({
            title: art.title || '',
            content: art.content || '',
            status: art.status || 'draft',
            cover_file: null,
            pdf_file: null,
        });
        setShowForm(true);
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        const url = editingId ? route('admin.articles.update', editingId) : route('admin.articles.store');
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

    const handleDelete = (art) => {
        if (!window.confirm(`Hapus artikel "${art.title}"?`)) return;
        router.delete(route('admin.articles.destroy', art.id), { preserveScroll: true });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex justify-between items-center">
                    <h2 className="text-xl font-semibold text-gray-800">CMS Artikel & Paper Riset</h2>
                    <button
                        type="button"
                        onClick={openCreate}
                        className="px-4 py-2 bg-emerald-700 text-white rounded-md text-xs font-semibold hover:bg-emerald-800"
                    >
                        + Tulis Artikel
                    </button>
                </div>
            }
        >
            <Head title="Manajemen Artikel & Paper - Admin CMS" />

            <div className="py-8">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                    {flash?.success && (
                        <div className="rounded-lg bg-emerald-50 p-4 border border-emerald-200 text-emerald-800 text-sm">
                            {flash.success}
                        </div>
                    )}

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
                            <option value="published">Published</option>
                            <option value="draft">Draft</option>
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
                                placeholder="Cari judul/konten..."
                                className="rounded-md border-gray-300 text-sm"
                            />
                            <button type="submit" className="px-3 py-1.5 bg-gray-800 text-white rounded-md text-xs">
                                Cari
                            </button>
                        </form>
                    </div>

                    {showForm && (
                        <form onSubmit={handleSubmit} className="bg-white p-6 rounded-lg shadow space-y-4 border border-emerald-200">
                            <h3 className="font-bold text-gray-900">{editingId ? 'Edit Artikel' : 'Buat Artikel Baru'}</h3>
                            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label className="block text-xs font-medium text-gray-700">Judul Artikel *</label>
                                    <input
                                        type="text"
                                        value={data.title}
                                        onChange={(e) => setData('title', e.target.value)}
                                        className="mt-1 w-full rounded-md border-gray-300 text-sm"
                                        required
                                    />
                                    {errors.title && <p className="text-red-500 text-xs">{errors.title}</p>}
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-gray-700">Status</label>
                                    <select
                                        value={data.status}
                                        onChange={(e) => setData('status', e.target.value)}
                                        className="mt-1 w-full rounded-md border-gray-300 text-sm"
                                    >
                                        <option value="draft">Draft</option>
                                        <option value="published">Published</option>
                                    </select>
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-gray-700">Cover (JPG/PNG/WEBP, max 3MB)</label>
                                    <input
                                        type="file"
                                        accept=".jpg,.jpeg,.png,.webp"
                                        onChange={(e) => setData('cover_file', e.target.files[0] || null)}
                                        className="mt-1 w-full text-xs"
                                    />
                                    {errors.cover_file && <p className="text-red-500 text-xs">{errors.cover_file}</p>}
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-gray-700">Paper PDF (Opsional, max 5MB)</label>
                                    <input
                                        type="file"
                                        accept=".pdf"
                                        onChange={(e) => setData('pdf_file', e.target.files[0] || null)}
                                        className="mt-1 w-full text-xs"
                                    />
                                    {errors.pdf_file && <p className="text-red-500 text-xs">{errors.pdf_file}</p>}
                                </div>
                            </div>

                            <div>
                                <label className="block text-xs font-medium text-gray-700">Konten HTML *</label>
                                <textarea
                                    rows="5"
                                    value={data.content}
                                    onChange={(e) => setData('content', e.target.value)}
                                    className="mt-1 w-full rounded-md border-gray-300 text-sm"
                                    required
                                />
                                {errors.content && <p className="text-red-500 text-xs">{errors.content}</p>}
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
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Judul Artikel</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Penulis</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Paper PDF</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal Rilis</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="bg-white divide-y divide-gray-200">
                                {articles.data?.map((art) => (
                                    <tr key={art.id}>
                                        <td className="px-6 py-4 whitespace-nowrap">
                                            <div className="text-sm font-medium text-gray-900">{art.title}</div>
                                            <div className="text-xs text-gray-500">{art.slug}</div>
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{art.author?.name || '-'}</td>
                                        <td className="px-6 py-4 whitespace-nowrap">
                                            <span className={`px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${
                                                art.status === 'published' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'
                                            }`}>
                                                {art.status}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {art.pdf_url ? (
                                                <a href={art.pdf_url} target="_blank" rel="noopener noreferrer" className="text-blue-600 hover:underline text-xs font-semibold">
                                                    Lihat PDF
                                                </a>
                                            ) : '-'}
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {art.published_at ? new Date(art.published_at).toLocaleDateString('id-ID') : '-'}
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-xs font-medium space-x-2">
                                            <button type="button" onClick={() => openEdit(art)} className="text-amber-700 hover:underline">
                                                Edit
                                            </button>
                                            <button type="button" onClick={() => handleDelete(art)} className="text-red-600 hover:underline">
                                                Hapus
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {(!articles.data || articles.data.length === 0) && (
                                    <tr>
                                        <td colSpan="6" className="px-6 py-8 text-center text-sm text-gray-500">
                                            Belum ada artikel yang dibuat.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>

                    {articles.links && articles.links.length > 3 && (
                        <div className="flex gap-1 justify-end">
                            {articles.links.map((link, i) => (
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
