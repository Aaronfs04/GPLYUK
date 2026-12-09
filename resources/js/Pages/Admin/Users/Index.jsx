import Checkbox from '@/Components/Checkbox';
import DangerButton from '@/Components/DangerButton';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Modal from '@/Components/Modal';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';

export default function UsersIndex({ users, divisions = [], roles = [], filters = {} }) {
    const { auth, flash } = usePage().props;
    const [search, setSearch] = useState(filters.search || '');
    const [roleFilter, setRoleFilter] = useState(filters.role || '');
    const [isCreateModalOpen, setIsCreateModalOpen] = useState(false);

    // Form Tambah Manager
    const { data, setData, post, processing, errors, reset, clearErrors } = useForm({
        name: '',
        email: '',
        phone_number: '',
        password: '',
        role_slug: 'sekretaris',
        division_ids: [],
    });

    const handleSearchSubmit = (e) => {
        e.preventDefault();
        router.get(
            route('admin.users.index'),
            {
                search: search || undefined,
                role: roleFilter || undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
            }
        );
    };

    const handleRoleChange = (e) => {
        const selectedRole = e.target.value;
        setRoleFilter(selectedRole);
        router.get(
            route('admin.users.index'),
            {
                search: search || undefined,
                role: selectedRole || undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
            }
        );
    };

    const handleToggleActive = (user) => {
        if (user.id === auth.user.id) {
            alert('Anda tidak dapat menonaktifkan akun sendiri.');
            return;
        }

        const actionText = user.is_active ? 'menonaktifkan' : 'mengaktifkan kembali';
        if (confirm(`Apakah Anda yakin ingin ${actionText} akun ${user.name}?`)) {
            router.patch(
                route('admin.users.toggle-active', user.id),
                {},
                {
                    preserveScroll: true,
                }
            );
        }
    };

    const openCreateModal = () => {
        reset();
        clearErrors();
        setIsCreateModalOpen(true);
    };

    const closeCreateModal = () => {
        setIsCreateModalOpen(false);
        reset();
        clearErrors();
    };

    const handleDivisionCheckbox = (divisionId) => {
        const currentIds = [...data.division_ids];
        const index = currentIds.indexOf(divisionId);
        if (index > -1) {
            currentIds.splice(index, 1);
        } else {
            currentIds.push(divisionId);
        }
        setData('division_ids', currentIds);
    };

    const handleStoreManager = (e) => {
        e.preventDefault();
        post(route('admin.users.managers.store'), {
            onSuccess: () => {
                closeCreateModal();
            },
        });
    };

    const getRoleBadgeClass = (slug) => {
        switch (slug) {
            case 'admin':
                return 'bg-purple-100 text-purple-800 border-purple-200';
            case 'ketua':
                return 'bg-amber-100 text-amber-800 border-amber-200';
            case 'sekretaris':
                return 'bg-blue-100 text-blue-800 border-blue-200';
            case 'bendahara':
                return 'bg-emerald-100 text-emerald-800 border-emerald-200';
            case 'volunteer':
                return 'bg-teal-100 text-teal-800 border-teal-200';
            case 'pending':
                return 'bg-yellow-100 text-yellow-800 border-yellow-200';
            default:
                return 'bg-gray-100 text-gray-800 border-gray-200';
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h2 className="text-xl font-bold leading-tight text-gray-800">
                            Manajemen Pengguna (Admin)
                        </h2>
                        <p className="text-sm text-gray-500 mt-1">
                            Kelola pengguna, buat akun manajer divisi, dan kontrol hak akses sistem.
                        </p>
                    </div>
                    <div>
                        <button
                            type="button"
                            onClick={openCreateModal}
                            className="inline-flex items-center px-4 py-2 bg-emerald-700 hover:bg-emerald-800 active:bg-emerald-900 border border-transparent rounded-lg font-medium text-sm text-white shadow-sm transition duration-150 ease-in-out"
                        >
                            <svg
                                className="w-4 h-4 mr-2"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                    strokeWidth="2"
                                    d="M12 4v16m8-8H4"
                                />
                            </svg>
                            Tambah Akun Manager
                        </button>
                    </div>
                </div>
            }
        >
            <Head title="Manajemen Pengguna" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8 space-y-6">
                    {/* Flash Notifications */}
                    {flash?.success && (
                        <div className="p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center shadow-sm">
                            <svg className="w-5 h-5 mr-3 text-emerald-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fillRule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clipRule="evenodd" />
                            </svg>
                            <span>{flash.success}</span>
                        </div>
                    )}
                    {flash?.error && (
                        <div className="p-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-sm flex items-center shadow-sm">
                            <svg className="w-5 h-5 mr-3 text-rose-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fillRule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clipRule="evenodd" />
                            </svg>
                            <span>{flash.error}</span>
                        </div>
                    )}

                    {/* Filter & Search Controls */}
                    <div className="bg-white p-5 rounded-xl shadow-sm border border-gray-100 flex flex-col md:flex-row gap-4 justify-between items-center">
                        <form onSubmit={handleSearchSubmit} className="w-full md:w-96 flex gap-2">
                            <TextInput
                                type="text"
                                className="w-full text-sm"
                                placeholder="Cari nama, email, atau no. HP..."
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                            />
                            <button
                                type="submit"
                                className="px-4 py-2 bg-gray-800 hover:bg-gray-900 text-white rounded-lg text-sm font-medium transition"
                            >
                                Cari
                            </button>
                        </form>

                        <div className="flex items-center gap-3 w-full md:w-auto justify-end">
                            <label className="text-sm font-medium text-gray-700 whitespace-nowrap">
                                Filter Role:
                            </label>
                            <select
                                className="border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-lg shadow-sm text-sm"
                                value={roleFilter}
                                onChange={handleRoleChange}
                            >
                                <option value="">Semua Role</option>
                                {roles.map((r) => (
                                    <option key={r.id} value={r.slug}>
                                        {r.name}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </div>

                    {/* Users Data Table */}
                    <div className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th className="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                            Pengguna
                                        </th>
                                        <th className="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                            Kontak
                                        </th>
                                        <th className="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                            Role
                                        </th>
                                        <th className="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                            Divisi / Supervisi
                                        </th>
                                        <th className="px-6 py-3.5 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                            Status
                                        </th>
                                        <th className="px-6 py-3.5 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                            Aksi
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="bg-white divide-y divide-gray-200">
                                    {users?.data && users.data.length > 0 ? (
                                        users.data.map((user) => (
                                            <tr key={user.id} className="hover:bg-gray-50/75 transition">
                                                <td className="px-6 py-4 whitespace-nowrap">
                                                    <div className="flex items-center">
                                                        <div className="h-9 w-9 rounded-full bg-emerald-100 text-emerald-800 font-bold flex items-center justify-center text-sm">
                                                            {user.name.charAt(0).toUpperCase()}
                                                        </div>
                                                        <div className="ml-3">
                                                            <div className="text-sm font-semibold text-gray-900">
                                                                {user.name}
                                                                {user.id === auth.user.id && (
                                                                    <span className="ml-2 text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded-full border border-gray-200">
                                                                        Anda
                                                                    </span>
                                                                )}
                                                            </div>
                                                            <div className="text-xs text-gray-500">
                                                                {user.position || '-'}
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td className="px-6 py-4 whitespace-nowrap">
                                                    <div className="text-sm text-gray-900">{user.email}</div>
                                                    <div className="text-xs text-gray-500">{user.phone_number}</div>
                                                </td>
                                                <td className="px-6 py-4 whitespace-nowrap">
                                                    <span
                                                        className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border ${getRoleBadgeClass(
                                                            user.role?.slug
                                                        )}`}
                                                    >
                                                        {user.role?.name || user.role?.slug}
                                                    </span>
                                                </td>
                                                <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                                    {user.division ? (
                                                        <span>{user.division.name}</span>
                                                    ) : user.managed_divisions && user.managed_divisions.length > 0 ? (
                                                        <div className="flex flex-wrap gap-1">
                                                            {user.managed_divisions.map((d) => (
                                                                <span
                                                                    key={d.id}
                                                                    className="bg-blue-50 text-blue-700 text-xs px-2 py-0.5 rounded border border-blue-200"
                                                                >
                                                                    {d.name}
                                                                </span>
                                                            ))}
                                                        </div>
                                                    ) : user.role?.slug === 'admin' || user.role?.slug === 'ketua' ? (
                                                        <span className="text-xs font-medium text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded">
                                                            Semua Divisi
                                                        </span>
                                                    ) : (
                                                        <span className="text-gray-400 italic text-xs">Belum ada divisi</span>
                                                    )}
                                                </td>
                                                <td className="px-6 py-4 whitespace-nowrap text-center">
                                                    {user.is_active ? (
                                                        <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                                            ● Aktif
                                                        </span>
                                                    ) : (
                                                        <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-800">
                                                            ● Nonaktif
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="px-6 py-4 whitespace-nowrap text-right text-sm">
                                                    {user.id === auth.user.id ? (
                                                        <span className="text-xs text-gray-400 italic">Terkunci</span>
                                                    ) : (
                                                        <button
                                                            type="button"
                                                            onClick={() => handleToggleActive(user)}
                                                            className={`px-3 py-1.5 rounded-lg text-xs font-semibold transition ${
                                                                user.is_active
                                                                    ? 'bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200'
                                                                    : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200'
                                                            }`}
                                                        >
                                                            {user.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                                                        </button>
                                                    )}
                                                </td>
                                            </tr>
                                        ))
                                    ) : (
                                        <tr>
                                            <td colSpan="6" className="px-6 py-10 text-center text-gray-500 text-sm">
                                                Tidak ada data pengguna yang cocok dengan kriteria filter.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>

                        {/* Pagination Links */}
                        {users?.links && users.links.length > 3 && (
                            <div className="px-6 py-4 border-t border-gray-100 flex items-center justify-between">
                                <div className="text-xs text-gray-500">
                                    Menampilkan {users.from || 0} - {users.to || 0} dari {users.total} pengguna
                                </div>
                                <div className="flex gap-1">
                                    {users.links.map((link, idx) => (
                                        <Link
                                            key={idx}
                                            href={link.url || '#'}
                                            preserveScroll
                                            preserveState
                                            dangerouslySetInnerHTML={{ __html: link.label }}
                                            className={`px-3 py-1 text-xs rounded-md transition ${
                                                link.active
                                                    ? 'bg-emerald-700 text-white font-semibold'
                                                    : link.url
                                                    ? 'bg-gray-100 text-gray-700 hover:bg-gray-200'
                                                    : 'text-gray-300 cursor-not-allowed'
                                            }`}
                                        />
                                    ))}
                                </div>
                            </div>
                        )}
                    </div>
                </div>
            </div>

            {/* Modal Tambah Akun Manager */}
            <Modal show={isCreateModalOpen} onClose={closeCreateModal} maxWidth="lg">
                <form onSubmit={handleStoreManager} className="p-6">
                    <div className="flex items-center justify-between pb-4 border-b border-gray-100">
                        <h3 className="text-lg font-bold text-gray-900">
                            Tambah Akun Manager Baru
                        </h3>
                        <button
                            type="button"
                            onClick={closeCreateModal}
                            className="text-gray-400 hover:text-gray-500 transition"
                        >
                            <svg className="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path
                                    fillRule="evenodd"
                                    d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                                    clipRule="evenodd"
                                />
                            </svg>
                        </button>
                    </div>

                    <div className="mt-5 space-y-4">
                        <div>
                            <InputLabel htmlFor="manager_name" value="Nama Lengkap *" />
                            <TextInput
                                id="manager_name"
                                type="text"
                                className="mt-1 block w-full text-sm"
                                placeholder="Contoh: Sekretaris Budi"
                                value={data.name}
                                onChange={(e) => setData('name', e.target.value)}
                                required
                            />
                            <InputError message={errors.name} className="mt-1" />
                        </div>

                        <div>
                            <InputLabel htmlFor="manager_email" value="Alamat Email *" />
                            <TextInput
                                id="manager_email"
                                type="email"
                                className="mt-1 block w-full text-sm"
                                placeholder="budi@gplyuk.com"
                                value={data.email}
                                onChange={(e) => setData('email', e.target.value)}
                                required
                            />
                            <InputError message={errors.email} className="mt-1" />
                        </div>

                        <div>
                            <InputLabel htmlFor="manager_phone" value="Nomor WhatsApp *" />
                            <TextInput
                                id="manager_phone"
                                type="text"
                                className="mt-1 block w-full text-sm"
                                placeholder="08123456789 atau 628123456789"
                                value={data.phone_number}
                                onChange={(e) => setData('phone_number', e.target.value)}
                                required
                            />
                            <p className="text-xs text-gray-500 mt-0.5">
                                Format otomatis dinormalisasi ke awalan 628...
                            </p>
                            <InputError message={errors.phone_number} className="mt-1" />
                        </div>

                        <div>
                            <InputLabel htmlFor="manager_password" value="Password Akun *" />
                            <TextInput
                                id="manager_password"
                                type="password"
                                className="mt-1 block w-full text-sm"
                                placeholder="Min 8 karakter, huruf besar/kecil, angka, simbol"
                                value={data.password}
                                onChange={(e) => setData('password', e.target.value)}
                                required
                            />
                            <InputError message={errors.password} className="mt-1" />
                        </div>

                        <div>
                            <InputLabel htmlFor="manager_role" value="Role Manajer (DPI) *" />
                            <select
                                id="manager_role"
                                className="mt-1 block w-full border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm text-sm"
                                value={data.role_slug}
                                onChange={(e) => {
                                    const nextRole = e.target.value;
                                    setData((prev) => ({
                                        ...prev,
                                        role_slug: nextRole,
                                        division_ids: nextRole === 'ketua' ? [] : prev.division_ids,
                                    }));
                                }}
                            >
                                <option value="ketua">Ketua (Super Manager)</option>
                                <option value="sekretaris">Sekretaris (Acara & Humas)</option>
                                <option value="bendahara">Bendahara (Logistik & Kas)</option>
                            </select>
                            <InputError message={errors.role_slug} className="mt-1" />
                        </div>

                        {data.role_slug === 'ketua' ? (
                            <div className="p-3 bg-amber-50 border border-amber-200 rounded-lg text-xs text-amber-800">
                                Role <strong>Ketua</strong> otomatis memiliki akses supervisi penuh ke seluruh divisi tanpa menimpa manager divisi yang sudah ditugaskan.
                            </div>
                        ) : (
                            <div>
                                <InputLabel value="Divisi yang Disupervisi (Pilih 1 atau Lebih):" />
                                <div className="mt-2 grid grid-cols-2 gap-2 p-3 bg-gray-50 rounded-lg border border-gray-200">
                                    {divisions.map((div) => (
                                        <label
                                            key={div.id}
                                            className="flex items-center space-x-2 text-sm text-gray-700 cursor-pointer"
                                        >
                                            <Checkbox
                                                checked={data.division_ids.includes(div.id)}
                                                onChange={() => handleDivisionCheckbox(div.id)}
                                            />
                                            <span>{div.name}</span>
                                        </label>
                                    ))}
                                </div>
                                <p className="text-xs text-gray-500 mt-1">
                                    Divisi yang dicentang akan otomatis menetapkan akun ini sebagai manajernya.
                                </p>
                                <InputError message={errors.division_ids} className="mt-1" />
                            </div>
                        )}
                    </div>

                    <div className="mt-6 flex justify-end gap-3 pt-4 border-t border-gray-100">
                        <SecondaryButton type="button" onClick={closeCreateModal}>
                            Batal
                        </SecondaryButton>
                        <PrimaryButton disabled={processing} className="bg-emerald-700 hover:bg-emerald-800">
                            {processing ? 'Menyimpan...' : 'Simpan Manager'}
                        </PrimaryButton>
                    </div>
                </form>
            </Modal>
        </AuthenticatedLayout>
    );
}
