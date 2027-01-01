import React, { useState } from 'react';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

const GROWTH_OPTIONS = [
    { value: '1_month', label: '1 Bulan' },
    { value: '6_months', label: '6 Bulan' },
    { value: '1_year', label: '1 Tahun' },
    { value: 'all_time', label: 'Semua Waktu' },
];

const LEADERBOARD_OPTIONS = [
    { value: 'month', label: 'Bulan Ini' },
    { value: 'semester', label: '6 Bulan' },
    { value: 'all_time', label: 'Semua Waktu' },
];

function GrowthChart({ data }) {
    if (!data || data.length === 0) {
        return <p className="py-10 text-center text-sm text-gray-400">Belum ada data pertumbuhan relawan.</p>;
    }

    const width = 640;
    const height = 220;
    const padX = 36;
    const padY = 24;
    const innerW = width - padX * 2;
    const innerH = height - padY * 2;
    const maxVal = Math.max(1, ...data.map((d) => d.total_count));

    const points = data.map((d, idx) => {
        const x = data.length === 1 ? padX + innerW / 2 : padX + (idx / (data.length - 1)) * innerW;
        const y = padY + innerH - (d.total_count / maxVal) * innerH;
        return { x, y, ...d };
    });

    const linePath = points.map((p, idx) => `${idx === 0 ? 'M' : 'L'} ${p.x} ${p.y}`).join(' ');
    const areaPath =
        points.length > 1
            ? `${linePath} L ${points[points.length - 1].x} ${padY + innerH} L ${points[0].x} ${padY + innerH} Z`
            : '';

    const labelStep = data.length > 12 ? Math.ceil(data.length / 8) : 1;

    return (
        <div className="w-full overflow-x-auto">
            <svg viewBox={`0 0 ${width} ${height}`} className="h-56 w-full min-w-[460px]" role="img" aria-label="Grafik Pertumbuhan Relawan">
                {[0, 0.25, 0.5, 0.75, 1].map((ratio) => {
                    const y = padY + innerH - ratio * innerH;
                    const value = Math.round(maxVal * ratio);
                    return (
                        <g key={ratio}>
                            <line x1={padX} y1={y} x2={width - padX} y2={y} stroke="#e5e7eb" strokeDasharray="3 3" />
                            <text x={padX - 8} y={y + 4} textAnchor="end" className="fill-gray-400 text-[10px]">
                                {value}
                            </text>
                        </g>
                    );
                })}
                {areaPath && <path d={areaPath} fill="#10b981" fillOpacity="0.12" />}
                {points.length > 1 && (
                    <path d={linePath} fill="none" stroke="#047857" strokeWidth="2.5" strokeLinejoin="round" strokeLinecap="round" />
                )}
                {points.map((p, idx) => (
                    <g key={p.key}>
                        <circle cx={p.x} cy={p.y} r="4" className="fill-emerald-700 stroke-white" strokeWidth="1.5">
                            <title>{`${p.label}: ${p.total_count} total (+${p.new_count} baru)`}</title>
                        </circle>
                        {(idx % labelStep === 0 || idx === points.length - 1) && (
                            <text x={p.x} y={height - 6} textAnchor="middle" className="fill-gray-500 text-[10px]">
                                {p.label}
                            </text>
                        )}
                    </g>
                ))}
            </svg>
        </div>
    );
}

export default function GamificationIndex({
    summary,
    growthChart = [],
    attendanceChart = [],
    leaderboard = [],
    filters = { growth_range: '6_months', leaderboard_range: 'all_time' },
    badges = [],
    volunteers = [],
}) {
    const { flash } = usePage().props;
    const [editingBadge, setEditingBadge] = useState(null);

    const badgeForm = useForm({
        name: '',
        description: '',
        image_file: null,
        min_attendance: 1,
        reward_points: 10,
        is_active: true,
    });

    const awardForm = useForm({
        user_id: '',
        badge_id: '',
        note: '',
    });

    const updateFilter = (key, value) => {
        router.get(
            route('admin.gamification.index'),
            { ...filters, [key]: value },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const resetBadgeForm = () => {
        setEditingBadge(null);
        badgeForm.reset();
        badgeForm.clearErrors();
    };

    const startEditBadge = (badge) => {
        setEditingBadge(badge);
        badgeForm.setData({
            name: badge.name,
            description: badge.description,
            image_file: null,
            min_attendance: badge.min_attendance,
            reward_points: badge.reward_points,
            is_active: badge.is_active,
        });
        badgeForm.clearErrors();
    };

    const submitBadge = (e) => {
        e.preventDefault();
        if (editingBadge) {
            badgeForm.transform((data) => ({ ...data, _method: 'put' }));
            badgeForm.post(route('admin.gamification.badges.update', editingBadge.id), {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: resetBadgeForm,
            });
            return;
        }

        badgeForm.transform((data) => data);
        badgeForm.post(route('admin.gamification.badges.store'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: resetBadgeForm,
        });
    };

    const deleteBadge = (badge) => {
        if (!window.confirm(`Hapus badge "${badge.name}"? Riwayat badge ini pada relawan juga akan terhapus.`)) {
            return;
        }
        router.delete(route('admin.gamification.badges.destroy', badge.id), {
            preserveScroll: true,
            onSuccess: () => {
                if (editingBadge?.id === badge.id) {
                    resetBadgeForm();
                }
            },
        });
    };

    const submitAward = (e) => {
        e.preventDefault();
        awardForm.post(route('admin.gamification.award'), {
            preserveScroll: true,
            onSuccess: () => awardForm.reset(),
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        Gamifikasi &amp; Analitik Relawan
                    </h2>
                    <p className="mt-1 text-xs text-gray-500">
                        Kelola master lencana (badge), pemberian apresiasi manual, dan pantau tren keaktifan relawan.
                    </p>
                </div>
            }
        >
            <Head title="Gamifikasi & Analitik Relawan" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    {flash?.success && (
                        <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                            {flash.success}
                        </div>
                    )}
                    {flash?.error && (
                        <div className="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">
                            {flash.error}
                        </div>
                    )}

                    {/* Summary KPI Cards */}
                    <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                        <div className="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                            <span className="text-xs font-medium uppercase tracking-wider text-gray-400">Relawan Aktif</span>
                            <p className="mt-2 text-2xl font-bold text-gray-900">{summary?.total_volunteers ?? 0}</p>
                        </div>
                        <div className="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                            <span className="text-xs font-medium uppercase tracking-wider text-gray-400">Master Badge</span>
                            <p className="mt-2 text-2xl font-bold text-emerald-700">{summary?.total_badges ?? 0}</p>
                        </div>
                        <div className="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                            <span className="text-xs font-medium uppercase tracking-wider text-gray-400">Badge Diraih</span>
                            <p className="mt-2 text-2xl font-bold text-amber-600">{summary?.total_badges_awarded ?? 0}</p>
                        </div>
                        <div className="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                            <span className="text-xs font-medium uppercase tracking-wider text-gray-400">Rata-rata Kehadiran</span>
                            <p className="mt-2 text-2xl font-bold text-emerald-700">{summary?.average_attendance_rate ?? 0}%</p>
                        </div>
                    </div>

                    {/* Charts Row */}
                    <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                        <div className="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                            <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h3 className="text-base font-bold text-gray-900">Pertumbuhan Relawan</h3>
                                    <p className="text-xs text-gray-500">Akumulasi jumlah relawan terdaftar (WIB).</p>
                                </div>
                                <select
                                    value={filters.growth_range}
                                    onChange={(e) => updateFilter('growth_range', e.target.value)}
                                    className="rounded-lg border-gray-300 text-xs font-medium text-gray-700 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                >
                                    {GROWTH_OPTIONS.map((opt) => (
                                        <option key={opt.value} value={opt.value}>{opt.label}</option>
                                    ))}
                                </select>
                            </div>
                            <GrowthChart data={growthChart} />
                        </div>

                        <div className="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                            <div className="mb-4">
                                <h3 className="text-base font-bold text-gray-900">Rasio Kehadiran Kegiatan</h3>
                                <p className="text-xs text-gray-500">10 kegiatan terbaru (peserta hadir dibanding terdaftar).</p>
                            </div>
                            {attendanceChart.length === 0 ? (
                                <p className="py-10 text-center text-sm text-gray-400">Belum ada data kegiatan.</p>
                            ) : (
                                <div className="max-h-60 space-y-3 overflow-y-auto pr-1">
                                    {attendanceChart.map((ev) => (
                                        <div key={ev.event_id} className="space-y-1">
                                            <div className="flex items-center justify-between gap-2 text-xs">
                                                <span className="truncate font-semibold text-gray-800">{ev.title}</span>
                                                <span className="shrink-0 text-gray-500">
                                                    {ev.attended}/{ev.registered} ({ev.rate}%)
                                                </span>
                                            </div>
                                            <div className="h-2.5 w-full overflow-hidden rounded-full bg-gray-100">
                                                <div
                                                    className="h-full rounded-full bg-emerald-600 transition-all"
                                                    style={{ width: `${Math.min(100, Math.max(0, ev.rate))}%` }}
                                                />
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>

                    {/* Leaderboard */}
                    <div className="overflow-hidden rounded-xl border border-gray-100 bg-white shadow-sm">
                        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 p-6">
                            <div>
                                <h3 className="text-base font-bold text-gray-900">Papan Peringkat Relawan (Top 10)</h3>
                                <p className="text-xs text-gray-500">Diurutkan berdasarkan total poin badge, lalu jumlah kehadiran aktif.</p>
                            </div>
                            <select
                                value={filters.leaderboard_range}
                                onChange={(e) => updateFilter('leaderboard_range', e.target.value)}
                                className="rounded-lg border-gray-300 text-xs font-medium text-gray-700 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            >
                                {LEADERBOARD_OPTIONS.map((opt) => (
                                    <option key={opt.value} value={opt.value}>{opt.label}</option>
                                ))}
                            </select>
                        </div>
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200 text-left text-sm">
                                <thead className="bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-600">
                                    <tr>
                                        <th className="px-6 py-3">Peringkat</th>
                                        <th className="px-6 py-3">Nama Relawan</th>
                                        <th className="px-6 py-3">Divisi</th>
                                        <th className="px-6 py-3 text-center">Kehadiran</th>
                                        <th className="px-6 py-3 text-center">Badge</th>
                                        <th className="px-6 py-3 text-right">Total Poin</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100 text-gray-700">
                                    {leaderboard.length === 0 ? (
                                        <tr>
                                            <td colSpan="6" className="px-6 py-8 text-center text-gray-400">
                                                Belum ada data relawan aktif.
                                            </td>
                                        </tr>
                                    ) : (
                                        leaderboard.map((row) => (
                                            <tr key={row.user_id} className="hover:bg-gray-50/70">
                                                <td className="px-6 py-3 font-bold text-gray-900">#{row.rank}</td>
                                                <td className="px-6 py-3 font-semibold text-gray-900">{row.name}</td>
                                                <td className="px-6 py-3 text-xs text-gray-500">{row.division_name}</td>
                                                <td className="px-6 py-3 text-center">{row.attendance_count}</td>
                                                <td className="px-6 py-3 text-center">{row.badge_count}</td>
                                                <td className="px-6 py-3 text-right font-bold text-emerald-700">{row.total_points}</td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {/* Badge Form + Manual Award */}
                    <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                        <form onSubmit={submitBadge} className="space-y-4 rounded-xl border border-gray-100 bg-white p-6 shadow-sm lg:col-span-2">
                            <div className="flex items-center justify-between">
                                <h3 className="text-base font-bold text-gray-900">
                                    {editingBadge ? `Edit Badge: ${editingBadge.name}` : 'Tambah Master Badge'}
                                </h3>
                                {editingBadge && (
                                    <button type="button" onClick={resetBadgeForm} className="text-xs font-semibold text-gray-500 hover:text-gray-700">
                                        Batal Edit
                                    </button>
                                )}
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label className="block text-xs font-semibold text-gray-700">Nama Badge</label>
                                    <input
                                        type="text"
                                        value={badgeForm.data.name}
                                        onChange={(e) => badgeForm.setData('name', e.target.value)}
                                        className="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                        placeholder="Contoh: Pejuang Aksi Pertama"
                                    />
                                    {badgeForm.errors.name && <p className="mt-1 text-xs text-red-600">{badgeForm.errors.name}</p>}
                                </div>
                                <div>
                                    <label className="block text-xs font-semibold text-gray-700">
                                        Gambar Badge (PNG/JPG/WEBP, maks. 3 MB)
                                    </label>
                                    <input
                                        type="file"
                                        accept="image/png,image/jpeg,image/webp"
                                        onChange={(e) => badgeForm.setData('image_file', e.target.files?.[0] ?? null)}
                                        className="mt-1 block w-full text-xs text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-emerald-700 hover:file:bg-emerald-100"
                                    />
                                    {badgeForm.errors.image_file && <p className="mt-1 text-xs text-red-600">{badgeForm.errors.image_file}</p>}
                                </div>
                            </div>

                            <div>
                                <label className="block text-xs font-semibold text-gray-700">Deskripsi</label>
                                <textarea
                                    rows="2"
                                    value={badgeForm.data.description}
                                    onChange={(e) => badgeForm.setData('description', e.target.value)}
                                    className="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                    placeholder="Jelaskan kriteria atau apresiasi badge ini."
                                />
                                {badgeForm.errors.description && <p className="mt-1 text-xs text-red-600">{badgeForm.errors.description}</p>}
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                <div>
                                    <label className="block text-xs font-semibold text-gray-700">Min. Kehadiran (0 = Manual)</label>
                                    <input
                                        type="number"
                                        min="0"
                                        value={badgeForm.data.min_attendance}
                                        onChange={(e) => badgeForm.setData('min_attendance', e.target.value)}
                                        className="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                    />
                                    {badgeForm.errors.min_attendance && <p className="mt-1 text-xs text-red-600">{badgeForm.errors.min_attendance}</p>}
                                </div>
                                <div>
                                    <label className="block text-xs font-semibold text-gray-700">Reward Poin</label>
                                    <input
                                        type="number"
                                        min="0"
                                        value={badgeForm.data.reward_points}
                                        onChange={(e) => badgeForm.setData('reward_points', e.target.value)}
                                        className="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                    />
                                    {badgeForm.errors.reward_points && <p className="mt-1 text-xs text-red-600">{badgeForm.errors.reward_points}</p>}
                                </div>
                                <div className="flex items-end pb-2">
                                    <label className="inline-flex items-center gap-2 text-xs font-semibold text-gray-700">
                                        <input
                                            type="checkbox"
                                            checked={badgeForm.data.is_active}
                                            onChange={(e) => badgeForm.setData('is_active', e.target.checked)}
                                            className="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500"
                                        />
                                        Aktifkan Badge
                                    </label>
                                </div>
                            </div>

                            <div className="flex justify-end">
                                <button
                                    type="submit"
                                    disabled={badgeForm.processing}
                                    className="rounded-lg bg-emerald-700 px-4 py-2 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-emerald-800 disabled:opacity-50"
                                >
                                    {editingBadge ? 'Simpan Perubahan' : 'Buat Badge'}
                                </button>
                            </div>
                        </form>

                        {/* Manual Badge Award */}
                        <form onSubmit={submitAward} className="space-y-4 rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                            <div>
                                <h3 className="text-base font-bold text-gray-900">Beri Badge Manual</h3>
                                <p className="text-xs text-gray-500">Apresiasi khusus dari Admin untuk relawan aktif.</p>
                            </div>

                            <div>
                                <label className="block text-xs font-semibold text-gray-700">Relawan</label>
                                <select
                                    value={awardForm.data.user_id}
                                    onChange={(e) => awardForm.setData('user_id', e.target.value)}
                                    className="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                >
                                    <option value="">Pilih relawan...</option>
                                    {volunteers.map((v) => (
                                        <option key={v.id} value={v.id}>{v.name} ({v.email})</option>
                                    ))}
                                </select>
                                {awardForm.errors.user_id && <p className="mt-1 text-xs text-red-600">{awardForm.errors.user_id}</p>}
                            </div>

                            <div>
                                <label className="block text-xs font-semibold text-gray-700">Badge</label>
                                <select
                                    value={awardForm.data.badge_id}
                                    onChange={(e) => awardForm.setData('badge_id', e.target.value)}
                                    className="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                >
                                    <option value="">Pilih badge...</option>
                                    {badges.map((b) => (
                                        <option key={b.id} value={b.id}>{b.name} (+{b.reward_points} poin)</option>
                                    ))}
                                </select>
                                {awardForm.errors.badge_id && <p className="mt-1 text-xs text-red-600">{awardForm.errors.badge_id}</p>}
                            </div>

                            <div>
                                <label className="block text-xs font-semibold text-gray-700">Catatan (Opsional)</label>
                                <textarea
                                    rows="2"
                                    value={awardForm.data.note}
                                    onChange={(e) => awardForm.setData('note', e.target.value)}
                                    className="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                    placeholder="Terima kasih atas kontribusi luar biasa!"
                                />
                                {awardForm.errors.note && <p className="mt-1 text-xs text-red-600">{awardForm.errors.note}</p>}
                            </div>

                            <button
                                type="submit"
                                disabled={awardForm.processing}
                                className="w-full rounded-lg bg-amber-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-amber-700 disabled:opacity-50"
                            >
                                Berikan Badge
                            </button>
                        </form>
                    </div>

                    {/* Master Badges Grid */}
                    <div className="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                        <div className="mb-4">
                            <h3 className="text-base font-bold text-gray-900">Daftar Master Badge</h3>
                            <p className="text-xs text-gray-500">Badge aktif dengan minimal kehadiran &gt; 0 akan diberikan otomatis saat presensi dicatat.</p>
                        </div>
                        {badges.length === 0 ? (
                            <p className="py-10 text-center text-sm text-gray-400">
                                Belum ada master badge. Buat badge pertama Anda pada formulir di atas.
                            </p>
                        ) : (
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                {badges.map((badge) => (
                                    <div key={badge.id} className="flex flex-col justify-between rounded-xl border border-gray-200 p-4">
                                        <div className="flex items-start gap-3">
                                            <img
                                                src={badge.image_url}
                                                alt={badge.name}
                                                className="h-14 w-14 shrink-0 rounded-xl border border-gray-100 object-cover"
                                            />
                                            <div className="min-w-0 flex-1">
                                                <div className="flex items-center gap-2">
                                                    <h4 className="truncate text-sm font-bold text-gray-900">{badge.name}</h4>
                                                    <span
                                                        className={`shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold ${
                                                            badge.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600'
                                                        }`}
                                                    >
                                                        {badge.is_active ? 'Aktif' : 'Nonaktif'}
                                                    </span>
                                                </div>
                                                <p className="mt-1 line-clamp-2 text-xs text-gray-500">{badge.description}</p>
                                            </div>
                                        </div>

                                        <div className="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 pt-3 text-xs">
                                            <div className="text-gray-600">
                                                <span className="font-semibold text-emerald-700">+{badge.reward_points} poin</span>
                                                {' · '}
                                                {badge.min_attendance > 0 ? `Min. ${badge.min_attendance} hadir` : 'Manual'}
                                                {' · '}
                                                {badge.awarded_count} diraih
                                            </div>
                                            <div className="flex gap-2">
                                                <button
                                                    type="button"
                                                    onClick={() => startEditBadge(badge)}
                                                    className="font-semibold text-emerald-700 hover:underline"
                                                >
                                                    Edit
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() => deleteBadge(badge)}
                                                    className="font-semibold text-red-600 hover:underline"
                                                >
                                                    Hapus
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
