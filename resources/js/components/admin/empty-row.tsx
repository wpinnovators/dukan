import { TableCell, TableRow } from '@/components/ui/table';

export default function EmptyRow({
    colSpan,
    children = 'Nothing to show yet.',
}: {
    colSpan: number;
    children?: React.ReactNode;
}) {
    return (
        <TableRow className="hover:bg-transparent">
            <TableCell
                colSpan={colSpan}
                className="py-12 text-center text-sm text-muted-foreground"
            >
                {children}
            </TableCell>
        </TableRow>
    );
}
