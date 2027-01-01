import React, { useState } from 'react';
import { Head, Link } from '@inertiajs/react';

export default function Gallery({ galleries = [] }) {
    const [activePhoto, setActivePhoto] = useState(null);

    return (
        <div className="min-h-screen bg-[#FAF8F5] text-gray-800">
            <Head title="Galeri Dokumentasi — GPL Yuk!" />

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
                        <Link href={route('gallery.index')} className="text-[#1B4D3E] font-semibold">Galeri</Link>
                        <Link href={route('donations.index')} className="px-3.5 py-1.5 rounded-lg bg-[#1B4D3E] text-white hover:bg-[#12352B]">
                            Donasi
                        </Link>
                    </nav>
                </div>
            </header>

            <main className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                <div className="mb-10 text-center">
                    <h1 className="text-3xl font-bold text-[#1B4D3E]">Galeri Dokumentasi Kegiatan</h1>
                    <p className="text-gray-600 mt-2 max-w-2xl mx-auto text-sm">
                        Arsip visual aksi ekoliterasi, penanaman mangrove, dan pemberdayaan komunitas bersama Green Planet Leaders.
                    </p>
                </div>

                {galleries.length === 0 ? (
                    <div className="bg-white rounded-xl border border-gray-200 p-12 text-center text-gray-500">
                        Belum ada foto dokumentasi kegiatan yang dipublikasikan.
                    </div>
                ) : (
                    <div className="space-y-12">
                        {galleries.map((yearGroup) => (
                            <section key={yearGroup.year}>
                                <h2 className="text-2xl font-bold text-[#1B4D3E] border-b-2 border-[#DDA74F] pb-2 mb-6 inline-block">
                                    Tahun {yearGroup.year}
                                </h2>

                                <div className="space-y-8">
                                    {yearGroup.events.map((eventGroup) => (
                                        <div key={eventGroup.id} className="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                                            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-4 gap-2">
                                                <h3 className="text-lg font-bold text-gray-900">{eventGroup.title}</h3>
                                                <Link
                                                    href={route('events.show', eventGroup.slug)}
                                                    className="text-xs font-semibold text-[#1B4D3E] hover:underline"
                                                >
                                                    Lihat Detail Kegiatan →
                                                </Link>
                                            </div>

                                            <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
                                                {eventGroup.photos.map((photo) => (
                                                    <button
                                                        key={photo.id}
                                                        type="button"
                                                        onClick={() => setActivePhoto({ ...photo, eventTitle: eventGroup.title })}
                                                        className="group relative aspect-square overflow-hidden rounded-lg bg-gray-100 border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#1B4D3E]"
                                                    >
                                                        <img
                                                            src={photo.image_url}
                                                            alt={photo.caption || eventGroup.title}
                                                            className="h-full w-full object-cover group-hover:scale-105 transition-transform duration-300"
                                                            loading="lazy"
                                                        />
                                                        {photo.caption && (
                                                            <div className="absolute inset-x-0 bottom-0 bg-black/60 text-white text-xs p-2 truncate text-left">
                                                                {photo.caption}
                                                            </div>
                                                        )}
                                                    </button>
                                                ))}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </section>
                        ))}
                    </div>
                )}
            </main>

            {activePhoto && (
                <div
                    className="fixed inset-0 z-50 bg-black/80 flex items-center justify-center p-4"
                    onClick={() => setActivePhoto(null)}
                    role="dialog"
                    aria-modal="true"
                >
                    <div
                        className="max-w-4xl w-full bg-white rounded-xl overflow-hidden shadow-2xl"
                        onClick={(e) => e.stopPropagation()}
                    >
                        <div className="bg-gray-900 flex items-center justify-center max-h-[75vh] overflow-hidden">
                            <img
                                src={activePhoto.image_url}
                                alt={activePhoto.caption || activePhoto.eventTitle}
                                className="max-h-[75vh] w-auto object-contain"
                            />
                        </div>
                        <div className="p-4 flex items-center justify-between gap-4">
                            <div>
                                <p className="text-sm font-bold text-gray-900">{activePhoto.eventTitle}</p>
                                {activePhoto.caption && (
                                    <p className="text-xs text-gray-600 mt-0.5">{activePhoto.caption}</p>
                                )}
                            </div>
                            <button
                                type="button"
                                onClick={() => setActivePhoto(null)}
                                className="px-4 py-1.5 text-sm font-medium bg-gray-100 hover:bg-gray-200 rounded-lg"
                            >
                                Tutup
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}
