import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';

export default function EventsCatalog({ events, filters = {} }) {
    const { auth } = usePage().props;
    const [search, setSearch] = useState(filters.search || '');
    const [category, setCategory] = useState(filters.category || '');
    const [status, setStatus] = useState(filters.status || '');

    const applyFilters = (nextCategory = category, nextStatus = status, nextSearch = search) => {
        router.get(
            route('events.index'),
            {
                category: nextCategory || undefined,
                status: nextStatus || undefined,
                search: nextSearch || undefined,
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    return (
        <div className="min-h-screen bg-gray-50 py-10 px-4 sm:px-6 lg:px-8">
            <Head title="Katalog Kegiatan Lingkungan - GPL Yuk!" />
            <div className="max-w-7xl mx-auto">
                <div className="flex justify-between items-center mb-8 text-sm">
                    <Link href={route('home')} className="font-bold text-emerald-700">
                        &larr; Beranda GPL Yuk!
                    </Link>
                    <div className="flex gap-4">
                        <Link href={route('org-structure.index')} className="text-gray-600 hover:text-emerald-700">Struktur</Link>
                        <Link href={route('articles.index')} className="text-gray-600 hover:text-emerald-700">Artikel</Link>
                        <Link href={auth?.user ? route('dashboard') : route('login')} className="font-semibold text-emerald-700">
                            {auth?.user ? 'Dashboard' : 'Login'}
                        </Link>
                    </div>
                </div>

                <div className="text-center mb-8">
                    <h1 className="text-3xl font-extrabold text-gray-900 sm:text-4xl">
                        Aksi & Kegiatan Lingkungan
                    </h1>
                    <p className="mt-3 max-w-2xl mx-auto text-lg text-gray-500">
                        Bergabunglah bersama kami menjaga kelestarian bumi melalui aksi nyata.
                    </p>
                </div>

                {/* Filter & Search Bar */}
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        applyFilters(category, status, search);
                    }}
                    className="bg-white p-4 rounded-xl border border-gray-200 mb-8 flex flex-wrap gap-3 items-center justify-between"
                >
                    <div className="flex flex-wrap gap-3">
                        <select
                            value={category}
                            onChange={(e) => {
                                setCategory(e.target.value);
                                applyFilters(e.target.value, status, search);
                            }}
                            className="rounded-md border-gray-300 text-sm"
                        >
                            <option value="">Semua Kategori</option>
                            <option value="public">Terbuka untuk Umum</option>
                            <option value="internal">Khusus Relawan</option>
                        </select>
                        <select
                            value={status}
                            onChange={(e) => {
                                setStatus(e.target.value);
                                applyFilters(category, e.target.value, search);
                            }}
                            className="rounded-md border-gray-300 text-sm"
                        >
                            <option value="">Semua Status</option>
                            <option value="upcoming">Upcoming</option>
                            <option value="ongoing">Ongoing</option>
                            <option value="completed">Completed</option>
                        </select>
                    </div>
                    <div className="flex gap-2">
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Cari kegiatan..."
                            className="rounded-md border-gray-300 text-sm"
                        />
                        <button type="submit" className="px-4 py-2 bg-emerald-600 text-white rounded-md text-xs font-semibold">
                            Cari
                        </button>
                    </div>
                </form>

                <div className="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    {events.data?.map((event) => (
                        <div key={event.id} className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden flex flex-col">
                            {event.banner_url ? (
                                <img src={event.banner_url} alt={event.title} className="h-48 w-full object-cover" />
                            ) : (
                                <div className="h-48 w-full bg-emerald-100 flex items-center justify-center text-emerald-700 font-semibold">
                                    GPL Yuk! Event
                                </div>
                            )}
                            <div className="p-6 flex-1 flex flex-col justify-between">
                                <div>
                                    <div className="flex items-center space-x-2 mb-2">
                                        <span className={`px-2.5 py-0.5 rounded-full text-xs font-medium ${
                                            event.category === 'internal' ? 'bg-purple-100 text-purple-800' : 'bg-emerald-100 text-emerald-800'
                                        }`}>
                                            {event.category === 'internal' ? 'Khusus Relawan' : 'Terbuka untuk Umum'}
                                        </span>
                                        {event.is_featured && (
                                            <span className="px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800">
                                                Featured
                                            </span>
                                        )}
                                    </div>
                                    <h3 className="text-lg font-bold text-gray-900 line-clamp-1">{event.title}</h3>
                                    <p className="mt-1 text-sm text-gray-500 line-clamp-2">{event.description}</p>
                                    <div className="mt-4 text-xs text-gray-500 space-y-1">
                                        <p>📍 {event.location} ({event.location_type})</p>
                                        <p>👥 Sisa Kuota: <span className="font-semibold text-gray-800">{event.remaining_quota}</span> / {event.quota}</p>
                                    </div>
                                </div>
                                <div className="mt-6">
                                    <Link
                                        href={route('events.show', event.slug)}
                                        className="w-full inline-flex justify-center items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-emerald-600 hover:bg-emerald-700"
                                    >
                                        Lihat Detail & Daftar
                                    </Link>
                                </div>
                            </div>
                        </div>
                    ))}
                    {(!events.data || events.data.length === 0) && (
                        <div className="col-span-3 text-center py-12 text-gray-500">
                            Tidak ada kegiatan yang ditemukan.
                        </div>
                    )}
                </div>

                {events.links && events.links.length > 3 && (
                    <div className="mt-8 flex gap-1 justify-center">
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
    );
}
