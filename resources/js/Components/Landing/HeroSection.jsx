import React from 'react';
import { Link } from '@inertiajs/react';

export default function HeroSection({ auth }) {
    const primaryHref = auth?.user ? route('dashboard') : route('register');
    const primaryLabel = auth?.user ? 'Ke Dashboard' : 'Gabung Relawan';

    return (
        <section className="relative overflow-hidden bg-gpl-green lg:min-h-[680px] lg:h-[100svh] lg:max-h-[1040px] flex flex-col lg:justify-center">
            {/* Desktop right-side hero photograph */}
            <div className="hidden lg:block absolute inset-y-0 right-0 w-[61%] z-0">
                <img
                    src="/images/landing/hero-photo.png"
                    alt="Aksi relawan Green Planet Leaders"
                    className="w-full h-full object-cover object-center"
                />
            </div>

            {/* Desktop organic green mask overlay */}
            <div
                aria-hidden="true"
                className="hidden lg:block absolute inset-0 z-10 pointer-events-none select-none overflow-hidden"
            >
                <img
                    src="/images/landing/hero-curve-mask.svg"
                    alt=""
                    className="w-full h-[102.22%] max-w-none object-fill"
                />
            </div>

            {/* Desktop decorative leaf bursts */}
            <div
                aria-hidden="true"
                className="hidden lg:block absolute inset-0 z-20 pointer-events-none select-none"
            >
                <img
                    src="/images/landing/hero-accent-top-1.svg"
                    alt=""
                    className="absolute left-[61.9%] top-[14.2%] w-[6.9%] max-w-[133px] animate-gpl-float"
                />
                <img
                    src="/images/landing/hero-accent-top-2.svg"
                    alt=""
                    className="absolute left-[64.8%] top-[10.3%] w-[4.7%] max-w-[90px] animate-gpl-float-delayed"
                />
                <img
                    src="/images/landing/hero-accent-bottom-1.svg"
                    alt=""
                    className="absolute left-[55.2%] top-[72.4%] w-[5.5%] max-w-[106px] animate-gpl-float-delayed"
                />
                <img
                    src="/images/landing/hero-accent-bottom-2.svg"
                    alt=""
                    className="absolute left-[55.3%] top-[80.5%] w-[3.7%] max-w-[71px] animate-gpl-float"
                />
            </div>

            {/* Foreground hero copy and CTAs */}
            <div className="relative z-30 w-full max-w-[1920px] mx-auto px-6 sm:px-10 lg:pl-[6.25%] lg:pr-12 pt-28 sm:pt-32 lg:pt-28 pb-8 lg:pb-12">
                <div className="lg:max-w-[45%] animate-gpl-fade-up">
                    <h1 className="font-display text-white font-normal tracking-normal leading-[0.82] text-[clamp(3.6rem,12vw,5.5rem)] lg:text-[clamp(4.5rem,8.4vw,10.25rem)]">
                        Green Planet
                        <br />
                        Leaders!
                    </h1>

                    <p className="mt-5 lg:mt-8 font-fredoka text-white text-base sm:text-lg lg:text-xl leading-relaxed max-w-[680px]">
                        Lorem Ipsum is simply dummy text of the printing and typesetting industry.
                        Lorem Ipsum has been the industry&apos;s standard dummy text ever since 1966,
                    </p>

                    <div className="mt-7 lg:mt-10 flex flex-wrap items-center gap-4 sm:gap-6">
                        <Link
                            href={primaryHref}
                            className="inline-flex items-center justify-center bg-gpl-yellow text-black border border-black rounded-[10px] px-5 py-2.5 sm:px-6 sm:py-3 font-fredoka font-normal text-xl sm:text-2xl xl:text-[30px] leading-tight transition-all duration-200 hover:-translate-y-0.5 hover:shadow-[4px_4px_0px_#000] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-black focus-visible:ring-offset-2"
                        >
                            {primaryLabel}
                        </Link>
                        <Link
                            href={route('events.index')}
                            className="inline-flex items-center justify-center bg-gpl-cream text-black border border-black rounded-[10px] px-5 py-2.5 sm:px-6 sm:py-3 font-fredoka font-normal text-xl sm:text-2xl xl:text-[30px] leading-tight transition-all duration-200 hover:-translate-y-0.5 hover:shadow-[4px_4px_0px_#000] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-black focus-visible:ring-offset-2"
                        >
                            Lihat Kegiatan
                        </Link>
                    </div>
                </div>
            </div>

            {/* Mobile & tablet stacked hero photo */}
            <div className="lg:hidden relative z-20 px-6 sm:px-10 pb-10">
                <div className="relative overflow-hidden rounded-[28px] border-4 border-gpl-cream/90 shadow-lg aspect-[4/3] sm:aspect-[16/10]">
                    <img
                        src="/images/landing/hero-photo.png"
                        alt="Aksi relawan Green Planet Leaders"
                        className="w-full h-full object-cover object-center"
                    />
                    <img
                        src="/images/landing/hero-accent-bottom-1.svg"
                        alt=""
                        aria-hidden="true"
                        className="absolute -bottom-2 -right-2 w-16 sm:w-20 pointer-events-none select-none"
                    />
                </div>
            </div>
        </section>
    );
}
