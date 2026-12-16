import { Link } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

/**
 * Soft vector shapes behind the card: blurred colour blobs, layered waves and a few outlines.
 * Everything is low opacity so it reads the same in light and dark mode.
 */
function VectorBackground() {
    return (
        <svg
            aria-hidden="true"
            viewBox="0 0 1440 900"
            preserveAspectRatio="xMidYMid slice"
            className="pointer-events-none absolute inset-0 -z-10 size-full"
        >
            <defs>
                <linearGradient id="vb-wave-a" x1="0" y1="0" x2="1" y2="0">
                    <stop offset="0" stopColor="#38BDF8" stopOpacity="0.35" />
                    <stop offset="1" stopColor="#1D4ED8" stopOpacity="0.3" />
                </linearGradient>
                <linearGradient id="vb-wave-b" x1="0" y1="0" x2="1" y2="0">
                    <stop offset="0" stopColor="#1D4ED8" stopOpacity="0.28" />
                    <stop offset="1" stopColor="#092347" stopOpacity="0.45" />
                </linearGradient>
                <linearGradient id="vb-wave-c" x1="0" y1="0" x2="1" y2="0">
                    <stop offset="0" stopColor="#092347" stopOpacity="0.55" />
                    <stop offset="1" stopColor="#0E3466" stopOpacity="0.6" />
                </linearGradient>
                <filter
                    id="vb-blur"
                    x="-50%"
                    y="-50%"
                    width="200%"
                    height="200%"
                >
                    <feGaussianBlur stdDeviation="70" />
                </filter>
            </defs>

            {/* Colour blobs */}
            <g filter="url(#vb-blur)">
                <circle
                    cx="1230"
                    cy="140"
                    r="230"
                    fill="#E11D48"
                    fillOpacity="0.16"
                />
                <circle
                    cx="170"
                    cy="190"
                    r="260"
                    fill="#38BDF8"
                    fillOpacity="0.3"
                />
                <circle
                    cx="760"
                    cy="920"
                    r="300"
                    fill="#1D4ED8"
                    fillOpacity="0.2"
                />
            </g>

            {/* Outlines and dots */}
            <g
                fill="none"
                stroke="#1D4ED8"
                strokeOpacity="0.18"
                strokeWidth="1.5"
            >
                <circle cx="1180" cy="190" r="120" />
                <circle cx="1180" cy="190" r="170" strokeOpacity="0.1" />
                <circle cx="210" cy="640" r="90" />
                <circle cx="210" cy="640" r="140" strokeOpacity="0.1" />
                <path
                    d="M1010 470 l60 -60 l60 60 l-60 60 z"
                    strokeOpacity="0.16"
                />
            </g>
            <g fill="#1D4ED8" fillOpacity="0.22">
                {[0, 1, 2, 3, 4].flatMap((row) =>
                    [0, 1, 2, 3, 4, 5].map((col) => (
                        <circle
                            key={`${row}-${col}`}
                            cx={90 + col * 26}
                            cy={110 + row * 26}
                            r="2.2"
                        />
                    )),
                )}
            </g>

            {/* Layered waves along the bottom */}
            <path
                d="M0 640 C 240 570, 420 720, 700 670 S 1190 560, 1440 640 L1440 900 L0 900 Z"
                fill="url(#vb-wave-a)"
            />
            <path
                d="M0 720 C 260 660, 470 800, 760 750 S 1200 660, 1440 730 L1440 900 L0 900 Z"
                fill="url(#vb-wave-b)"
            />
            <path
                d="M0 810 C 300 760, 520 860, 820 825 S 1250 770, 1440 820 L1440 900 L0 900 Z"
                fill="url(#vb-wave-c)"
            />
        </svg>
    );
}

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <div className="relative isolate flex min-h-svh items-center justify-center overflow-hidden bg-gradient-to-br from-sky-50 via-white to-slate-100 p-6 md:p-10 dark:from-[#06192b] dark:via-[#092347] dark:to-[#0E3466]">
            <VectorBackground />

            <div className="w-full max-w-md rounded-xl border bg-card/95 p-8 text-card-foreground shadow-xl shadow-[#092347]/10 backdrop-blur-sm">
                <div className="flex flex-col items-center gap-3 text-center">
                    <Link href={home()} aria-label="JEJAK171">
                        <AppLogoIcon className="size-14" />
                    </Link>
                    <div className="space-y-1">
                        <h1 className="text-xl font-semibold">{title}</h1>
                        {description && (
                            <p className="text-sm text-balance text-muted-foreground">
                                {description}
                            </p>
                        )}
                    </div>
                </div>

                <div className="mt-6">{children}</div>
            </div>
        </div>
    );
}
