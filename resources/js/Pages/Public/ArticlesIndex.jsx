import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';

export default function ArticlesIndex({ articles, filters = {} }) {
    const { auth } = usePage().props;
    const [search, setSearch] = useState(filters.search || '');

    const handleSearch = (e) => {
        e.preventDefault();
        router.get(route('articles.index'), { search: search || undefined }, { preserveState: true });
    };

    return (
        <div className="min-h-screen bg-gray-50 py-10 px-4 sm:px-6 lg:px-8">
            <Head title="Artikel & Riset Lingkungan - GPL Yuk!" />
            <div className="max-w-7xl mx-auto">
                <div className="flex justify-between items-center mb-8 text-sm">
                    <Link href={route('home')} className="font-bold text-emerald-700">
                        &larr; Beranda GPL Yuk!
                    </Link>
                    <div className="flex gap-4">
                        <Link href={route('events.index')} className="text-gray-600 hover:text-emerald-700">Kegiatan</Link>
                        <Link href={route('org-structure.index')} className="text-gray-600 hover:text-emerald-700">Struktur</Link>
                        <Link href={auth?.user ? route('dashboard') : route('login')} className="font-semibold text-emerald-700">
                            {auth?.user ? 'Dashboard' : 'Login'}
                        </Link>
                    </div>
                </div>

                <div className="text-center mb-8">
                    <h1 className="text-3xl font-extrabold text-gray-900 sm:text-4xl">
                        Artikel, Opini & Riset Ilmiah
                    </h1>
                    <p className="mt-3 text-lg text-gray-500">
                        Wawasan, telaah kritis, dan hasil riset konservasi dari tim GPL Yuk!
                    </p>
                </div>

                <form onSubmit={handleSearch} className="max-w-md mx-auto mb-10 flex gap-2">
                    <input
                        type="text"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Cari judul atau isi artikel..."
                        className="flex-1 rounded-md border-gray-300 text-sm"
                    />
                    <button type="submit" className="px-4 py-2 bg-emerald-600 text-white rounded-md text-xs font-semibold">
                        Cari
                    </button>
                </form>

                <div className="grid gap-8 md:grid-cols-2 lg:grid-cols-3">
                    {articles.data?.map((article) => (
                        <div key={article.id} className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden flex flex-col">
                            {article.cover_url ? (
                                <img src={article.cover_url} alt={article.title} className="h-48 w-full object-cover" />
                            ) : (
                                <div className="h-48 w-full bg-emerald-50 flex items-center justify-center text-emerald-700 font-semibold">
                                    GPL Yuk! Article
                                </div>
                            )}
                            <div className="p-6 flex-1 flex flex-col justify-between">
                                <div>
                                    <h3 className="text-lg font-bold text-gray-900 line-clamp-2">{article.title}</h3>
                                    <div className="mt-2 text-xs text-gray-500 flex items-center space-x-2">
                                        <span>✍️ {article.author?.name || 'Tim Redaksi'}</span>
                                        {article.pdf_url && (
                                            <span className="bg-blue-100 text-blue-800 px-2 py-0.5 rounded text-xs">
                                                PDF Paper
                                            </span>
                                        )}
                                    </div>
                                </div>
                                <div className="mt-6">
                                    <Link
                                        href={route('articles.show', article.slug)}
                                        className="text-emerald-600 hover:text-emerald-700 font-semibold text-sm flex items-center"
                                    >
                                        Baca Selengkapnya &rarr;
                                    </Link>
                                </div>
                            </div>
                        </div>
                    ))}
                    {(!articles.data || articles.data.length === 0) && (
                        <div className="col-span-3 text-center py-12 text-gray-500">
                            Belum ada artikel atau paper riset yang dipublikasikan.
                        </div>
                    )}
                </div>

                {articles.links && articles.links.length > 3 && (
                    <div className="mt-8 flex gap-1 justify-center">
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
    );
}
