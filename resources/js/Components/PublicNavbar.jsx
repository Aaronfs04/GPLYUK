import React, { useEffect, useState } from 'react';
import { Link, usePage } from '@inertiajs/react';

const NAV_ITEMS = [
    { label: 'Beranda', routeName: 'home', match: 'home' },
    { label: 'Tentang Kami', routeName: 'about', match: 'about' },
    { label: 'Kegiatan', routeName: 'events.index', match: 'events.*' },
    { label: 'Struktur', routeName: 'org-structure.index', match: 'org-structure.*' },
    { label: 'Artikel', routeName: 'articles.index', match: 'articles.*' },
];

export default function PublicNavbar() {
    const { auth } = usePage().props;
    const [mobileOpen, setMobileOpen] = useState(false);

    useEffect(() => {
        if (!mobileOpen) return undefined;
        const onKeyDown = (event) => {
            if (event.key === 'Escape') {
                setMobileOpen(false);
            }
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [mobileOpen]);

    return (
        <header className="fixed top-4 md:top-7 inset-x-0 z-50 px-4 pointer-events-none">
            <div className="pointer-events-auto max-w-6xl mx-auto">
                <div className="bg-gpl-charcoal rounded-[43px] px-5 sm:px-7 py-3 shadow-[0_10px_14.3px_rgba(0,0,0,0.25)] flex items-center justify-between gap-4">
                    <Link
                        href={route('home')}
                        className="flex items-center gap-2.5 shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gpl-yellow rounded-full pr-1"
                    >
                        <img
                            src="/images/landing/logo-leaf.svg"
                            alt=""
                            aria-hidden="true"
                            className="w-8 h-9 sm:w-9 sm:h-10 object-contain"
                        />
                        <span className="font-fredoka font-semibold text-xl sm:text-[25px] leading-[0.88] text-gpl-cream">
                            GPL
                            <br />
                            YUK!
                        </span>
                    </Link>

                    <nav aria-label="Navigasi utama" className="hidden lg:flex items-center gap-8 xl:gap-10">
                        <div className="flex items-center gap-7 xl:gap-9">
                            {NAV_ITEMS.map((item) => {
                                const isActive = route().current(item.match);
                                return (
                                    <Link
                                        key={item.routeName}
                                        href={route(item.routeName)}
                                        aria-current={isActive ? 'page' : undefined}
                                        className={`font-poppins font-semibold text-[15px] xl:text-base transition-colors whitespace-nowrap focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gpl-yellow rounded ${
                                            isActive
                                                ? 'text-gpl-yellow'
                                                : 'text-white hover:text-gpl-yellow'
                                        }`}
                                    >
                                        {item.label}
                                    </Link>
                                );
                            })}
                        </div>

                        <div className="flex items-center gap-4 shrink-0">
                            {auth?.user ? (
                                <Link
                                    href={route('dashboard')}
                                    className="bg-gpl-cream text-gpl-charcoal border border-gpl-charcoal rounded-[20px] px-5 py-1.5 font-poppins font-semibold text-[15px] xl:text-base hover:bg-gpl-yellow transition-colors whitespace-nowrap focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gpl-yellow"
                                >
                                    Dashboard
                                </Link>
                            ) : (
                                <>
                                    <Link
                                        href={route('login')}
                                        className="font-poppins font-semibold text-[15px] xl:text-base text-white hover:text-gpl-yellow transition-colors whitespace-nowrap focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gpl-yellow rounded"
                                    >
                                        Login
                                    </Link>
                                    <Link
                                        href={route('register')}
                                        className="bg-gpl-cream text-gpl-charcoal border border-gpl-charcoal rounded-[20px] px-5 py-1.5 font-poppins font-semibold text-[15px] xl:text-base hover:bg-gpl-yellow transition-colors whitespace-nowrap focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gpl-yellow"
                                    >
                                        Daftar
                                    </Link>
                                </>
                            )}
                        </div>
                    </nav>

                    <button
                        type="button"
                        onClick={() => setMobileOpen((prev) => !prev)}
                        aria-expanded={mobileOpen}
                        aria-controls="public-navbar-mobile-menu"
                        aria-label="Toggle navigation"
                        className="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded-full text-gpl-cream hover:bg-white/10 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gpl-yellow"
                    >
                        {mobileOpen ? (
                            <svg className="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round">
                                <path d="M6 6l12 12M18 6L6 18" />
                            </svg>
                        ) : (
                            <svg className="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round">
                                <path d="M4 7h16M4 12h16M4 17h16" />
                            </svg>
                        )}
                    </button>
                </div>

                {mobileOpen && (
                    <div
                        id="public-navbar-mobile-menu"
                        className="lg:hidden mt-2 bg-gpl-charcoal rounded-3xl p-5 shadow-xl border border-white/10"
                    >
                        <nav aria-label="Navigasi mobile" className="flex flex-col gap-2">
                            {NAV_ITEMS.map((item) => {
                                const isActive = route().current(item.match);
                                return (
                                    <Link
                                        key={item.routeName}
                                        href={route(item.routeName)}
                                        onClick={() => setMobileOpen(false)}
                                        aria-current={isActive ? 'page' : undefined}
                                        className={`px-3 py-2 rounded-xl font-poppins font-semibold text-base transition-colors ${
                                            isActive
                                                ? 'bg-white/10 text-gpl-yellow'
                                                : 'text-white hover:bg-white/5 hover:text-gpl-yellow'
                                        }`}
                                    >
                                        {item.label}
                                    </Link>
                                );
                            })}
                        </nav>

                        <div className="mt-4 pt-4 border-t border-white/15 flex flex-col sm:flex-row gap-2.5">
                            {auth?.user ? (
                                <Link
                                    href={route('dashboard')}
                                    onClick={() => setMobileOpen(false)}
                                    className="w-full text-center bg-gpl-cream text-gpl-charcoal border border-gpl-charcoal rounded-[20px] px-5 py-2 font-poppins font-semibold text-base hover:bg-gpl-yellow transition-colors"
                                >
                                    Dashboard
                                </Link>
                            ) : (
                                <>
                                    <Link
                                        href={route('login')}
                                        onClick={() => setMobileOpen(false)}
                                        className="w-full text-center border border-white/30 text-white rounded-[20px] px-5 py-2 font-poppins font-semibold text-base hover:bg-white/10 transition-colors"
                                    >
                                        Login
                                    </Link>
                                    <Link
                                        href={route('register')}
                                        onClick={() => setMobileOpen(false)}
                                        className="w-full text-center bg-gpl-cream text-gpl-charcoal border border-gpl-charcoal rounded-[20px] px-5 py-2 font-poppins font-semibold text-base hover:bg-gpl-yellow transition-colors"
                                    >
                                        Daftar
                                    </Link>
                                </>
                            )}
                        </div>
                    </div>
                )}
            </div>
        </header>
    );
}
