import React from 'react';
import { Head, Link } from '@inertiajs/react';

export default function EventsCatalog({ events, filters }) {
    return (
        <div className="min-h-screen bg-gray-50 py-12 px-4 sm:px-6 lg:px-8">
            <Head title="Katalog Kegiatan Lingkungan - GPL Yuk!" />
            <div className="max-w-7xl mx-auto">
                <div className="text-center mb-12">
                    <h1 className="text-3xl font-extrabold text-gray-900 sm:text-4xl">
                        Aksi & Kegiatan Lingkungan
                    </h1>
                    <p className="mt-3 max-w-2xl mx-auto text-xl text-gray-500 sm:mt-4">
                        Bergabunglah bersama kami menjaga kelestarian bumi melalui aksi nyata.
                    </p>
                </div>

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
            </div>
        </div>
    );
}
