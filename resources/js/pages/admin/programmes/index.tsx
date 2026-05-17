import { Form, Head, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import ProgrammeController from '@/actions/App/Http/Controllers/Admin/ProgrammeController';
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
import type { Programme } from '@/types/domain';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: '/admin' },
    { title: 'Programmes', href: '/admin/programmes' },
];

type Props = { programmes: Programme[] };

export default function ProgrammesIndex({ programmes }: Props) {
    const [editing, setEditing] = useState<Programme | null>(null);
    const [creating, setCreating] = useState(false);

    const columns: ColumnDef<Programme>[] = [
        { accessorKey: 'code', header: 'Code' },
        { accessorKey: 'name', header: 'Name' },
        {
            accessorKey: 'type',
            header: 'Type',
            cell: ({ row }) =>
                row.original.type === 'diploma' ? 'Diploma' : 'B.Tech',
        },
        { accessorKey: 'duration_semesters', header: 'Semesters' },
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
                                confirm(
                                    `Delete programme "${row.original.code}"?`,
                                )
                            ) {
                                router.delete(
                                    ProgrammeController.destroy(row.original.id)
                                        .url,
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
            <Head title="Programmes" />
            <div className="space-y-6 px-4 py-6">
                <div className="flex items-end justify-between gap-4">
                    <Heading
                        title="Programmes"
                        description="SCIT academic programmes (Diploma, B.Tech)."
                    />
                    <Button onClick={() => setCreating(true)}>
                        <Plus className="size-4" /> New programme
                    </Button>
                </div>

                <DataTable
                    columns={columns}
                    data={programmes}
                    searchKey="name"
                />

                <ProgrammeDialog
                    open={creating}
                    onClose={() => setCreating(false)}
                    programme={null}
                />
                <ProgrammeDialog
                    open={editing !== null}
                    onClose={() => setEditing(null)}
                    programme={editing}
                />
            </div>
        </>
    );
}

ProgrammesIndex.layout = { breadcrumbs };

function ProgrammeDialog({
    open,
    onClose,
    programme,
}: {
    open: boolean;
    onClose: () => void;
    programme: Programme | null;
}) {
    const isEdit = programme !== null;
    const action = isEdit
        ? ProgrammeController.update.form(programme.id)
        : ProgrammeController.store.form();

    return (
        <Dialog open={open} onOpenChange={(o) => (o ? null : onClose())}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {isEdit ? 'Edit programme' : 'New programme'}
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
                                <Label htmlFor="code">Code</Label>
                                <Input
                                    id="code"
                                    name="code"
                                    required
                                    defaultValue={programme?.code ?? ''}
                                    placeholder="e.g. DIT"
                                />
                                <InputError message={errors.code} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Name</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    required
                                    defaultValue={programme?.name ?? ''}
                                    placeholder="e.g. Diploma in Information Technology"
                                />
                                <InputError message={errors.name} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="type">Type</Label>
                                <Select
                                    name="type"
                                    defaultValue={programme?.type ?? 'diploma'}
                                >
                                    <SelectTrigger id="type">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="diploma">
                                            Diploma
                                        </SelectItem>
                                        <SelectItem value="btech">
                                            B.Tech
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <InputError message={errors.type} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="duration_semesters">
                                    Duration (semesters)
                                </Label>
                                <Input
                                    id="duration_semesters"
                                    name="duration_semesters"
                                    type="number"
                                    min={1}
                                    max={12}
                                    required
                                    defaultValue={
                                        programme?.duration_semesters ?? 6
                                    }
                                />
                                <InputError
                                    message={errors.duration_semesters}
                                />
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
