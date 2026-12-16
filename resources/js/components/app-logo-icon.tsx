import type { SVGAttributes } from 'react';
import { useId } from 'react';

type Props = SVGAttributes<SVGElement> & {
    /**
     * `tile` (default): the full-colour mark on a navy tile, for light backgrounds and app icons.
     * `white`: a single white mark with no tile, for dark backgrounds such as the sidebar. The tick is cut out of the
     * ballot, so the background shows through. The same drawing is `public/logo-white.svg`.
     */
    variant?: 'tile' | 'white';
};

/**
 * The JEJAK171 mark: a ballot with a tick going into a ballot box. The tile version carries its own colours, so it looks
 * the same in light and dark mode. The same drawing is `public/favicon.svg`.
 */
export default function AppLogoIcon({ variant = 'tile', ...props }: Props) {
    const tickMask = useId();

    if (variant === 'white') {
        return (
            <svg
                {...props}
                viewBox="0 0 512 512"
                xmlns="http://www.w3.org/2000/svg"
            >
                <defs>
                    <mask
                        id={tickMask}
                        maskUnits="userSpaceOnUse"
                        x="0"
                        y="0"
                        width="200"
                        height="200"
                    >
                        <rect width="200" height="200" fill="#fff" />
                        <path
                            d="M81.5 52 L89.5 66 L125.5 42"
                            fill="none"
                            stroke="#000"
                            strokeWidth="9"
                            strokeLinejoin="miter"
                            strokeMiterlimit="4"
                        />
                    </mask>
                </defs>
                <g transform="translate(23.25 35.5) scale(2.45)" fill="#FFFFFF">
                    <rect x="60.5" y="97" width="78.5" height="6" />
                    <g mask={`url(#${tickMask})`}>
                        <g transform="rotate(14.7 100.75 54.5)">
                            <rect
                                x="63.75"
                                y="18.5"
                                width="74"
                                height="72"
                                rx="5.5"
                            />
                        </g>
                    </g>
                    <path
                        d="M15.5 118.5 H175.5 V168.5 H15.5 Z M15.5 118.5 L27.5 97.5 M175.5 118.5 L164 97.5"
                        fill="none"
                        stroke="#FFFFFF"
                        strokeWidth="6.5"
                        strokeLinejoin="miter"
                    />
                </g>
            </svg>
        );
    }

    return (
        <svg
            {...props}
            viewBox="0 0 512 512"
            xmlns="http://www.w3.org/2000/svg"
        >
            <rect width="512" height="512" rx="112" fill="#092841" />
            <g transform="translate(23.25 35.5) scale(2.45)">
                <rect x="60.5" y="97" width="78.5" height="6" fill="#82DBF5" />
                <g transform="rotate(14.7 100.75 54.5)">
                    <rect
                        x="63.75"
                        y="18.5"
                        width="74"
                        height="72"
                        rx="5.5"
                        fill="#FFFFFF"
                    />
                </g>
                <path
                    d="M81.5 52 L89.5 66 L125.5 42"
                    fill="none"
                    stroke="#C71842"
                    strokeWidth="9"
                    strokeLinejoin="miter"
                    strokeMiterlimit="4"
                />
                <path
                    d="M15.5 118.5 H175.5 V168.5 H15.5 Z M15.5 118.5 L27.5 97.5 M175.5 118.5 L164 97.5"
                    fill="none"
                    stroke="#82DBF5"
                    strokeWidth="6.5"
                    strokeLinejoin="miter"
                />
            </g>
        </svg>
    );
}
