import React, { useState } from 'react';
import { Head, useForm, usePage } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

export default function ApplicationForm({ divisions = [], latestApplication = null }) {
    const { flash } = usePage().props;
    const [isReapplying, setIsReapplying] = useState(false);

    const { data, setData, post, processing, errors, reset } = useForm({
        division_choice_id: '',
        cv_file: null,
        extra_fields: {},
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        post(route('volunteer.apply.store'), {
            forceFormData: true,
            onSuccess: () => {
                reset();
                setIsReapplying(false);
            },
        });
    };

    const isPending = latestApplication && latestApplication.status === 'pending';
    const isRejected = latestApplication && latestApplication.status === 'rejected';

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Pendaftaran Relawan Gerakan Peduli Lingkungan
                </h2>
            }
        >
            <Head title="Pendaftaran Relawan" />

            <div className="py-12">
                <div className="mx-auto max-w-4xl sm:px-6 lg:px-8">
                    {flash?.success && (
                        <div className="mb-6 rounded-lg bg-emerald-50 p-4 border border-emerald-200 text-emerald-800 text-sm">
                            {flash.success}
                        </div>
                    )}

                    {flash?.error && (
                        <div className="mb-6 rounded-lg bg-red-50 p-4 border border-red-200 text-red-800 text-sm">
                            {flash.error}
                        </div>
                    )}

                    {/* STATE B: Sedang Ditinjau */}
                    {isPending && (
                        <div className="bg-white p-8 rounded-xl shadow-sm border border-amber-200 text-center">
                            <div className="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-amber-100 text-amber-600 mb-4 text-2xl">
                                ⏳
                            </div>
                            <h3 className="text-xl font-bold text-gray-900 mb-2">
                                Berkas Pendaftaran Anda Sedang Ditinjau
                            </h3>
                            <p className="text-gray-600 max-w-lg mx-auto text-sm leading-relaxed mb-6">
                                Terima kasih telah mendaftar sebagai relawan GPL! Berkas CV Anda untuk{' '}
                                <span className="font-semibold text-gray-800">
                                    {latestApplication.division_name || 'Divisi Pilihan'}
                                </span>{' '}
                                (berkas: <code className="text-xs bg-gray-100 px-2 py-1 rounded">{latestApplication.cv_original_name}</code>)
                                sedang diverifikasi oleh tim Administrator kami.
                            </p>
                            <span className="inline-flex items-center px-4 py-1.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                Status: Menunggu Peninjauan Admin
                            </span>
                        </div>
                    )}

                    {/* STATE C: Ditolak Admin */}
                    {isRejected && !isReapplying && (
                        <div className="bg-white p-8 rounded-xl shadow-sm border border-red-200 text-center">
                            <div className="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-red-100 text-red-600 mb-4 text-2xl">
                                ⚠️
                            </div>
                            <h3 className="text-xl font-bold text-gray-900 mb-2">
                                Pendaftaran Belum Diterima
                            </h3>
                            <p className="text-gray-600 max-w-lg mx-auto text-sm leading-relaxed mb-4">
                                Mohon maaf, pendaftaran Anda untuk{' '}
                                <span className="font-semibold text-gray-800">
                                    {latestApplication.division_name || 'Divisi'}
                                </span>{' '}
                                belum dapat diterima pada periode ini.
                            </p>
                            {latestApplication.admin_note && (
                                <div className="bg-red-50 border border-red-200 rounded-lg p-4 max-w-lg mx-auto text-left mb-6 text-sm text-red-900">
                                    <span className="font-semibold block mb-1 text-xs uppercase tracking-wider text-red-700">Catatan dari Admin:</span>
                                    {latestApplication.admin_note}
                                </div>
                            )}
                            <button
                                type="button"
                                onClick={() => setIsReapplying(true)}
                                className="inline-flex items-center px-6 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white rounded-lg font-medium text-sm transition-colors shadow-sm"
                            >
                                Ajukan Pendaftaran Ulang (Re-apply)
                            </button>
                        </div>
                    )}

                    {/* STATE A atau Re-apply Form */}
                    {(!latestApplication || isReapplying) && (
                        <div className="bg-white p-8 rounded-xl shadow-sm border border-gray-100">
                            <div className="mb-6">
                                <h3 className="text-lg font-bold text-gray-900">
                                    {isReapplying ? 'Formulir Pendaftaran Ulang Relawan' : 'Formulir Pendaftaran Relawan Baru'}
                                </h3>
                                <p className="text-sm text-gray-500">
                                    Pilih divisi yang ingin Anda ikuti dan unggah berkas CV terbaru (PDF / JPG / PNG maks 3 MB).
                                </p>
                            </div>

                            <form onSubmit={handleSubmit} className="space-y-6">
                                <div>
                                    <label htmlFor="division_choice_id" className="block text-sm font-medium text-gray-700 mb-1">
                                        Pilihan Divisi <span className="text-red-500">*</span>
                                    </label>
                                    <select
                                        id="division_choice_id"
                                        value={data.division_choice_id}
                                        onChange={(e) => setData('division_choice_id', e.target.value)}
                                        className="w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm"
                                        required
                                    >
                                        <option value="">-- Pilih Salah Satu Divisi --</option>
                                        {divisions.map((div) => (
                                            <option key={div.id} value={div.id}>
                                                {div.name}
                                            </option>
                                        ))}
                                    </select>
                                    {errors.division_choice_id && (
                                        <p className="mt-1 text-xs text-red-600">{errors.division_choice_id}</p>
                                    )}
                                </div>

                                <div>
                                    <label htmlFor="cv_file" className="block text-sm font-medium text-gray-700 mb-1">
                                        Unggah Berkas CV / Portofolio <span className="text-red-500">*</span>
                                    </label>
                                    <input
                                        id="cv_file"
                                        type="file"
                                        accept=".pdf,.jpg,.jpeg,.png,.webp"
                                        onChange={(e) => setData('cv_file', e.target.files[0])}
                                        className="w-full text-sm text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 cursor-pointer"
                                        required
                                    />
                                    <p className="mt-1 text-xs text-gray-400">
                                        Format berkas: PDF, JPG, PNG, atau WEBP. Maksimal ukuran 3 MB.
                                    </p>
                                    {errors.cv_file && (
                                        <p className="mt-1 text-xs text-red-600">{errors.cv_file}</p>
                                    )}
                                </div>

                                <div className="flex items-center justify-between pt-4 border-t border-gray-100">
                                    {isReapplying && (
                                        <button
                                            type="button"
                                            onClick={() => setIsReapplying(false)}
                                            className="text-sm text-gray-600 hover:text-gray-900"
                                        >
                                            Batal
                                        </button>
                                    )}
                                    <button
                                        type="submit"
                                        disabled={processing}
                                        className="ml-auto inline-flex items-center px-6 py-2.5 bg-emerald-700 hover:bg-emerald-800 disabled:opacity-50 text-white rounded-lg font-medium text-sm transition-colors shadow-sm"
                                    >
                                        {processing ? 'Mengirim...' : 'Kirim Pendaftaran'}
                                    </button>
                                </div>
                            </form>
                        </div>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
