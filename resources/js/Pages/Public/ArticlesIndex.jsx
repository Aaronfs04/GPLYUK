import React from 'react';
import { Head, Link } from '@inertiajs/react';

export default function ArticlesIndex({ articles, filters }) {
    return (
        <div className="min-h-screen bg-gray-50 py-12 px-4 sm:px-6 lg:px-8">
            <Head title="Artikel & Riset Lingkungan - GPL Yuk!" />
            <div className="max-w-7xl mx-auto">
                <div className="text-center mb-12">
                    <h1 className="text-3xl font-extrabold text-gray-900 sm:text-4xl">
                        Artikel, Opini & Riset Ilmiah
                    </h1>
                    <p className="mt-3 text-lg text-gray-500">
                        Wawasan, telaah kritis, dan hasil riset konservasi dari tim GPL Yuk!
                    </p>
                </div>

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
            </div>
        </div>
    );
}
