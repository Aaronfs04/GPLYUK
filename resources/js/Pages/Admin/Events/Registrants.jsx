import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

function formatAnswers(answers) {
    if (!answers || typeof answers !== 'object') return '-';
    const entries = Object.entries(answers).filter(([, val]) => val !== null && val !== '');
    return entries.length > 0 ? entries.map(([k, v]) => `${k}: ${v}`).join('; ') : '-';
}

export default function Registrants({ event, guestRegistrants = [], volunteerRegistrants = [] }) {
    const { flash, errors } = usePage().props;
    const [tab, setTab] = useState('guest');
    const [processingId, setProcessingId] = useState(null);

    const handleAccept = (guest) => {
        setProcessingId(guest.id);
        router.patch(
            route('admin.events.registrants.accept', [event.id, guest.id]),
            {},
            {
                preserveScroll: true,
                onFinish: () => setProcessingId(null),
            }
        );
    };

    const handleReject = (guest) => {
        const note = window.prompt(`Catatan penolakan untuk ${guest.guest_name} (opsional):`, '');
        if (note === null) return;

        setProcessingId(guest.id);
        router.patch(
            route('admin.events.registrants.reject', [event.id, guest.id]),
            { admin_note: note || null },
            {
                preserveScroll: true,
                onFinish: () => setProcessingId(null),
            }
        );
    };

    const topError = errors?.quota || errors?.registration;

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <Link href={route('admin.events.index')} className="text-xs text-gray-500 hover:text-gray-700">
                            &larr; Kembali ke Daftar Kegiatan
                        </Link>
                        <h2 className="text-xl font-bold text-gray-900 mt-1">{event.title}</h2>
                        <p className="text-xs text-gray-500">
                            Sisa Kuota: {event.remaining_quota} / {event.quota} | Status: {event.computed_status || event.status}
                        </p>
                    </div>
                    <div className="flex items-center gap-2">
                        <a
                            href={route('admin.events.export', { event: event.id, format: 'csv' })}
                            className="px-3 py-2 rounded-md border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50"
                        >
                            Export CSV
                        </a>
                        <a
                            href={route('admin.events.export', { event: event.id, format: 'xlsx' })}
                            className="px-3 py-2 rounded-md bg-emerald-700 text-xs font-semibold text-white hover:bg-emerald-800"
                        >
                            Export Excel (.xlsx)
                        </a>
                    </div>
                </div>
            }
        >
            <Head title={`Pendaftar - ${event.title}`} />

            <div className="py-8">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                    {flash?.success && (
                        <div className="rounded-lg bg-emerald-50 p-4 border border-emerald-200 text-emerald-800 text-sm">
                            {flash.success}
                        </div>
                    )}
                    {(flash?.error || topError) && (
                        <div className="rounded-lg bg-red-50 p-4 border border-red-200 text-red-800 text-sm">
                            {flash?.error || topError}
                        </div>
                    )}

                    <div className="border-b border-gray-200 bg-white px-6 rounded-t-lg">
                        <nav className="-mb-px flex space-x-8">
                            <button
                                type="button"
                                onClick={() => setTab('guest')}
                                className={`${tab === 'guest' ? 'border-emerald-500 text-emerald-600' : 'border-transparent text-gray-500 hover:text-gray-700'} whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm`}
                            >
                                Partisipan Publik ({guestRegistrants.length})
                            </button>
                            <button
                                type="button"
                                onClick={() => setTab('volunteer')}
                                className={`${tab === 'volunteer' ? 'border-emerald-500 text-emerald-600' : 'border-transparent text-gray-500 hover:text-gray-700'} whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm`}
                            >
                                Relawan Internal ({volunteerRegistrants.length})
                            </button>
                        </nav>
                    </div>

                    {tab === 'guest' ? (
                        <div className="bg-white rounded-b-lg shadow overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama & Email</th>
                                        <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">WhatsApp</th>
                                        <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jawaban Form</th>
                                        <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status Approval</th>
                                        <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kehadiran</th>
                                        <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody className="bg-white divide-y divide-gray-200">
                                    {guestRegistrants.map((guest) => (
                                        <tr key={guest.id}>
                                            <td className="px-6 py-4 whitespace-nowrap">
                                                <div className="text-sm font-medium text-gray-900">{guest.guest_name}</div>
                                                <div className="text-xs text-gray-500">{guest.guest_email}</div>
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{guest.guest_wa}</td>
                                            <td className="px-6 py-4 text-xs text-gray-600 max-w-xs break-words">
                                                {formatAnswers(guest.answers)}
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap">
                                                <span className={`px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${
                                                    guest.approval_status === 'accepted' ? 'bg-green-100 text-green-800' :
                                                    guest.approval_status === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800'
                                                }`}>
                                                    {guest.approval_status}
                                                </span>
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap text-xs text-gray-500">
                                                {guest.display_status}
                                                {guest.check_in_time ? ` (${guest.check_in_time})` : ''}
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap text-xs font-medium space-x-2">
                                                {guest.approval_status !== 'accepted' && (
                                                    <button
                                                        type="button"
                                                        disabled={processingId === guest.id}
                                                        onClick={() => handleAccept(guest)}
                                                        className="px-2.5 py-1 rounded bg-emerald-600 text-white hover:bg-emerald-700 disabled:opacity-50"
                                                    >
                                                        Terima
                                                    </button>
                                                )}
                                                {guest.approval_status === 'pending' && (
                                                    <button
                                                        type="button"
                                                        disabled={processingId === guest.id}
                                                        onClick={() => handleReject(guest)}
                                                        className="px-2.5 py-1 rounded bg-red-600 text-white hover:bg-red-700 disabled:opacity-50"
                                                    >
                                                        Tolak
                                                    </button>
                                                )}
                                                {guest.whatsapp_url && (
                                                    <a
                                                        href={guest.whatsapp_url}
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        className="inline-block px-2.5 py-1 rounded bg-green-50 text-green-700 border border-green-200 hover:bg-green-100"
                                                    >
                                                        WhatsApp
                                                    </a>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                    {guestRegistrants.length === 0 && (
                                        <tr>
                                            <td colSpan="6" className="px-6 py-8 text-center text-sm text-gray-500">
                                                Belum ada pendaftar publik.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <div className="bg-white rounded-b-lg shadow overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama Relawan</th>
                                        <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Divisi</th>
                                        <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jawaban Form</th>
                                        <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kehadiran</th>
                                        <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Waktu Check-In</th>
                                    </tr>
                                </thead>
                                <tbody className="bg-white divide-y divide-gray-200">
                                    {volunteerRegistrants.map((vol) => (
                                        <tr key={vol.id}>
                                            <td className="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{vol.user?.name}</td>
                                            <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{vol.user?.division?.name || '-'}</td>
                                            <td className="px-6 py-4 text-xs text-gray-600 max-w-xs break-words">{formatAnswers(vol.answers)}</td>
                                            <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{vol.display_status}</td>
                                            <td className="px-6 py-4 whitespace-nowrap text-xs text-gray-500">{vol.check_in_time || '-'}</td>
                                        </tr>
                                    ))}
                                    {volunteerRegistrants.length === 0 && (
                                        <tr>
                                            <td colSpan="5" className="px-6 py-8 text-center text-sm text-gray-500">
                                                Belum ada relawan terdaftar.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
