import React, { useState } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Registrants({ event, guestRegistrants, volunteerRegistrants }) {
    const [tab, setTab] = useState('guest'); // 'guest' or 'volunteer'

    return (
        <div className="min-h-screen bg-gray-50 p-6">
            <Head title={`Pendaftar - ${event.title}`} />
            <div className="max-w-7xl mx-auto">
                <div className="mb-6 flex justify-between items-center">
                    <div>
                        <Link href={route('admin.events.index')} className="text-sm text-gray-500 hover:text-gray-700">
                            &larr; Kembali ke Daftar Kegiatan
                        </Link>
                        <h1 className="text-2xl font-bold text-gray-900 mt-1">{event.title}</h1>
                        <p className="text-sm text-gray-500">
                            Sisa Kuota: {event.remaining_quota} / {event.quota} | Status: {event.computed_status || event.status}
                        </p>
                    </div>
                </div>

                <div className="border-b border-gray-200 mb-6">
                    <nav className="-mb-px flex space-x-8">
                        <button
                            onClick={() => setTab('guest')}
                            className={`${tab === 'guest' ? 'border-emerald-500 text-emerald-600' : 'border-transparent text-gray-500 hover:text-gray-700'} whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm`}
                        >
                            Partisipan Publik ({guestRegistrants?.length || 0})
                        </button>
                        <button
                            onClick={() => setTab('volunteer')}
                            className={`${tab === 'volunteer' ? 'border-emerald-500 text-emerald-600' : 'border-transparent text-gray-500 hover:text-gray-700'} whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm`}
                        >
                            Relawan Internal ({volunteerRegistrants?.length || 0})
                        </button>
                    </nav>
                </div>

                {tab === 'guest' ? (
                    <div className="bg-white rounded-lg shadow overflow-hidden">
                        <table className="min-w-full divide-y divide-gray-200">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama & Email</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">WhatsApp</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status Approval</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kehadiran</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="bg-white divide-y divide-gray-200">
                                {guestRegistrants?.map((guest) => (
                                    <tr key={guest.id}>
                                        <td className="px-6 py-4 whitespace-nowrap">
                                            <div className="text-sm font-medium text-gray-900">{guest.guest_name}</div>
                                            <div className="text-xs text-gray-500">{guest.guest_email}</div>
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{guest.guest_wa}</td>
                                        <td className="px-6 py-4 whitespace-nowrap">
                                            <span className={`px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${
                                                guest.approval_status === 'accepted' ? 'bg-green-100 text-green-800' :
                                                guest.approval_status === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800'
                                            }`}>
                                                {guest.approval_status}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{guest.display_status}</td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                            {guest.whatsapp_url && (
                                                <a href={guest.whatsapp_url} target="_blank" rel="noopener noreferrer" className="text-green-600 hover:text-green-900 text-xs">
                                                    WhatsApp
                                                </a>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                ) : (
                    <div className="bg-white rounded-lg shadow overflow-hidden">
                        <table className="min-w-full divide-y divide-gray-200">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama Relawan</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Divisi</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kehadiran</th>
                                </tr>
                            </thead>
                            <tbody className="bg-white divide-y divide-gray-200">
                                {volunteerRegistrants?.map((vol) => (
                                    <tr key={vol.id}>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{vol.user?.name}</td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{vol.user?.division?.name || '-'}</td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{vol.display_status}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </div>
    );
}
