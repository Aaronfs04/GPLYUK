import React from 'react';
import { Head, Link } from '@inertiajs/react';

export default function Index({ events, filters }) {
    return (
        <div className="min-h-screen bg-gray-50 p-6">
            <Head title="Manajemen Kegiatan - Admin GPL Yuk!" />
            <div className="max-w-7xl mx-auto">
                <div className="flex justify-between items-center mb-6">
                    <h1 className="text-2xl font-bold text-gray-900">Manajemen Kegiatan</h1>
                </div>

                <div className="bg-white rounded-lg shadow overflow-hidden">
                    <table className="min-w-full divide-y divide-gray-200">
                        <thead className="bg-gray-50">
                            <tr>
                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Judul</th>
                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kategori</th>
                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sisa Kuota</th>
                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody className="bg-white divide-y divide-gray-200">
                            {events.data?.map((event) => (
                                <tr key={event.id}>
                                    <td className="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{event.title}</td>
                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{event.category}</td>
                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{event.computed_status || event.status}</td>
                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{event.remaining_quota} / {event.quota}</td>
                                    <td className="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                        <Link href={route('admin.events.registrants', event.id)} className="text-emerald-600 hover:text-emerald-900">
                                            Pendaftar
                                        </Link>
                                    </td>
                                </tr>
                            ))}
                            {(!events.data || events.data.length === 0) && (
                                <tr>
                                    <td colSpan="5" className="px-6 py-8 text-center text-sm text-gray-500">
                                        Belum ada kegiatan yang dibuat.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    );
}
