import React, { useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

export default function VolunteerDashboard({
    profile,
    registrations = [],
    badges = [],
    gamificationStats = { total_points: 0, unlocked_count: 0, total_badges: 0, active_attendance_count: 0 },
    unreadNotifications = [],
}) {
    const [notificationQueue, setNotificationQueue] = useState(unreadNotifications);
    const [dismissing, setDismissing] = useState(false);

    const activeNotification = notificationQueue[0] || null;

    const totalEvents = registrations.length;
    const attendedEvents = registrations.filter((r) => r.display_status === 'attended').length;
    const attendanceRate = totalEvents > 0 ? Math.round((attendedEvents / totalEvents) * 100) : 0;

    const dismissNotification = async () => {
        if (!activeNotification || dismissing) {
            return;
        }
        setDismissing(true);
        try {
            await window.axios.post(route('notifications.read', activeNotification.id));
        } finally {
            setNotificationQueue((prev) => prev.slice(1));
            setDismissing(false);
        }
    };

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

            {/* Celebration Modal for Unread Badge Notifications */}
            {activeNotification && (
                <div
                    className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="badge-celebration-title"
                >
                    <div className="w-full max-w-md rounded-2xl bg-white p-6 text-center shadow-2xl">
                        <div className="mx-auto mb-4 flex h-24 w-24 items-center justify-center overflow-hidden rounded-2xl border-4 border-amber-200 bg-amber-50 shadow-sm">
                            {activeNotification.data?.badge_image_url ? (
                                <img
                                    src={activeNotification.data.badge_image_url}
                                    alt={activeNotification.data?.badge_name || 'Badge Baru'}
                                    className="h-full w-full object-cover"
                                />
                            ) : (
                                <span className="text-4xl">🏆</span>
                            )}
                        </div>
                        <span className="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-bold uppercase tracking-wider text-amber-800">
                            Badge Baru Diraih!
                        </span>
                        <h3 id="badge-celebration-title" className="mt-3 text-xl font-bold text-gray-900">
                            {activeNotification.data?.badge_name || 'Apresiasi Relawan'}
                        </h3>
                        <p className="mt-2 text-sm text-gray-600">
                            {activeNotification.data?.message || activeNotification.data?.badge_description}
                        </p>
                        {activeNotification.data?.reward_points != null && (
                            <p className="mt-3 text-sm font-bold text-emerald-700">
                                +{activeNotification.data.reward_points} Poin Reward
                            </p>
                        )}
                        {activeNotification.data?.note && (
                            <p className="mt-2 rounded-lg bg-gray-50 px-3 py-2 text-xs italic text-gray-500">
                                &ldquo;{activeNotification.data.note}&rdquo;
                            </p>
                        )}
                        <button
                            type="button"
                            onClick={dismissNotification}
                            disabled={dismissing}
                            className="mt-6 w-full rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-emerald-800 disabled:opacity-60"
                        >
                            {dismissing ? 'Menyimpan...' : 'Keren! Tutup'}
                        </button>
                    </div>
                </div>
            )}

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
                        <div className="grid grid-cols-2 sm:grid-cols-4 gap-6 w-full md:w-auto border-t md:border-t-0 md:border-l border-gray-100 pt-4 md:pt-0 md:pl-8">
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
                            <div className="text-center">
                                <span className="text-xs text-gray-400 uppercase tracking-wider block">Total Poin</span>
                                <span className="text-2xl font-bold text-amber-600">{gamificationStats?.total_points ?? 0}</span>
                            </div>
                        </div>
                    </div>

                    {/* Badges Showcase Section */}
                    <div className="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                        <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h4 className="text-base font-bold text-gray-900">Koleksi Badge &amp; Apresiasi</h4>
                                <p className="text-xs text-gray-500">
                                    {gamificationStats?.unlocked_count ?? 0} dari {gamificationStats?.total_badges ?? 0} badge berhasil dibuka.
                                </p>
                            </div>
                            <span className="inline-flex items-center rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800 border border-amber-200">
                                {gamificationStats?.total_points ?? 0} Poin Total
                            </span>
                        </div>

                        {badges.length === 0 ? (
                            <p className="py-8 text-center text-sm text-gray-400">
                                Belum ada badge yang tersedia saat ini. Nantikan tantangan apresiasi relawan berikutnya!
                            </p>
                        ) : (
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                {badges.map((badge) => (
                                    <div
                                        key={badge.id}
                                        className={`flex items-start gap-3 rounded-xl border p-4 transition-all ${
                                            badge.is_unlocked
                                                ? 'border-emerald-200 bg-emerald-50/40 shadow-sm'
                                                : 'border-gray-200 bg-gray-50/60 opacity-75'
                                        }`}
                                    >
                                        <img
                                            src={badge.image_url}
                                            alt={badge.name}
                                            className={`h-14 w-14 shrink-0 rounded-xl border object-cover ${
                                                badge.is_unlocked ? 'border-emerald-200' : 'border-gray-200 grayscale opacity-60'
                                            }`}
                                        />
                                        <div className="min-w-0 flex-1">
                                            <div className="flex items-center justify-between gap-2">
                                                <h5 className="truncate text-sm font-bold text-gray-900">{badge.name}</h5>
                                                <span
                                                    className={`shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold ${
                                                        badge.is_unlocked
                                                            ? 'bg-emerald-100 text-emerald-800'
                                                            : 'bg-gray-200 text-gray-600'
                                                    }`}
                                                >
                                                    {badge.is_unlocked ? `+${badge.reward_points} poin` : 'Terkunci'}
                                                </span>
                                            </div>
                                            <p className="mt-1 line-clamp-2 text-xs text-gray-500">{badge.description}</p>
                                            <p className="mt-2 text-[11px] font-medium text-gray-500">
                                                {badge.is_unlocked
                                                    ? `Diraih ${
                                                          badge.awarded_at
                                                              ? new Date(badge.awarded_at).toLocaleDateString('id-ID', {
                                                                    day: 'numeric',
                                                                    month: 'short',
                                                                    year: 'numeric',
                                                                })
                                                              : ''
                                                      }`
                                                    : badge.min_attendance > 0
                                                      ? `Hadir ${badge.min_attendance} kegiatan`
                                                      : 'Apresiasi khusus Admin'}
                                            </p>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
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
