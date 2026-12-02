import { Link } from '@inertiajs/react';
import PayableController from '@/actions/App/Http/Controllers/Admin/PayableController';
import IndexPage from '@/components/admin/index-page';
import {
    Table,
    TableBody,
    TableCell,
    TableFooter,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatPkr } from '@/lib/format';
import { index } from '@/routes/admin/payables';

type BrandBalance = { id: number; name: string; balance: number };

export default function PayablesIndex({
    brands,
    total,
}: {
    brands: BrandBalance[];
    total: number;
}) {
    return (
        <IndexPage
            title="Payables"
            description="What the shop owes each brand: delivery bills minus payments."
        >
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Brand</TableHead>
                        <TableHead className="text-right">Owed</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {brands.length === 0 && (
                        <TableRow>
                            <TableCell
                                colSpan={2}
                                className="py-8 text-center text-muted-foreground"
                            >
                                No bills yet. Receiving a delivery adds a bill.
                            </TableCell>
                        </TableRow>
                    )}
                    {brands.map((brand) => (
                        <TableRow key={brand.id}>
                            <TableCell>
                                <Link
                                    href={PayableController.show(brand.id)}
                                    className="font-medium underline-offset-4 hover:underline"
                                >
                                    {brand.name}
                                </Link>
                            </TableCell>
                            <TableCell
                                className={`text-right ${brand.balance > 0 ? 'font-medium' : 'text-muted-foreground'}`}
                            >
                                {formatPkr(brand.balance)}
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
                <TableFooter>
                    <TableRow>
                        <TableCell>Total outstanding</TableCell>
                        <TableCell className="text-right">
                            {formatPkr(total)}
                        </TableCell>
                    </TableRow>
                </TableFooter>
            </Table>
        </IndexPage>
    );
}

PayablesIndex.layout = {
    breadcrumbs: [{ title: 'Payables', href: index() }],
};
