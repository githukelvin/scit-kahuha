import { Form, Head, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import UnitController from '@/actions/App/Http/Controllers/Admin/UnitController';
import { DataTable } from '@/components/data-table';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { BreadcrumbItem } from '@/types';
import type { Programme, Unit } from '@/types/domain';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: '/admin' },
    { title: 'Units', href: '/admin/units' },
];

export default function UnitsIndex({
    units,
    programmes,
}: {
    units: Unit[];
    programmes: Programme[];
}) {
    const [editing, setEditing] = useState<Unit | null>(null);
    const [creating, setCreating] = useState(false);

    const columns: ColumnDef<Unit>[] = [
        { accessorKey: 'code', header: 'Code' },
        { accessorKey: 'name', header: 'Name' },
        {
            id: 'programme',
            header: 'Programme',
            cell: ({ row }) => row.original.programme?.code ?? '—',
        },
        { accessorKey: 'credit_hours', header: 'CH' },
        {
            id: 'actions',
            header: '',
            cell: ({ row }) => (
                <div className="flex justify-end gap-1">
                    <Button
                        variant="ghost"
                        size="icon"
                        onClick={() => setEditing(row.original)}
                    >
                        <Pencil className="size-4" />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        onClick={() => {
                            if (
                                confirm(`Delete unit "${row.original.code}"?`)
                            ) {
                                router.delete(
                                    UnitController.destroy(row.original.id).url,
                                );
                            }
                        }}
                    >
                        <Trash2 className="size-4" />
                    </Button>
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title="Units" />
            <div className="space-y-6 px-4 py-6">
                <div className="flex items-end justify-between gap-4">
                    <Heading
                        title="Units"
                        description="Course units per programme."
                    />
                    <Button onClick={() => setCreating(true)}>
                        <Plus className="size-4" /> New unit
                    </Button>
                </div>
                <DataTable columns={columns} data={units} searchKey="name" />
                <UnitDialog
                    open={creating}
                    onClose={() => setCreating(false)}
                    unit={null}
                    programmes={programmes}
                />
                <UnitDialog
                    open={editing !== null}
                    onClose={() => setEditing(null)}
                    unit={editing}
                    programmes={programmes}
                />
            </div>
        </>
    );
}

UnitsIndex.layout = { breadcrumbs };

function UnitDialog({
    open,
    onClose,
    unit,
    programmes,
}: {
    open: boolean;
    onClose: () => void;
    unit: Unit | null;
    programmes: Programme[];
}) {
    const isEdit = unit !== null;
    const action = isEdit
        ? UnitController.update.form(unit.id)
        : UnitController.store.form();

    return (
        <Dialog open={open} onOpenChange={(o) => (o ? null : onClose())}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {isEdit ? 'Edit unit' : 'New unit'}
                    </DialogTitle>
                </DialogHeader>
                <Form
                    {...action}
                    options={{
                        preserveScroll: true,
                    }}
                    className="space-y-4"
                    onSuccess={() => onClose()}
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="programme_id">Programme</Label>
                                <Select
                                    name="programme_id"
                                    defaultValue={
                                        unit?.programme_id?.toString() ??
                                        programmes[0]?.id?.toString() ??
                                        ''
                                    }
                                >
                                    <SelectTrigger id="programme_id">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {programmes.map((p) => (
                                            <SelectItem
                                                key={p.id}
                                                value={p.id.toString()}
                                            >
                                                {p.code} — {p.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError message={errors.programme_id} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="code">Code</Label>
                                <Input
                                    id="code"
                                    name="code"
                                    required
                                    defaultValue={unit?.code ?? ''}
                                    placeholder="SCIT1101"
                                />
                                <InputError message={errors.code} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Name</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    required
                                    defaultValue={unit?.name ?? ''}
                                />
                                <InputError message={errors.name} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="credit_hours">
                                    Credit hours
                                </Label>
                                <Input
                                    id="credit_hours"
                                    name="credit_hours"
                                    type="number"
                                    min={1}
                                    max={6}
                                    required
                                    defaultValue={unit?.credit_hours ?? 3}
                                />
                                <InputError message={errors.credit_hours} />
                            </div>
                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={onClose}
                                >
                                    Cancel
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {isEdit ? 'Save' : 'Create'}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
