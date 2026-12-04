import React from 'react';
import { Head, Link, usePage } from '@inertiajs/react';

export default function AboutUs() {
    const { auth } = usePage().props;

    return (
        <div className="min-h-screen bg-gray-50 text-gray-900">
            <Head title="Tentang Kami — GPL Yuk!" />

            <header className="bg-white border-b border-gray-200">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
                    <Link href={route('home')} className="font-bold text-lg text-emerald-700">
                        GPL Yuk!
                    </Link>
                    <nav className="flex items-center gap-5 text-sm font-medium">
                        <Link href={route('about')} className="text-emerald-700 font-semibold">
                            Tentang Kami
                        </Link>
                        <Link href={route('events.index')} className="text-gray-700 hover:text-emerald-700">
                            Kegiatan
                        </Link>
                        <Link href={route('org-structure.index')} className="text-gray-700 hover:text-emerald-700">
                            Struktur Organisasi
                        </Link>
                        <Link href={route('articles.index')} className="text-gray-700 hover:text-emerald-700">
                            Artikel & Paper
                        </Link>
                        {auth?.user ? (
                            <Link href={route('dashboard')} className="px-3 py-1.5 rounded-md bg-emerald-700 text-white hover:bg-emerald-800">
                                Dashboard
                            </Link>
                        ) : (
                            <Link href={route('login')} className="px-3 py-1.5 rounded-md bg-emerald-700 text-white hover:bg-emerald-800">
                                Login
                            </Link>
                        )}
                    </nav>
                </div>
            </header>

            <main className="max-w-4xl mx-auto py-12 px-4 sm:px-6 lg:px-8 space-y-8">
                <section className="bg-white p-8 rounded-xl border border-gray-200">
                    <h1 className="text-3xl font-extrabold text-gray-900">Tentang Green Planet Leaders (GPL Yuk!)</h1>
                    <p className="mt-3 text-gray-600 leading-relaxed">
                        Green Planet Leaders (GPL) adalah organisasi non-profit yang berfokus pada ekoliterasi digital,
                        aksi konservasi lingkungan berbasis masyarakat, serta pembinaan relawan muda Indonesia.
                    </p>
                </section>

                <div className="grid gap-6 md:grid-cols-2">
                    <section className="bg-white p-6 rounded-xl border border-gray-200">
                        <h2 className="text-lg font-bold text-emerald-800 mb-2">Visi</h2>
                        <p className="text-sm text-gray-600 leading-relaxed">
                            Mewujudkan generasi muda yang sadar ekologis, berdaya secara kolaboratif, dan aktif menjaga kelestarian bumi.
                        </p>
                    </section>
                    <section className="bg-white p-6 rounded-xl border border-gray-200">
                        <h2 className="text-lg font-bold text-emerald-800 mb-2">Misi</h2>
                        <ul className="text-sm text-gray-600 space-y-2 list-disc list-inside">
                            <li>Menyediakan edukasi dan riset ekoliterasi yang kredibel serta mudah diakses publik.</li>
                            <li>Menggerakkan aksi pelestarian lingkungan secara terukur bersama relawan dan komunitas.</li>
                            <li>Menjaga transparansi program kerja, pendanaan, dan tata kelola relawan berbasis digital.</li>
                        </ul>
                    </section>
                </div>
            </main>
        </div>
    );
}
