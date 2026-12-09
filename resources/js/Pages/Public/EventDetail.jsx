import React from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';

export default function EventDetail({ event, isRegistered }) {
    const { auth, flash } = usePage().props;
    const roleSlug = auth?.user?.role?.slug;
    const isPending = roleSlug === 'pending';
    const isAdmin = roleSlug === 'admin';
    const isCompleted = event.computed_status === 'completed' || event.status === 'completed';
    const isCancelled = event.computed_status === 'cancelled' || event.status === 'cancelled';

    const { data, setData, post, processing, errors, reset } = useForm({
        guest_name: '',
        guest_email: '',
        guest_wa: '',
        commitment_agreed: false,
        answers: {},
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        post(route('events.register', event.slug), {
            preserveScroll: true,
            onSuccess: () => reset(),
        });
    };

    const inlineKeys = new Set(['guest_name', 'guest_email', 'guest_wa', 'commitment_agreed']);
    const otherErrors = Object.entries(errors)
        .filter(([key]) => !inlineKeys.has(key) && !key.startsWith('answers.'))
        .map(([, msg]) => msg);
    const topLevelError = otherErrors.join(' ');

    return (
        <div className="min-h-screen bg-gray-50 py-10 px-4 sm:px-6 lg:px-8">
            <Head title={`${event.title} - GPL Yuk!`} />
            <div className="max-w-4xl mx-auto mb-4 flex justify-between items-center text-sm">
                <Link href={route('events.index')} className="text-emerald-700 hover:underline font-medium">
                    &larr; Kembali ke Katalog Kegiatan
                </Link>
                {auth?.user ? (
                    <Link href={route('dashboard')} className="text-emerald-700 hover:underline font-medium">
                        Dashboard ({auth.user.name})
                    </Link>
                ) : (
                    <Link href={route('login')} className="text-emerald-700 hover:underline font-medium">
                        Login Relawan
                    </Link>
                )}
            </div>

            <div className="max-w-4xl mx-auto bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                {event.banner_url && (
                    <img src={event.banner_url} alt={event.title} className="w-full h-72 object-cover" />
                )}
                <div className="p-8">
                    <div className="flex items-center space-x-3 mb-4">
                        <span className={`px-3 py-1 rounded-full text-xs font-semibold ${
                            event.category === 'internal' ? 'bg-purple-100 text-purple-800' : 'bg-emerald-100 text-emerald-800'
                        }`}>
                            {event.category === 'internal' ? 'Khusus Relawan' : 'Terbuka untuk Umum'}
                        </span>
                        <span className="px-3 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-800">
                            Status: {event.computed_status || event.status}
                        </span>
                    </div>

                    <h1 className="text-3xl font-extrabold text-gray-900 mb-4">{event.title}</h1>
                    <div className="grid grid-cols-2 sm:grid-cols-4 gap-4 py-4 border-y border-gray-100 mb-6 text-sm text-gray-600">
                        <div>
                            <span className="block text-xs text-gray-400">Lokasi</span>
                            <span className="font-semibold text-gray-800">{event.location}</span>
                        </div>
                        <div>
                            <span className="block text-xs text-gray-400">Tipe</span>
                            <span className="font-semibold text-gray-800 uppercase">{event.location_type}</span>
                        </div>
                        <div>
                            <span className="block text-xs text-gray-400">Sisa Kuota</span>
                            <span className="font-semibold text-emerald-600">{event.remaining_quota}</span> / {event.quota}
                        </div>
                        <div>
                            <span className="block text-xs text-gray-400">Biaya</span>
                            <span className="font-semibold text-gray-800">{Number(event.price) > 0 ? `Rp ${event.price}` : 'Gratis'}</span>
                        </div>
                    </div>

                    <div className="prose max-w-none text-gray-700 mb-8 whitespace-pre-line">
                        {event.description}
                    </div>

                    {/* Registration Section */}
                    <div className="mt-8 pt-8 border-t border-gray-200">
                        <h2 className="text-xl font-bold text-gray-900 mb-4">Pendaftaran Peserta</h2>

                        {flash?.success && (
                            <div className="mb-4 p-4 bg-emerald-50 border border-emerald-200 rounded-lg text-emerald-800 text-sm">
                                {flash.success}
                            </div>
                        )}
                        {flash?.error && (
                            <div className="mb-4 p-4 bg-red-50 border border-red-200 rounded-lg text-red-800 text-sm">
                                {flash.error}
                            </div>
                        )}
                        {topLevelError && (
                            <div className="mb-4 p-4 bg-red-50 border border-red-200 rounded-lg text-red-800 text-sm">
                                {topLevelError}
                            </div>
                        )}

                        {isRegistered ? (
                            <div className="p-4 bg-emerald-50 border border-emerald-200 rounded-lg text-emerald-800">
                                ✓ Anda sudah terdaftar pada kegiatan ini.
                            </div>
                        ) : isCancelled ? (
                            <div className="p-4 bg-red-50 border border-red-200 rounded-lg text-red-800">
                                Kegiatan ini telah dibatalkan.
                            </div>
                        ) : isCompleted ? (
                            <div className="p-4 bg-gray-100 border border-gray-200 rounded-lg text-gray-700">
                                Pendaftaran ditutup karena kegiatan telah selesai.
                            </div>
                        ) : isPending ? (
                            <div className="p-4 bg-amber-50 border border-amber-200 rounded-lg text-amber-900 text-sm">
                                Akun Anda masih berstatus calon relawan. Selesaikan pendaftaran relawan di{' '}
                                <Link href={route('volunteer.apply')} className="font-bold underline">
                                    Halaman Daftar Relawan
                                </Link>{' '}
                                atau keluar terlebih dahulu untuk mendaftar sebagai tamu publik.
                            </div>
                        ) : isAdmin ? (
                            <div className="p-4 bg-gray-100 border border-gray-200 rounded-lg text-gray-700 text-sm">
                                Akun Super Admin tidak mendaftar melalui formulir peserta. Gunakan Dashboard Admin untuk mengelola pendaftar.
                            </div>
                        ) : event.remaining_quota <= 0 && auth?.user ? (
                            <div className="p-4 bg-yellow-50 border border-yellow-200 rounded-lg text-yellow-800">
                                Kuota pendaftaran untuk kegiatan ini sudah penuh.
                            </div>
                        ) : event.category === 'internal' && !auth?.user ? (
                            <div className="p-4 bg-purple-50 border border-purple-200 rounded-lg text-purple-900">
                                Kegiatan ini khusus untuk relawan terdaftar GPL Yuk! Silakan{' '}
                                <Link href={route('login')} className="font-bold underline text-purple-700">
                                    Masuk sebagai Relawan
                                </Link>{' '}
                                atau daftar akun baru.
                            </div>
                        ) : (
                            <form onSubmit={handleSubmit} className="space-y-4">
                                {!auth?.user && (
                                    <>
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700">Nama Lengkap</label>
                                            <input
                                                type="text"
                                                value={data.guest_name}
                                                onChange={(e) => setData('guest_name', e.target.value)}
                                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm"
                                                required
                                            />
                                            {errors.guest_name && <p className="text-red-500 text-xs mt-1">{errors.guest_name}</p>}
                                        </div>
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700">Email</label>
                                            <input
                                                type="email"
                                                value={data.guest_email}
                                                onChange={(e) => setData('guest_email', e.target.value)}
                                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm"
                                                required
                                            />
                                            {errors.guest_email && <p className="text-red-500 text-xs mt-1">{errors.guest_email}</p>}
                                        </div>
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700">Nomor WhatsApp (Aktif)</label>
                                            <input
                                                type="text"
                                                placeholder="Contoh: 081234567890"
                                                value={data.guest_wa}
                                                onChange={(e) => setData('guest_wa', e.target.value)}
                                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm"
                                                required
                                            />
                                            {errors.guest_wa && <p className="text-red-500 text-xs mt-1">{errors.guest_wa}</p>}
                                        </div>
                                    </>
                                )}

                                {auth?.user && (
                                    <div className="p-3 bg-gray-50 rounded-lg text-sm text-gray-600">
                                        Mendaftar sebagai relawan/pengurus: <span className="font-semibold text-gray-900">{auth.user.name}</span> ({auth.user.email})
                                    </div>
                                )}

                                {/* Dynamic Questions from form_schema */}
                                {event.form_schema?.map((field) => (
                                    <div key={field.id}>
                                        <label className="block text-sm font-medium text-gray-700">
                                            {field.label} {field.required && <span className="text-red-500">*</span>}
                                        </label>
                                        {field.type === 'textarea' ? (
                                            <textarea
                                                value={data.answers[field.id] || ''}
                                                onChange={(e) => setData('answers', { ...data.answers, [field.id]: e.target.value })}
                                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm"
                                                rows={3}
                                            />
                                        ) : field.type === 'select' ? (
                                            <select
                                                value={data.answers[field.id] || ''}
                                                onChange={(e) => setData('answers', { ...data.answers, [field.id]: e.target.value })}
                                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm"
                                            >
                                                <option value="">Pilih opsi...</option>
                                                {field.options?.map((opt) => (
                                                    <option key={opt} value={opt}>{opt}</option>
                                                ))}
                                            </select>
                                        ) : (
                                            <input
                                                type="text"
                                                value={data.answers[field.id] || ''}
                                                onChange={(e) => setData('answers', { ...data.answers, [field.id]: e.target.value })}
                                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm"
                                            />
                                        )}
                                        {errors[`answers.${field.id}`] && (
                                            <p className="text-red-500 text-xs mt-1">{errors[`answers.${field.id}`]}</p>
                                        )}
                                    </div>
                                ))}

                                <div className="flex items-center">
                                    <input
                                        type="checkbox"
                                        id="commitment_agreed"
                                        checked={data.commitment_agreed}
                                        onChange={(e) => setData('commitment_agreed', e.target.checked)}
                                        className="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500 h-4 w-4"
                                    />
                                    <label htmlFor="commitment_agreed" className="ml-2 block text-sm text-gray-900">
                                        Saya berkomitmen untuk hadir dan mengikuti kegiatan ini sampai selesai.
                                    </label>
                                </div>
                                {errors.commitment_agreed && <p className="text-red-500 text-xs">{errors.commitment_agreed}</p>}

                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="w-full inline-flex justify-center items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50"
                                >
                                    {processing ? 'Memproses...' : 'Kirim Pendaftaran'}
                                </button>
                            </form>
                        )}
                    </div>
                </div>
            </div>
        </div>
    );
}
