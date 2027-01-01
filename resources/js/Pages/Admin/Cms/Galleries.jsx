import React, { useState } from 'react';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

export default function Galleries({ photos = { data: [], links: [] }, events = [], filters = {} }) {
    const { flash } = usePage().props;
    const [editing, setEditing] = useState(null);

    const { data, setData, post, processing, errors, reset } = useForm({
        event_id: filters.event_id ? String(filters.event_id) : '',
        images: [],
        captions: [],
    });

    const editForm = useForm({
        caption: '',
        sort_order: 0,
    });

    const handleFilesChange = (e) => {
        const files = Array.from(e.target.files || []).slice(0, 10);
        setData((prev) => ({
            ...prev,
            images: files,
            captions: files.map(() => ''),
        }));
    };

    const handleCaptionChange = (idx, value) => {
        const next = [...data.captions];
        next[idx] = value;
        setData('captions', next);
    };

    const handleUpload = (e) => {
        e.preventDefault();
        post(route('admin.galleries.store'), {
            forceFormData: true,
            onSuccess: () => reset('images', 'captions'),
        });
    };

    const handleFilterEvent = (eventId) => {
        router.get(route('admin.galleries.index'), { event_id: eventId || undefined }, { preserveState: true });
    };

    const openEdit = (photo) => {
        setEditing(photo);
        editForm.setData({ caption: photo.caption || '', sort_order: photo.sort_order ?? 0 });
    };

    const submitEdit = (e) => {
        e.preventDefault();
        editForm.put(route('admin.galleries.update', editing.id), {
            onSuccess: () => setEditing(null),
        });
    };

    const handleDelete = (photo) => {
        if (confirm('Hapus foto dokumentasi ini?')) {
            router.delete(route('admin.galleries.destroy', photo.id), { preserveScroll: true });
        }
    };

    return (
        <AuthenticatedLayout
            header={<h2 className="text-xl font-bold text-gray-800">CMS Galeri Dokumentasi</h2>}
        >
            <Head title="CMS Galeri — Admin" />

            <div className="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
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

                <form onSubmit={handleUpload} className="bg-white rounded-xl border border-gray-200 p-6 shadow-sm space-y-4">
                    <h3 className="font-bold text-gray-900">Unggah Multi-Foto Dokumentasi (Maks 10 foto sekaligus, 3 MB/foto)</h3>
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Pilih Kegiatan *</label>
                            <select
                                value={data.event_id}
                                onChange={(e) => setData('event_id', e.target.value)}
                                required
                                className="w-full rounded-lg border-gray-300 text-sm"
                            >
                                <option value="">-- Pilih Kegiatan --</option>
                                {events.map((ev) => (
                                    <option key={ev.id} value={ev.id}>
                                        {ev.title}
                                    </option>
                                ))}
                            </select>
                            {errors.event_id && <p className="text-xs text-red-600 mt-1">{errors.event_id}</p>}
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Pilih Foto (JPG/PNG/WEBP) *</label>
                            <input
                                type="file"
                                multiple
                                accept=".jpg,.jpeg,.png,.webp"
                                onChange={handleFilesChange}
                                required
                                className="w-full text-sm text-gray-500"
                            />
                            {errors.images && <p className="text-xs text-red-600 mt-1">{errors.images}</p>}
                            {Object.entries(errors)
                                .filter(([key]) => key.startsWith('images.') || key.startsWith('captions.'))
                                .map(([key, message]) => (
                                    <p key={key} className="text-xs text-red-600 mt-1">{message}</p>
                                ))}
                        </div>
                    </div>

                    {data.images.length > 0 && (
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                            {data.images.map((file, idx) => (
                                <div key={`${file.name}-${idx}`} className="flex items-center gap-2 bg-gray-50 p-2 rounded-lg border">
                                    <span className="text-xs text-gray-600 truncate max-w-[140px]">{file.name}</span>
                                    <input
                                        type="text"
                                        placeholder="Caption opsional..."
                                        value={data.captions[idx] || ''}
                                        onChange={(e) => handleCaptionChange(idx, e.target.value)}
                                        className="flex-1 rounded border-gray-300 text-xs"
                                    />
                                </div>
                            ))}
                        </div>
                    )}

                    <div className="flex justify-end">
                        <button
                            type="submit"
                            disabled={processing}
                            className="px-5 py-2 rounded-lg bg-[#1B4D3E] hover:bg-[#12352B] text-white text-sm font-semibold disabled:opacity-50"
                        >
                            {processing ? 'Mengunggah...' : 'Unggah Foto'}
                        </button>
                    </div>
                </form>

                <div className="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                    <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
                        <h3 className="font-bold text-gray-900">Daftar Foto Tersimpan</h3>
                        <select
                            value={filters.event_id || ''}
                            onChange={(e) => handleFilterEvent(e.target.value)}
                            className="rounded-lg border-gray-300 text-sm"
                        >
                            <option value="">Semua Kegiatan</option>
                            {events.map((ev) => (
                                <option key={ev.id} value={ev.id}>{ev.title}</option>
                            ))}
                        </select>
                    </div>

                    {photos.data.length === 0 ? (
                        <p className="text-sm text-gray-500 text-center py-8">Belum ada foto dokumentasi.</p>
                    ) : (
                        <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
                            {photos.data.map((photo) => (
                                <div key={photo.id} className="border border-gray-200 rounded-lg overflow-hidden bg-gray-50 flex flex-col">
                                    <img src={photo.image_url} alt={photo.caption || 'Foto'} className="h-40 w-full object-cover" />
                                    <div className="p-3 text-xs flex-1 flex flex-col justify-between gap-2">
                                        <div>
                                            <p className="font-semibold text-gray-800 truncate">{photo.event?.title}</p>
                                            <p className="text-gray-500 truncate">{photo.caption || 'Tanpa caption'}</p>
                                            <p className="text-gray-400">Urutan: {photo.sort_order}</p>
                                        </div>
                                        <div className="flex gap-2 pt-1">
                                            <button
                                                type="button"
                                                onClick={() => openEdit(photo)}
                                                className="flex-1 py-1 rounded bg-white border border-gray-300 hover:bg-gray-100 font-medium"
                                            >
                                                Edit
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => handleDelete(photo)}
                                                className="flex-1 py-1 rounded bg-red-50 border border-red-200 text-red-700 hover:bg-red-100 font-medium"
                                            >
                                                Hapus
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}

                    {photos.links && photos.links.length > 3 && (
                        <div className="mt-6 pt-4 border-t border-gray-100 flex flex-wrap gap-1 justify-end">
                            {photos.links.map((link, idx) => (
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

            {editing && (
                <div className="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                    <form onSubmit={submitEdit} className="bg-white rounded-xl p-6 max-w-md w-full space-y-4">
                        <h4 className="font-bold text-gray-900">Edit Detail Foto</h4>
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Caption</label>
                            <input
                                type="text"
                                value={editForm.data.caption}
                                onChange={(e) => editForm.setData('caption', e.target.value)}
                                className="w-full rounded-lg border-gray-300 text-sm"
                            />
                            {editForm.errors.caption && <p className="text-xs text-red-600 mt-1">{editForm.errors.caption}</p>}
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Urutan Tampil (sort_order)</label>
                            <input
                                type="number"
                                min="0"
                                value={editForm.data.sort_order}
                                onChange={(e) => editForm.setData('sort_order', Number(e.target.value))}
                                className="w-full rounded-lg border-gray-300 text-sm"
                            />
                            {editForm.errors.sort_order && <p className="text-xs text-red-600 mt-1">{editForm.errors.sort_order}</p>}
                        </div>
                        <div className="flex justify-end gap-2">
                            <button type="button" onClick={() => setEditing(null)} className="px-4 py-2 text-sm border rounded-lg">
                                Batal
                            </button>
                            <button type="submit" disabled={editForm.processing} className="px-4 py-2 text-sm bg-[#1B4D3E] text-white rounded-lg">
                                Simpan
                            </button>
                        </div>
                    </form>
                </div>
            )}
        </AuthenticatedLayout>
    );
}
