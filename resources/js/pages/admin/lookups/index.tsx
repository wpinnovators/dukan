import { Form, router } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import LookupController from '@/actions/App/Http/Controllers/Admin/LookupController';
import DetailPage, { Panel } from '@/components/admin/detail-page';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useCan } from '@/hooks/use-can';
import { index } from '@/routes/admin/lookups';
import type { Lookup } from '@/types';

function LookupPanel({
    title,
    singular,
    items,
    form,
    destroyUrl,
}: {
    title: string;
    singular: string;
    items: Lookup[];
    form: ReturnType<typeof LookupController.storeCategory.form>;
    destroyUrl: (id: number) => string;
}) {
    const can = useCan();

    return (
        <Panel
            title={title}
            actions={<Badge variant="secondary">{items.length}</Badge>}
        >
            {can('catalog.manage') && (
                <Form
                    {...form}
                    resetOnSuccess
                    options={{ preserveScroll: true }}
                    className="border-b p-4"
                >
                    {({ processing, errors }) => (
                        <div className="space-y-1">
                            <div className="flex gap-2">
                                <Input
                                    name="name"
                                    placeholder={`New ${singular}`}
                                    aria-label={`New ${singular}`}
                                    required
                                />
                                <Button disabled={processing}>Add</Button>
                            </div>
                            <InputError message={errors.name} />
                        </div>
                    )}
                </Form>
            )}
            <ul className="divide-y">
                {items.map((item) => (
                    <li
                        key={item.id}
                        className="flex items-center justify-between px-4 py-2.5 text-sm"
                    >
                        <span className="font-medium">{item.name}</span>
                        <span className="flex items-center gap-2">
                            <span className="text-xs text-muted-foreground">
                                {item.products_count ?? 0} products
                            </span>
                            {can('records.delete') && (
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    aria-label={`Delete ${item.name}`}
                                    onClick={() =>
                                        confirm(`Delete ${item.name}?`) &&
                                        router.delete(destroyUrl(item.id), {
                                            preserveScroll: true,
                                        })
                                    }
                                >
                                    <Trash2 className="text-destructive" />
                                </Button>
                            )}
                        </span>
                    </li>
                ))}
                {items.length === 0 && (
                    <li className="px-4 py-8 text-center text-sm text-muted-foreground">
                        None yet.
                    </li>
                )}
            </ul>
        </Panel>
    );
}

export default function LookupsIndex({
    categories,
    units,
}: {
    categories: Lookup[];
    units: Lookup[];
}) {
    return (
        <DetailPage
            title="Categories & units"
            description="Group products into categories, and define the packs you buy in (box, carton, bag…)."
            breadcrumbs={[{ title: 'Categories & units', href: index() }]}
        >
            <div className="grid items-start gap-6 md:grid-cols-2">
                <LookupPanel
                    title="Categories"
                    singular="category"
                    items={categories}
                    form={LookupController.storeCategory.form()}
                    destroyUrl={(id) =>
                        LookupController.destroyCategory.url(id)
                    }
                />
                <LookupPanel
                    title="Units"
                    singular="unit"
                    items={units}
                    form={LookupController.storeUnit.form()}
                    destroyUrl={(id) => LookupController.destroyUnit.url(id)}
                />
            </div>
        </DetailPage>
    );
}
