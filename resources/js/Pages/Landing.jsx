import { Head, Link } from '@inertiajs/react';

// Komponen = potongan UI yang bisa dipakai ulang
function Navbar() {
  return (
    <nav className="absolute left-1/2 top-4 z-10 flex w-[90%] max-w-4xl -translate-x-1/2 flex-wrap items-center justify-between rounded-full bg-gpl-grey px-4 py-2 text-xs text-white shadow-[0_10px_14.3px_rgba(0,0,0,0.25)] md:top-10 md:flex-nowrap md:px-6 md:py-3">
      <span className="font-body text-lg md:text-[25px]">GPL YUK!</span>
      <ul className="flex w-full flex-wrap items-center justify-center gap-x-3 gap-y-1 font-poppins text-xs font-medium md:w-auto md:flex-nowrap md:justify-start md:gap-4 md:text-sm lg:gap-8 lg:text-base">
        <li className="whitespace-nowrap">Home</li>
        <li className="whitespace-nowrap">About us</li>
        <li className="whitespace-nowrap">Arsip Kegiatan</li>
        <li className="whitespace-nowrap">Contact us</li>
        <li>
          <button className="ml-0 whitespace-nowrap rounded-full bg-white px-4 py-1.5 font-poppins font-medium text-gpl-dark md:ml-2">Register</button>
        </li>
      </ul>
    </nav>
  );
}

function Hero() {
  return (
    <section className="relative overflow-hidden bg-gpl-green text-white">
      {/* Bagian atas: setinggi satu layar */}
      <div className="relative min-h-screen pt-32 md:flex md:items-center md:pt-0">
        {/* Teks */}
        <div className="relative z-10 w-full px-6 md:w-[55%] md:px-0 md:pl-[6.25vw]">
          <h1 className="font-hand text-[clamp(3rem,9.14vw,175.44px)] leading-[0.8]">
            Green Planet<br />Leaders!
          </h1>
          <p className="mt-[clamp(1rem,4.2vw,40px)] max-w-[38vw] text-[clamp(0.875rem,1.04vw,20px)] leading-[1.1] font-normal max-md:max-w-none" >
            Lorem Ipsum is simply dummy text of the printing and typesetting industry.
            Lorem Ipsum has been the industry's standard dummy text ever since 1966.
          </p>
          <div className="mt-[clamp(1rem,2.4vw,48px)] flex flex-wrap gap-[clamp(0.75rem,1.3vw,25px)]">
            <button className="rounded-lg border border-gpl-dark bg-gpl-yellow px-[0.3em] py-[0.3em] text-[clamp(1rem,1.667vw,32px)] font-normal leading-tight text-black">
              Gabung Relawan
            </button>
            <button className="rounded-lg border border-gpl-dark bg-gpl-cream px-[0.3em] py-[0.3em] text-[clamp(1rem,1.667vw,32px)] font-normal leading-tight text-black">
              Lihat Kegiatan
            </button>
          </div>
        </div>

        {/* Foto: di HP di bawah teks, di desktop menempel kanan setinggi hero */}
        <div className="foto-bergerigi mt-10 h-64 bg-gpl-olive md:absolute md:inset-y-0 md:right-0 md:mt-0 md:h-auto md:w-[58%]">
          <img
            src="/images/hero.jpg"
            alt="Kegiatan Green Planet Leaders"
            className="h-full w-full object-cover"
          />
        </div>
      </div>

    </section>
  );
}

const tema = {
  kuning: { kartu: 'kartu-3d--kuning', muka: 'bg-gpl-yellow text-gpl-grey' },
  hijau: { kartu: 'kartu-3d--hijau', muka: 'bg-gpl-green text-white' },
};

const events = [
  { tema: 'kuning', title: 'Lorem\nIpsum' },
  { tema: 'hijau', title: 'Lorem\nIpsum' },
  { tema: 'kuning', title: 'Lorem\nIpsum' },
  { tema: 'hijau', title: 'Lorem\nIpsum' },
];

function Events() {
  return (
    <section className="bg-gpl-cream">
      <div className="relative z-10 bg-gpl-green px-6 pt-20 text-center text-white">
        <h2 className="font-hand text-[clamp(3rem,9.14vw,175.44px)] leading-[1]">Oncoming Event</h2>
        <p className="mx-auto max-w-2xl font-body font-normal text-[clamp(0.875rem,1.04vw,20px)]">
          Lorem Ipsum is simply dummy text of the printing and typesetting industry.
          Lorem Ipsum has been the industry's standard dummy text ever since 1966.
        </p>
      </div>

      {/* Gerigi: kotak hijau yang dipotong, dengan rasio sama seperti file desain */}
      <div className="relative -mt-px aspect-[1920/295] w-full">
        <div className="gerigi-bawah h-full w-full bg-gpl-green" />

        {/* Daun: clip-path tidak bisa membuat lengkung, jadi ditaruh terpisah */}
        <svg
          viewBox="0 0 2040 295"
          className="pointer-events-none absolute inset-0 h-full w-full"
          aria-hidden="true"
        >
          <g transform="translate(0 -88.5)">
            <path className="fill-gpl-green" d="M426.185 179.222C474.656 167.442 491.31 207.279 493.578 228.67C474.11 229.4 433.375 220.532 426.185 179.222Z" />
            <path className="fill-gpl-green" d="M407.069 189.08C440.892 210.25 427.388 242.04 416.409 255.289C405.115 244.55 387.435 216.275 407.069 189.08Z" />
            <path className="fill-gpl-green" d="M1826.45 187.239C1857.29 249.677 1808.1 284.522 1779.65 294.139C1772.71 267.84 1772.36 209.64 1826.45 187.239Z" />
            <path className="fill-gpl-green" d="M1851.19 189.021C1897.52 194.898 1898.79 235.304 1893.63 254.772C1876.36 248.912 1843.69 227.557 1851.19 189.021Z" />
          </g>
        </svg>
      </div>

      <div className="-mt-[2.3vw] pb-[8vw]">
        <div className="mx-auto grid max-w-[1920px] grid-cols-1 gap-[clamp(1rem,1vw,19px)] px-[6.25vw] sm:grid-cols-2 lg:grid-cols-4">
          {events.map((e, i) => (
            <div key={i} className={`kartu-3d ${tema[e.tema].kartu}`}>
              <div className={`relative flex aspect-[344/449] flex-col justify-center py-[44px] px-[clamp(1rem,2.3vw,44px)] ${tema[e.tema].muka}`}>
                <h3 className="whitespace-pre-line font-hand text-[clamp(2rem,4.57vw,87.72px)] leading-[0.8]">
                  {e.title}
                </h3>
                <p className="mt-[clamp(1rem,2.4vw,46px)] text-[clamp(0.875rem,1.04vw,20px)] font-normal leading-[1.2]">
                  Lorem Ipsum is simply dummy text of the printing and typesetting industry. Lorem Ipsum has been the industry's standard dummy text ever since 1966,
                </p>
              </div>
            </div>
          ))}
        </div>
      </div>
    </section>
  );
}

function Gallery() {
  return (
    <section className="grid grid-cols-2 md:grid-cols-4">
      {[1, 2, 3, 4].map((n) => (
        <div key={n} className="flex h-48 items-center justify-center bg-gray-300 text-sm">[ foto {n} ]</div>
      ))}
    </section>
  );
}

function ProgramSection({ title, bg, reverse }) {
  return (
    <section className={`${bg} px-6 py-20 text-white`}>
      <div className={`mx-auto flex max-w-5xl flex-col items-center gap-8 md:flex-row ${reverse ? 'md:flex-row-reverse' : ''}`}>
        <div className="relative h-56 w-full md:w-1/2">
          <div className="absolute left-0 top-0 h-32 w-32 bg-gpl-dark" />
          <div className="absolute left-16 top-16 h-32 w-40 bg-gpl-yellow" />
          <div className="absolute left-32 top-32 h-20 w-40 bg-gpl-orange" />
        </div>
        <div className="md:w-1/2">
          <h2 className="font-hand text-5xl">{title}</h2>
          <p className="mt-3 text-sm">Lorem Ipsum is simply dummy text of the printing and typesetting industry.</p>
          <button className="mt-4 rounded bg-gpl-yellow px-4 py-1 text-sm text-gpl-dark">Gabung Relawan</button>
        </div>
      </div>
    </section>
  );
}

function Footer() {
  return (
    <footer className="bg-gpl-cream px-6 py-12">
      <div className="mx-auto flex max-w-5xl flex-col justify-between gap-6 md:flex-row">
        <p className="font-hand text-3xl text-gpl-dark">"Green Planet Learners become Green Planet Leaders."</p>
        <div className="text-sm">
          <h4 className="font-semibold">Get in touch with Us</h4>
          <p>Phone: +62 xxx xxx xxx</p>
          <p>Email: GPLyuk@gmail.com</p>
        </div>
      </div>
    </footer>
  );
}

// Komponen utama yang dirender Inertia
export default function Landing() {
  return (
    <div className="font-body overflow-x-clip">
      <Head title="Green Planet Leaders" />
      <Navbar />
      <Hero />
      <Events />
      <Gallery />
      <ProgramSection title="Volunteer" bg="bg-gpl-cream !text-gpl-dark" />
      <ProgramSection title="Talkshow" bg="bg-gpl-olive" reverse />
      <ProgramSection title="Eco Literature" bg="bg-gpl-dark" />
      <ProgramSection title="Picnic" bg="bg-gpl-green" reverse />
      <Footer />
    </div>
  );
}