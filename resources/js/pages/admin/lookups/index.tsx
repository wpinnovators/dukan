import { Form, router } from '@inertiajs/react';
import { Check, Pencil, Trash2, X } from 'lucide-react';
import { useState } from 'react';
import LookupController from '@/actions/App/Http/Controllers/Admin/LookupController';
import DetailPage, { Panel } from '@/components/admin/detail-page';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useCan } from '@/hooks/use-can';
import { index } from '@/routes/admin/lookups';
import type { Lookup } from '@/types';

type FormProps = ReturnType<typeof LookupController.storeCategory.form>;

function LookupRow({
    item,
    updateForm,
    destroyUrl,
}: {
    item: Lookup;
    updateForm: FormProps;
    destroyUrl: string;
}) {
    const can = useCan();
    const [editing, setEditing] = useState(false);

    if (editing) {
        return (
            <li className="px-4 py-2.5">
                <Form
                    {...updateForm}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setEditing(false)}
                >
                    {({ processing, errors }) => (
                        <div className="space-y-1">
                            <div className="flex items-center gap-2">
                                <Input
                                    name="name"
                                    defaultValue={item.name}
                                    aria-label={`Rename ${item.name}`}
                                    autoFocus
                                    required
                                    onKeyDown={(event) =>
                                        event.key === 'Escape' &&
                                        setEditing(false)
                                    }
                                />
                                <Button
                                    size="icon"
                                    disabled={processing}
                                    aria-label="Save"
                                >
                                    <Check />
                                </Button>
                                <Button
                                    type="button"
                                    size="icon"
                                    variant="ghost"
                                    aria-label="Cancel"
                                    onClick={() => setEditing(false)}
                                >
                                    <X />
                                </Button>
                            </div>
                            <InputError message={errors.name} />
                        </div>
                    )}
                </Form>
            </li>
        );
    }

    return (
        <li className="flex items-center justify-between gap-2 px-4 py-2 text-sm">
            <span className="font-medium">{item.name}</span>
            <span className="flex items-center gap-1">
                <span className="mr-1 text-xs text-muted-foreground">
                    {item.products_count ?? 0} products
                </span>
                {can('catalog.manage') && (
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label={`Rename ${item.name}`}
                        onClick={() => setEditing(true)}
                    >
                        <Pencil />
                    </Button>
                )}
                {can('records.delete') && (
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label={`Delete ${item.name}`}
                        onClick={() =>
                            confirm(`Delete ${item.name}?`) &&
                            router.delete(destroyUrl, { preserveScroll: true })
                        }
                    >
                        <Trash2 className="text-destructive" />
                    </Button>
                )}
            </span>
        </li>
    );
}

function LookupPanel({
    title,
    singular,
    items,
    storeForm,
    updateForm,
    destroyUrl,
}: {
    title: string;
    singular: string;
    items: Lookup[];
    storeForm: FormProps;
    updateForm: (id: number) => FormProps;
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
                    {...storeForm}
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
                    <LookupRow
                        key={item.id}
                        item={item}
                        updateForm={updateForm(item.id)}
                        destroyUrl={destroyUrl(item.id)}
                    />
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
                    storeForm={LookupController.storeCategory.form()}
                    updateForm={(id) =>
                        LookupController.updateCategory.form(id)
                    }
                    destroyUrl={(id) =>
                        LookupController.destroyCategory.url(id)
                    }
                />
                <LookupPanel
                    title="Units"
                    singular="unit"
                    items={units}
                    storeForm={LookupController.storeUnit.form()}
                    updateForm={(id) => LookupController.updateUnit.form(id)}
                    destroyUrl={(id) => LookupController.destroyUnit.url(id)}
                />
            </div>
        </DetailPage>
    );
}
