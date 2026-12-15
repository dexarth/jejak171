import { Badge } from '@/components/ui/badge';
import type { ProgramStatusOption, ProgramStatusValue } from '@/types';

const variants: Record<
    ProgramStatusValue,
    'default' | 'secondary' | 'outline' | 'destructive'
> = {
    draft: 'secondary',
    registration_open: 'default',
    completed: 'outline',
    cancelled: 'destructive',
};

export function ProgramStatusBadge({
    status,
}: {
    status: ProgramStatusOption;
}) {
    return <Badge variant={variants[status.value]}>{status.label}</Badge>;
}
