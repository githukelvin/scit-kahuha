import { Form, Head, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import UnitOfferingController from '@/actions/App/Http/Controllers/Admin/UnitOfferingController';
import { DataTable } from '@/components/data-table';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { BreadcrumbItem } from '@/types';
import type { AdminUser, Semester, Unit, UnitOffering } from '@/types/domain';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: '/admin' },
    { title: 'Unit Offerings', href: '/admin/unit-offerings' },
];

type Props = {
    offerings: UnitOffering[];
    units: Unit[];
    semesters: Semester[];
    lecturers: AdminUser[];
};

export default function UnitOfferingsIndex({
    offerings,
    units,
    semesters,
    lecturers,
}: Props) {
    const [editing, setEditing] = useState<UnitOffering | null>(null);
    const [creating, setCreating] = useState(false);

    const columns: ColumnDef<UnitOffering>[] = [
        { id: 'unit', header: 'Unit', accessorFn: (r) => r.unit?.code ?? '—' },
        {
            id: 'unit_name',
            header: 'Title',
            accessorFn: (r) => r.unit?.name ?? '',
        },
        {
            id: 'semester',
            header: 'Semester',
            accessorFn: (r) =>
                `${r.semester?.name ?? ''} ${r.semester?.academic_year ?? ''}`,
        },
        {
            id: 'lecturer',
            header: 'Lecturer',
            accessorFn: (r) => r.lecturer?.name ?? '—',
        },
        {
            accessorKey: 'status',
            header: 'Status',
            cell: ({ row }) => (
                <Badge variant="outline">{row.original.status}</Badge>
            ),
        },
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
                            if (confirm('Delete this unit offering?')) {
                                router.delete(
                                    UnitOfferingController.destroy(
                                        row.original.id,
                                    ).url,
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
            <Head title="Unit Offerings" />
            <div className="space-y-6 px-4 py-6">
                <div className="flex items-end justify-between gap-4">
                    <Heading
                        title="Unit Offerings"
                        description="Unit × semester × lecturer assignments."
                    />
                    <Button onClick={() => setCreating(true)}>
                        <Plus className="size-4" /> New offering
                    </Button>
                </div>
                <DataTable
                    columns={columns}
                    data={offerings}
                    searchKey="unit_name"
                />
                <OfferingDialog
                    open={creating}
                    onClose={() => setCreating(false)}
                    offering={null}
                    units={units}
                    semesters={semesters}
                    lecturers={lecturers}
                />
                <OfferingDialog
                    open={editing !== null}
                    onClose={() => setEditing(null)}
                    offering={editing}
                    units={units}
                    semesters={semesters}
                    lecturers={lecturers}
                />
            </div>
        </>
    );
}

UnitOfferingsIndex.layout = { breadcrumbs };

function OfferingDialog({
    open,
    onClose,
    offering,
    units,
    semesters,
    lecturers,
}: {
    open: boolean;
    onClose: () => void;
    offering: UnitOffering | null;
    units: Unit[];
    semesters: Semester[];
    lecturers: AdminUser[];
}) {
    const isEdit = offering !== null;
    const action = isEdit
        ? UnitOfferingController.update.form(offering.id)
        : UnitOfferingController.store.form();

    return (
        <Dialog open={open} onOpenChange={(o) => (o ? null : onClose())}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {isEdit ? 'Edit unit offering' : 'New unit offering'}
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
                            <FormSelect
                                id="unit_id"
                                label="Unit"
                                defaultValue={
                                    offering?.unit_id?.toString() ??
                                    units[0]?.id?.toString() ??
                                    ''
                                }
                                options={units.map((u) => ({
                                    value: u.id.toString(),
                                    label: `${u.code} — ${u.name}`,
                                }))}
                                error={errors.unit_id}
                            />
                            <FormSelect
                                id="semester_id"
                                label="Semester"
                                defaultValue={
                                    offering?.semester_id?.toString() ??
                                    semesters[0]?.id?.toString() ??
                                    ''
                                }
                                options={semesters.map((s) => ({
                                    value: s.id.toString(),
                                    label: `${s.name} ${s.academic_year}`,
                                }))}
                                error={errors.semester_id}
                            />
                            <FormSelect
                                id="lecturer_id"
                                label="Lecturer"
                                defaultValue={
                                    offering?.lecturer_id?.toString() ??
                                    lecturers[0]?.id?.toString() ??
                                    ''
                                }
                                options={lecturers.map((l) => ({
                                    value: l.id.toString(),
                                    label: `${l.name} (${l.email})`,
                                }))}
                                error={errors.lecturer_id}
                            />
                            <FormSelect
                                id="status"
                                label="Status"
                                defaultValue={offering?.status ?? 'open'}
                                options={[
                                    'open',
                                    'submitted',
                                    'approved',
                                    'published',
                                ].map((s) => ({
                                    value: s,
                                    label: s,
                                }))}
                                error={errors.status}
                            />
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

function FormSelect({
    id,
    label,
    defaultValue,
    options,
    error,
}: {
    id: string;
    label: string;
    defaultValue: string;
    options: { value: string; label: string }[];
    error?: string;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>{label}</Label>
            <Select name={id} defaultValue={defaultValue}>
                <SelectTrigger id={id}>
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    {options.map((o) => (
                        <SelectItem key={o.value} value={o.value}>
                            {o.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            <InputError message={error} />
        </div>
    );
}
