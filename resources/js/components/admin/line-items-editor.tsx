import { Plus, Trash2 } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatPkr } from '@/lib/format';
import type { LineItem, ProductOption } from '@/types';

/**
 * Editable rows of product + quantity (in units/boxes) + cost per unit.
 * Errors use Laravel's dotted keys, e.g. "items.0.product_id".
 */
export default function LineItemsEditor({
    items,
    onChange,
    products,
    errors,
    costLabel = 'Cost / unit',
}: {
    items: LineItem[];
    onChange: (items: LineItem[]) => void;
    products: ProductOption[];
    errors: Record<string, string | undefined>;
    costLabel?: string;
}) {
    const byId = new Map(products.map((product) => [product.id, product]));

    function update(index: number, patch: Partial<LineItem>) {
        onChange(
            items.map((item, i) =>
                i === index ? { ...item, ...patch } : item,
            ),
        );
    }

    function selectProduct(index: number, value: string) {
        const product = byId.get(Number(value));
        update(index, {
            product_id: product ? product.id : '',
            unit_cost: product ? product.cost_price : '',
        });
    }

    const total = items.reduce(
        (sum, item) =>
            sum +
            Number(item.quantity_units || 0) * Number(item.unit_cost || 0),
        0,
    );

    return (
        <div className="space-y-3">
            <div className="hidden grid-cols-[minmax(0,1fr)_7rem_8rem_7rem_2.5rem] gap-2 text-xs font-medium tracking-wide text-muted-foreground uppercase sm:grid">
                <span>Product</span>
                <span>Qty (units)</span>
                <span>{costLabel}</span>
                <span className="text-right">Line total</span>
                <span />
            </div>
            {items.map((item, index) => {
                const product =
                    item.product_id === ''
                        ? undefined
                        : byId.get(item.product_id);

                return (
                    <div
                        key={index}
                        className="grid items-start gap-2 rounded-md border p-2 sm:grid-cols-[minmax(0,1fr)_7rem_8rem_7rem_2.5rem] sm:border-0 sm:p-0"
                    >
                        <div>
                            <select
                                aria-label="Product"
                                value={item.product_id}
                                onChange={(event) =>
                                    selectProduct(index, event.target.value)
                                }
                                className="h-9 w-full rounded-md border bg-transparent px-3 text-sm"
                            >
                                <option value="">Choose a product…</option>
                                {products.map((option) => (
                                    <option key={option.id} value={option.id}>
                                        {option.name} ({option.pieces_per_unit}{' '}
                                        pcs/{option.unit ?? 'unit'}, stock{' '}
                                        {option.stock_units})
                                    </option>
                                ))}
                            </select>
                            <InputError
                                message={errors[`items.${index}.product_id`]}
                            />
                        </div>
                        <div>
                            <Input
                                aria-label="Quantity in units"
                                type="number"
                                min={1}
                                value={item.quantity_units}
                                onChange={(event) =>
                                    update(index, {
                                        quantity_units:
                                            event.target.value === ''
                                                ? ''
                                                : Number(event.target.value),
                                    })
                                }
                            />
                            <InputError
                                message={
                                    errors[`items.${index}.quantity_units`]
                                }
                            />
                        </div>
                        <div>
                            <Input
                                aria-label={costLabel}
                                type="number"
                                step="0.01"
                                min={0}
                                value={item.unit_cost}
                                onChange={(event) =>
                                    update(index, {
                                        unit_cost: event.target.value,
                                    })
                                }
                            />
                            <InputError
                                message={errors[`items.${index}.unit_cost`]}
                            />
                        </div>
                        <div className="flex min-h-9 flex-col justify-center text-right text-sm tabular-nums">
                            {formatPkr(
                                Number(item.quantity_units || 0) *
                                    Number(item.unit_cost || 0),
                            )}
                            {product && (
                                <div className="text-xs text-muted-foreground">
                                    {Number(item.quantity_units || 0) *
                                        product.pieces_per_unit}{' '}
                                    pcs
                                </div>
                            )}
                        </div>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            aria-label="Remove line"
                            onClick={() =>
                                onChange(items.filter((_, i) => i !== index))
                            }
                        >
                            <Trash2 className="text-destructive" />
                        </Button>
                    </div>
                );
            })}
            <InputError message={errors.items} />
            <div className="flex items-center justify-between">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={() =>
                        onChange([
                            ...items,
                            {
                                product_id: '',
                                quantity_units: 1,
                                unit_cost: '',
                            },
                        ])
                    }
                >
                    <Plus /> Add line
                </Button>
                <span className="text-sm font-medium">
                    Total: {formatPkr(total)}
                </span>
            </div>
        </div>
    );
}
