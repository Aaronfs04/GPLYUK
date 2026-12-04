import React from 'react';
import { Head, Link } from '@inertiajs/react';

export default function ArticleDetail({ article, relatedArticles }) {
    return (
        <div className="min-h-screen bg-gray-50 py-10 px-4 sm:px-6 lg:px-8">
            <Head title={`${article.title} - GPL Yuk!`} />
            <div className="max-w-4xl mx-auto mb-4">
                <Link href={route('articles.index')} className="text-sm font-medium text-emerald-700 hover:underline">
                    &larr; Kembali ke Daftar Artikel
                </Link>
            </div>
            <article className="max-w-4xl mx-auto bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                {article.cover_url && (
                    <img src={article.cover_url} alt={article.title} className="w-full h-80 object-cover" />
                )}
                <div className="p-8">
                    <div className="flex items-center space-x-4 text-xs text-gray-500 mb-4">
                        <span>Ditulis oleh: <strong className="text-gray-800">{article.author?.name || 'Redaksi'}</strong></span>
                        <span>•</span>
                        <span>Dipublikasikan: {article.published_at ? new Date(article.published_at).toLocaleDateString('id-ID') : '-'}</span>
                    </div>

                    <h1 className="text-3xl font-extrabold text-gray-900 mb-6">{article.title}</h1>

                    {article.pdf_url && (
                        <div className="p-4 bg-blue-50 border border-blue-200 rounded-lg mb-8 flex justify-between items-center">
                            <div>
                                <h3 className="text-sm font-bold text-blue-900">Paper Riset Terlampir</h3>
                                <p className="text-xs text-blue-700 mt-0.5">Dokumen ilmiah lengkap dapat diunduh untuk kebutuhan telaah akademis.</p>
                            </div>
                            <a
                                href={article.pdf_url}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex items-center px-4 py-2 border border-transparent text-xs font-semibold rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700"
                            >
                                Unduh PDF Paper
                            </a>
                        </div>
                    )}

                    {/* Article Content Rendered Safely */}
                    <div
                        className="prose max-w-none text-gray-800 leading-relaxed"
                        dangerouslySetInnerHTML={{ __html: article.content }}
                    />

                    {/* Related Articles */}
                    {relatedArticles?.length > 0 && (
                        <div className="mt-12 pt-8 border-t border-gray-200">
                            <h2 className="text-xl font-bold text-gray-900 mb-6">Artikel Terkait</h2>
                            <div className="grid gap-4 sm:grid-cols-3">
                                {relatedArticles.map((rel) => (
                                    <Link key={rel.id} href={route('articles.show', rel.slug)} className="block p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                                        <h4 className="font-bold text-sm text-gray-900 line-clamp-2">{rel.title}</h4>
                                        <span className="text-xs text-emerald-600 mt-2 block font-semibold">Baca &rarr;</span>
                                    </Link>
                                ))}
                            </div>
                        </div>
                    )}
                </div>
            </article>
        </div>
    );
}
