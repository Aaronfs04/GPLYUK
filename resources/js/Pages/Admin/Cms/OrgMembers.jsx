import React from 'react';
import { Head, Link } from '@inertiajs/react';

export default function OrgMembers({ members, availablePeriods, filters }) {
    return (
        <div className="min-h-screen bg-gray-50 p-6">
            <Head title="Manajemen Struktur Organisasi - Admin CMS" />
            <div className="max-w-7xl mx-auto">
                <div className="flex justify-between items-center mb-6">
                    <h1 className="text-2xl font-bold text-gray-900">CMS Struktur Organisasi</h1>
                </div>

                <div className="bg-white rounded-lg shadow overflow-hidden">
                    <table className="min-w-full divide-y divide-gray-200">
                        <thead className="bg-gray-50">
                            <tr>
                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Foto & Nama</th>
                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jabatan</th>
                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Divisi</th>
                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Periode</th>
                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Urutan</th>
                            </tr>
                        </thead>
                        <tbody className="bg-white divide-y divide-gray-200">
                            {members.data?.map((m) => (
                                <tr key={m.id}>
                                    <td className="px-6 py-4 whitespace-nowrap flex items-center space-x-3">
                                        {m.photo_url ? (
                                            <img src={m.photo_url} alt={m.name} className="w-10 h-10 rounded-full object-cover" />
                                        ) : (
                                            <div className="w-10 h-10 rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-sm">
                                                {m.name.charAt(0)}
                                            </div>
                                        )}
                                        <div className="text-sm font-medium text-gray-900">{m.name}</div>
                                    </td>
                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{m.position}</td>
                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{m.division}</td>
                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{m.period}</td>
                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{m.sort_order}</td>
                                </tr>
                            ))}
                            {(!members.data || members.data.length === 0) && (
                                <tr>
                                    <td colSpan="5" className="px-6 py-8 text-center text-sm text-gray-500">
                                        Belum ada anggota organisasi.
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
