import React from 'react';
import { Head, Link, router } from '@inertiajs/react';

export default function OrgStructure({ availablePeriods, currentPeriod, members }) {
    const handlePeriodChange = (e) => {
        router.get(route('org-structure.index'), { period: e.target.value }, { preserveState: true });
    };

    return (
        <div className="min-h-screen bg-gray-50 py-12 px-4 sm:px-6 lg:px-8">
            <Head title={`Struktur Organisasi Periode ${currentPeriod} - GPL Yuk!`} />
            <div className="max-w-7xl mx-auto">
                <div className="text-center mb-12">
                    <h1 className="text-3xl font-extrabold text-gray-900 sm:text-4xl">
                        Struktur Organisasi GPL Yuk!
                    </h1>
                    <p className="mt-3 text-lg text-gray-500">
                        Mengenal jajaran kepengurusan dan penggerak di balik setiap aksi pelestarian.
                    </p>

                    {/* Period selector */}
                    <div className="mt-6 flex justify-center items-center space-x-2">
                        <label htmlFor="period" className="text-sm font-medium text-gray-700">Pilih Periode:</label>
                        <select
                            id="period"
                            value={currentPeriod}
                            onChange={handlePeriodChange}
                            className="rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm"
                        >
                            {availablePeriods?.map((p) => (
                                <option key={p} value={p}>{p}</option>
                            ))}
                        </select>
                    </div>
                </div>

                {/* Dewan Pengurus Inti (DPI) */}
                <div className="mb-16">
                    <h2 className="text-2xl font-bold text-center text-gray-800 mb-8 pb-2 border-b-2 border-emerald-500 inline-block">
                        Dewan Pengurus Inti (DPI)
                    </h2>
                    <div className="flex flex-wrap justify-center gap-8">
                        {members.dpi?.map((member) => (
                            <div key={member.id} className="bg-white rounded-xl shadow-sm p-6 text-center w-64 border border-gray-100">
                                {member.photo_url ? (
                                    <img src={member.photo_url} alt={member.name} className="w-28 h-28 mx-auto rounded-full object-cover mb-4 shadow" />
                                ) : (
                                    <div className="w-28 h-28 mx-auto rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-xl mb-4">
                                        {member.name.charAt(0)}
                                    </div>
                                )}
                                <h3 className="font-bold text-gray-900 text-lg">{member.name}</h3>
                                <p className="text-sm font-semibold text-emerald-600 mt-1">{member.position}</p>
                            </div>
                        ))}
                        {(!members.dpi || members.dpi.length === 0) && (
                            <p className="text-gray-500">Belum ada data DPI untuk periode ini.</p>
                        )}
                    </div>
                </div>

                {/* Divisi - Divisi */}
                {Object.entries(members.divisions || {}).map(([divisionName, divMembers]) => (
                    <div key={divisionName} className="mb-12">
                        <h3 className="text-xl font-bold text-gray-800 mb-6 text-center">{divisionName}</h3>
                        <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                            {divMembers.map((member) => (
                                <div key={member.id} className="bg-white rounded-xl shadow-sm p-4 text-center border border-gray-100">
                                    {member.photo_url ? (
                                        <img src={member.photo_url} alt={member.name} className="w-20 h-20 mx-auto rounded-full object-cover mb-3" />
                                    ) : (
                                        <div className="w-20 h-20 mx-auto rounded-full bg-gray-100 text-gray-600 flex items-center justify-center font-bold mb-3">
                                            {member.name.charAt(0)}
                                        </div>
                                    )}
                                    <h4 className="font-bold text-gray-900 text-sm">{member.name}</h4>
                                    <p className="text-xs text-gray-500 mt-0.5">{member.position}</p>
                                </div>
                            ))}
                        </div>
                    </div>
                ))}
            </div>
        </div>
    );
}
