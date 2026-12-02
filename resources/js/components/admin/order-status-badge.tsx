import { Badge } from '@/components/ui/badge';
import type { PurchaseOrder } from '@/types';

const variants: Record<
    PurchaseOrder['status'],
    'default' | 'secondary' | 'outline' | 'destructive'
> = {
    ordered: 'default',
    partially_received: 'secondary',
    received: 'outline',
    cancelled: 'destructive',
};

export default function OrderStatusBadge({
    order,
}: {
    order: Pick<PurchaseOrder, 'status' | 'status_label'>;
}) {
    return <Badge variant={variants[order.status]}>{order.status_label}</Badge>;
}
