import { Form, Head, router } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import LookupController from '@/actions/App/Http/Controllers/Admin/LookupController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useCan } from '@/hooks/use-can';
import { index } from '@/routes/admin/lookups';
import type { Lookup } from '@/types';

function LookupCard({
    title,
    items,
    form,
    destroyUrl,
}: {
    title: string;
    items: Lookup[];
    form: ReturnType<typeof LookupController.storeCategory.form>;
    destroyUrl: (id: number) => string;
}) {
    const can = useCan();

    return (
        <Card>
            <CardHeader>
                <CardTitle>{title}</CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
                {can('catalog.manage') && (
                    <Form {...form} resetOnSuccess className="flex gap-2">
                        {({ processing, errors }) => (
                            <div className="flex-1 space-y-1">
                                <div className="flex gap-2">
                                    <Input
                                        name="name"
                                        placeholder={`New ${title.toLowerCase().replace(/s$/, '')}`}
                                        required
                                    />
                                    <Button disabled={processing}>Add</Button>
                                </div>
                                <InputError message={errors.name} />
                            </div>
                        )}
                    </Form>
                )}
                <ul className="divide-y rounded-md border">
                    {items.map((item) => (
                        <li
                            key={item.id}
                            className="flex items-center justify-between px-3 py-2 text-sm"
                        >
                            <span>
                                {item.name}
                                <span className="ml-2 text-xs text-muted-foreground">
                                    {item.products_count ?? 0} products
                                </span>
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
                        </li>
                    ))}
                    {items.length === 0 && (
                        <li className="px-3 py-4 text-center text-sm text-muted-foreground">
                            None yet.
                        </li>
                    )}
                </ul>
            </CardContent>
        </Card>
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
        <>
            <Head title="Categories & units" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading
                    title="Categories & units"
                    description="Group products into categories, and define the packs you buy in (box, carton, bag…)."
                />
                <div className="grid gap-4 md:grid-cols-2">
                    <LookupCard
                        title="Categories"
                        items={categories}
                        form={LookupController.storeCategory.form()}
                        destroyUrl={(id) =>
                            LookupController.destroyCategory.url(id)
                        }
                    />
                    <LookupCard
                        title="Units"
                        items={units}
                        form={LookupController.storeUnit.form()}
                        destroyUrl={(id) =>
                            LookupController.destroyUnit.url(id)
                        }
                    />
                </div>
            </div>
        </>
    );
}

LookupsIndex.layout = {
    breadcrumbs: [{ title: 'Categories & units', href: index() }],
};
