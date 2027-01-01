import React from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import PublicNavbar from '@/Components/PublicNavbar';
import HeroSection from '@/Components/Landing/HeroSection';

export default function Landing({ featuredEvents = [], upcomingEvents = [], impactStats = {} }) {
    const { auth } = usePage().props;

    return (
        <div className="min-h-screen bg-gpl-cream text-gpl-charcoal">
            <Head title="GPL Yuk! — Gerakan Peduli Lingkungan" />

            <PublicNavbar />

            <HeroSection auth={auth} />

            <main className="max-w-7xl mx-auto py-12 px-4 sm:px-6 lg:px-8 space-y-10">
                <section className="bg-white p-6 rounded-xl border border-gray-200">
                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-4 text-center">
                        <div className="p-4 bg-emerald-50 rounded-lg">
                            <div className="text-2xl font-bold text-emerald-800">{impactStats.total_volunteers ?? 0}</div>
                            <div className="text-xs text-gray-600">Relawan Aktif</div>
                        </div>
                        <div className="p-4 bg-emerald-50 rounded-lg">
                            <div className="text-2xl font-bold text-emerald-800">{impactStats.total_events ?? 0}</div>
                            <div className="text-xs text-gray-600">Total Aksi</div>
                        </div>
                        <div className="p-4 bg-emerald-50 rounded-lg">
                            <div className="text-2xl font-bold text-emerald-800">{impactStats.total_trees ?? 0}</div>
                            <div className="text-xs text-gray-600">Pohon Tertanam</div>
                        </div>
                    </div>
                </section>

                {featuredEvents.length > 0 && (
                    <section>
                        <h2 className="text-xl font-bold text-gray-900 mb-4">Kegiatan Unggulan</h2>
                        <div className="grid gap-6 md:grid-cols-2">
                            {featuredEvents.map((event) => (
                                <div key={event.id} className="bg-white p-6 rounded-xl border border-amber-200 shadow-sm flex flex-col justify-between">
                                    <div>
                                        <span className="inline-block px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800 mb-2">
                                            Featured • {event.category}
                                        </span>
                                        <h3 className="text-lg font-bold">{event.title}</h3>
                                        <p className="text-sm text-gray-600 mt-1 line-clamp-2">{event.description}</p>
                                        <p className="text-xs text-gray-500 mt-3">
                                            📍 {event.location} • Sisa Kuota: {event.remaining_quota} / {event.quota}
                                        </p>
                                    </div>
                                    <div className="mt-4">
                                        <Link
                                            href={route('events.show', event.slug)}
                                            className="inline-block text-sm font-semibold text-emerald-700 hover:underline"
                                        >
                                            Lihat Detail & Daftar &rarr;
                                        </Link>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </section>
                )}

                <section>
                    <h2 className="text-xl font-bold text-gray-900 mb-4">Kegiatan Mendatang & Berlangsung</h2>
                    <div className="grid gap-6 md:grid-cols-3">
                        {upcomingEvents.map((event) => (
                            <div key={event.id} className="bg-white p-5 rounded-xl border border-gray-200 flex flex-col justify-between">
                                <div>
                                    <div className="text-xs text-emerald-700 font-semibold uppercase mb-1">
                                        {event.category} • {event.computed_status || event.status}
                                    </div>
                                    <h3 className="font-bold text-gray-900">{event.title}</h3>
                                    <p className="text-xs text-gray-500 mt-2">
                                        📍 {event.location} • Kuota: {event.remaining_quota}/{event.quota}
                                    </p>
                                </div>
                                <div className="mt-4">
                                    <Link
                                        href={route('events.show', event.slug)}
                                        className="text-sm font-semibold text-emerald-700 hover:underline"
                                    >
                                        Detail Kegiatan &rarr;
                                    </Link>
                                </div>
                            </div>
                        ))}
                        {upcomingEvents.length === 0 && (
                            <p className="text-sm text-gray-500">Belum ada kegiatan mendatang.</p>
                        )}
                    </div>
                </section>
            </main>
        </div>
    );
}
