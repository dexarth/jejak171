import { createContext, useContext, useState } from 'react';
import type { ReactNode } from 'react';

type MobileMenu = {
    open: boolean;
    setOpen: (open: boolean) => void;
};

const MobileMenuContext = createContext<MobileMenu | null>(null);

/**
 * Whether the "Lagi" sheet is open on phones. The bottom bar and the top bar both open it, so the state lives
 * above the two.
 */
export function MobileMenuProvider({ children }: { children: ReactNode }) {
    const [open, setOpen] = useState(false);

    return (
        <MobileMenuContext.Provider value={{ open, setOpen }}>
            {children}
        </MobileMenuContext.Provider>
    );
}

export function useMobileMenu(): MobileMenu {
    const context = useContext(MobileMenuContext);

    if (context === null) {
        throw new Error(
            'useMobileMenu must be used inside MobileMenuProvider.',
        );
    }

    return context;
}
