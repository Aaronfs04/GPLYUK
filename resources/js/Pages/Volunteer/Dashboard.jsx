import React from 'react';
import { Head, Link } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

export default function VolunteerDashboard({ profile, registrations = [], badges = [], unreadNotifications = [] }) {
    const totalEvents = registrations.length;
    const attendedEvents = registrations.filter((r) => r.display_status === 'attended').length;
    const attendanceRate = totalEvents > 0 ? Math.round((attendedEvents / totalEvents) * 100) : 0;

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        Dashboard Relawan
                    </h2>
                    <Link
                        href={route('profile.edit')}
                        className="inline-flex items-center px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white rounded-lg text-xs font-semibold tracking-wide transition-colors shadow-sm"
                    >
                        Edit Profil Saya
                    </Link>
                </div>
            }
        >
            <Head title="Dashboard Relawan" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8 space-y-6">
                    {/* Profile & Metrics Header */}
                    <div className="bg-white p-6 rounded-xl shadow-sm border border-gray-100 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                        <div className="flex items-center gap-4">
                            <div className="h-16 w-16 rounded-full bg-emerald-700 text-white font-bold text-2xl flex items-center justify-center shadow-sm">
                                {profile?.name?.charAt(0) || 'V'}
                            </div>
                            <div>
                                <h3 className="text-lg font-bold text-gray-900">{profile?.name}</h3>
                                <p className="text-xs text-gray-500">{profile?.email} • {profile?.phone_number || 'Belum isi no WA'}</p>
                                <div className="mt-1 flex items-center gap-2">
                                    <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                        {profile?.division?.name || 'Relawan'}
                                    </span>
                                    {profile?.position && (
                                        <span className="text-xs text-gray-400">
                                            {profile.position}
                                        </span>
                                    )}
                                </div>
                            </div>
                        </div>

                        {/* Quick Stats */}
                        <div className="grid grid-cols-3 gap-6 w-full md:w-auto border-t md:border-t-0 md:border-l border-gray-100 pt-4 md:pt-0 md:pl-8">
                            <div className="text-center">
                                <span className="text-xs text-gray-400 uppercase tracking-wider block">Total Aksi</span>
                                <span className="text-2xl font-bold text-gray-900">{totalEvents}</span>
                            </div>
                            <div className="text-center">
                                <span className="text-xs text-gray-400 uppercase tracking-wider block">Hadir</span>
                                <span className="text-2xl font-bold text-emerald-700">{attendedEvents}</span>
                            </div>
                            <div className="text-center">
                                <span className="text-xs text-gray-400 uppercase tracking-wider block">Kehadiran</span>
                                <span className="text-2xl font-bold text-emerald-700">{attendanceRate}%</span>
                            </div>
                        </div>
                    </div>

                    {/* Event History Section */}
                    <div className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                        <div className="p-6 border-b border-gray-100 flex items-center justify-between">
                            <div>
                                <h4 className="text-base font-bold text-gray-900">Riwayat Keikutsertaan Kegiatan</h4>
                                <p className="text-xs text-gray-500">Daftar kegiatan lingkungan yang telah Anda daftarkan dan status kehadirannya.</p>
                            </div>
                        </div>

                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200 text-left text-sm">
                                <thead className="bg-gray-50 text-gray-600 font-semibold text-xs uppercase tracking-wider">
                                    <tr>
                                        <th className="px-6 py-4">Nama Kegiatan</th>
                                        <th className="px-6 py-4">Jadwal & Lokasi</th>
                                        <th className="px-6 py-4">Status Pendaftaran</th>
                                        <th className="px-6 py-4">Status Kehadiran</th>
                                        <th className="px-6 py-4">Waktu Presensi (WIB)</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100 text-gray-700">
                                    {registrations.length === 0 ? (
                                        <tr>
                                            <td colSpan="5" className="px-6 py-12 text-center text-gray-400">
                                                Anda belum pernah mendaftar pada kegiatan apa pun.
                                            </td>
                                        </tr>
                                    ) : (
                                        registrations.map((reg) => (
                                            <tr key={reg.id} className="hover:bg-gray-50/70 transition-colors">
                                                <td className="px-6 py-4 font-semibold text-gray-900">
                                                    {reg.event?.title || 'Kegiatan'}
                                                </td>
                                                <td className="px-6 py-4 text-xs text-gray-600">
                                                    <div>
                                                        {reg.event?.start_at
                                                            ? new Date(reg.event.start_at).toLocaleDateString('id-ID', {
                                                                  day: 'numeric',
                                                                  month: 'short',
                                                                  year: 'numeric',
                                                              })
                                                            : '-'}
                                                    </div>
                                                    <div className="text-gray-400">{reg.event?.location || '-'}</div>
                                                </td>
                                                <td className="px-6 py-4">
                                                    <span className="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-emerald-50 text-emerald-800 border border-emerald-200">
                                                        {reg.approval_status === 'accepted' ? 'Terkonfirmasi' : reg.approval_status}
                                                    </span>
                                                </td>
                                                <td className="px-6 py-4">
                                                    {reg.display_status === 'attended' && (
                                                        <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                                            Hadir
                                                        </span>
                                                    )}
                                                    {reg.display_status === 'registered' && (
                                                        <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                                            Terdaftar
                                                        </span>
                                                    )}
                                                    {reg.display_status === 'cancelled' && (
                                                        <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                                                            Dibatalkan
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="px-6 py-4 text-xs text-gray-500">
                                                    {reg.check_in_time ? (
                                                        <span className="font-semibold text-emerald-700">
                                                            {new Date(reg.check_in_time).toLocaleTimeString('id-ID', {
                                                                hour: '2-digit',
                                                                minute: '2-digit',
                                                                second: '2-digit',
                                                            })}{' '}
                                                            WIB
                                                        </span>
                                                    ) : (
                                                        <span className="text-gray-400">-</span>
                                                    )}
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
