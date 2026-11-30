import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import axios from 'axios';

export default function AttendancePortal({
    events = [],
    selectedEvent = null,
    isTodayActive = false,
    summary = { total_registered: 0, total_attended: 0 },
    volunteerRoster = [],
    guestRoster = [],
}) {
    const [activeTab, setActiveTab] = useState('volunteers'); // 'volunteers' | 'guests'
    const [volunteers, setVolunteers] = useState(volunteerRoster);
    const [guests, setGuests] = useState(guestRoster);
    const [liveSummary, setLiveSummary] = useState(summary);
    const [togglingId, setTogglingId] = useState(null);

    const handleEventChange = (eventId) => {
        router.get(
            route('attendance.portal'),
            { event_id: eventId },
            { preserveState: false, preserveScroll: true }
        );
    };

    const handleToggle = async (registrationId, currentPresent) => {
        if (!isTodayActive || togglingId === registrationId) return;

        setTogglingId(registrationId);
        const newPresent = !currentPresent;

        try {
            const res = await axios.post(route('attendance.toggle'), {
                registration_id: registrationId,
                present: newPresent,
            });

            if (res.data?.success) {
                // Update local roster
                if (activeTab === 'volunteers') {
                    setVolunteers((prev) =>
                        prev.map((item) =>
                            item.registration_id === registrationId
                                ? { ...item, is_present: res.data.is_present, check_in_time: res.data.check_in_time }
                                : item
                        )
                    );
                } else {
                    setGuests((prev) =>
                        prev.map((item) =>
                            item.registration_id === registrationId
                                ? { ...item, is_present: res.data.is_present, check_in_time: res.data.check_in_time }
                                : item
                        )
                    );
                }

                if (res.data?.summary) {
                    setLiveSummary(res.data.summary);
                }
            }
        } catch (err) {
            alert('Gagal memperbarui presensi: ' + (err.response?.data?.message || err.message));
        } finally {
            setTogglingId(null);
        }
    };

    const currentRoster = activeTab === 'volunteers' ? volunteers : guests;

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        Portal Presensi Lapangan
                    </h2>

                    {events.length > 0 && (
                        <div className="flex items-center gap-2">
                            <label htmlFor="event-switcher" className="text-xs text-gray-500 font-medium whitespace-nowrap">
                                Pilih Kegiatan:
                            </label>
                            <select
                                id="event-switcher"
                                value={selectedEvent?.id || ''}
                                onChange={(e) => handleEventChange(e.target.value)}
                                className="rounded-lg border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            >
                                {events.map((evt) => (
                                    <option key={evt.id} value={evt.id}>
                                        {evt.title} ({new Date(evt.start_at).toLocaleDateString('id-ID', { day: 'numeric', month: 'short' })})
                                    </option>
                                ))}
                            </select>
                        </div>
                    )}
                </div>
            }
        >
            <Head title="Portal Presensi Lapangan" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8 space-y-6">
                    {/* Status & Metrics Banner */}
                    <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div className="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
                            <span className="text-xs font-medium text-gray-500 uppercase tracking-wider">Status Presensi</span>
                            <div className="mt-2 flex items-center gap-2">
                                <span className={`h-3 w-3 rounded-full ${isTodayActive ? 'bg-emerald-500 animate-pulse' : 'bg-gray-400'}`} />
                                <span className="font-bold text-gray-900 text-lg">
                                    {isTodayActive ? 'Aktif (Hari-H)' : 'Riwayat (Read-Only)'}
                                </span>
                            </div>
                            <p className="text-xs text-gray-400 mt-1">
                                {isTodayActive
                                    ? 'Pencatatan presensi terbuka penuh (00:00 - 23:59 WIB).'
                                    : 'Di luar hari pelaksanaan. Checkbox dinonaktifkan.'}
                            </p>
                        </div>

                        <div className="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
                            <span className="text-xs font-medium text-gray-500 uppercase tracking-wider">Total Peserta Terdaftar</span>
                            <div className="mt-2 text-2xl font-bold text-gray-900">
                                {liveSummary.total_registered} <span className="text-sm font-normal text-gray-500">orang</span>
                            </div>
                            <p className="text-xs text-gray-400 mt-1">Berdasarkan ruang lingkup wewenang Anda.</p>
                        </div>

                        <div className="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
                            <span className="text-xs font-medium text-gray-500 uppercase tracking-wider">Tingkat Kehadiran</span>
                            <div className="mt-2 text-2xl font-bold text-emerald-700">
                                {liveSummary.total_attended} / {liveSummary.total_registered}{' '}
                                <span className="text-sm font-normal text-gray-500">
                                    ({liveSummary.total_registered > 0
                                        ? Math.round((liveSummary.total_attended / liveSummary.total_registered) * 100)
                                        : 0}%)
                                </span>
                            </div>
                            <p className="text-xs text-gray-400 mt-1">Jumlah peserta yang telah dicentang hadir.</p>
                        </div>
                    </div>

                    {/* Mode Riwayat Warning */}
                    {!isTodayActive && selectedEvent && (
                        <div className="rounded-lg bg-amber-50 p-4 border border-amber-200 text-amber-800 text-sm flex items-center gap-2">
                            <span className="text-lg">ℹ️</span>
                            <span>
                                <strong>Mode Riwayat:</strong> Kegiatan ini tidak berlangsung hari ini. Anda dapat melihat daftar kehadiran, namun tidak dapat mengubah status presensi.
                            </span>
                        </div>
                    )}

                    {/* Tabs Navigation */}
                    <div className="border-b border-gray-200 bg-white rounded-t-xl px-6 pt-4 flex gap-6">
                        <button
                            type="button"
                            onClick={() => setActiveTab('volunteers')}
                            className={`pb-4 text-sm font-semibold border-b-2 transition-colors ${
                                activeTab === 'volunteers'
                                    ? 'border-emerald-700 text-emerald-800'
                                    : 'border-transparent text-gray-500 hover:text-gray-700'
                            }`}
                        >
                            Relawan Internal ({volunteers.length})
                        </button>
                        <button
                            type="button"
                            onClick={() => setActiveTab('guests')}
                            className={`pb-4 text-sm font-semibold border-b-2 transition-colors ${
                                activeTab === 'guests'
                                    ? 'border-emerald-700 text-emerald-800'
                                    : 'border-transparent text-gray-500 hover:text-gray-700'
                            }`}
                        >
                            Partisipan Publik ({guests.length})
                        </button>
                    </div>

                    {/* Roster Table */}
                    <div className="bg-white rounded-b-xl shadow-sm border border-t-0 border-gray-100 overflow-hidden">
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200 text-left text-sm">
                                <thead className="bg-gray-50 text-gray-600 font-semibold text-xs uppercase tracking-wider">
                                    <tr>
                                        <th className="px-6 py-4 w-12 text-center">Hadir</th>
                                        <th className="px-6 py-4">Nama Lengkap</th>
                                        <th className="px-6 py-4">Kontak</th>
                                        {activeTab === 'volunteers' ? (
                                            <th className="px-6 py-4">Divisi</th>
                                        ) : (
                                            <th className="px-6 py-4">Email</th>
                                        )}
                                        <th className="px-6 py-4">Waktu Check-In (WIB)</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100 text-gray-700">
                                    {currentRoster.length === 0 ? (
                                        <tr>
                                            <td colSpan="5" className="px-6 py-12 text-center text-gray-400">
                                                Tidak ada peserta terdaftar dalam kategori ini.
                                            </td>
                                        </tr>
                                    ) : (
                                        currentRoster.map((item) => (
                                            <tr
                                                key={item.registration_id}
                                                className={`hover:bg-gray-50/70 transition-colors ${
                                                    item.is_present ? 'bg-emerald-50/30' : ''
                                                }`}
                                            >
                                                <td className="px-6 py-4 text-center">
                                                    <input
                                                        type="checkbox"
                                                        checked={item.is_present}
                                                        disabled={!isTodayActive || togglingId === item.registration_id}
                                                        onChange={() => handleToggle(item.registration_id, item.is_present)}
                                                        className="h-5 w-5 rounded border-gray-300 text-emerald-700 focus:ring-emerald-500 disabled:opacity-40 cursor-pointer disabled:cursor-not-allowed"
                                                    />
                                                </td>
                                                <td className="px-6 py-4 font-medium text-gray-900">
                                                    {item.name}
                                                </td>
                                                <td className="px-6 py-4 text-xs text-gray-500">
                                                    {item.phone_number}
                                                </td>
                                                <td className="px-6 py-4">
                                                    {activeTab === 'volunteers' ? (
                                                        <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-800 border border-emerald-200">
                                                            {item.division_name}
                                                        </span>
                                                    ) : (
                                                        <span className="text-xs text-gray-600">{item.email}</span>
                                                    )}
                                                </td>
                                                <td className="px-6 py-4 text-xs text-gray-500">
                                                    {item.is_present && item.check_in_time ? (
                                                        <span className="font-semibold text-emerald-700">
                                                            {new Date(item.check_in_time).toLocaleTimeString('id-ID', {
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
