import { Form, Head, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import SemesterController from '@/actions/App/Http/Controllers/Admin/SemesterController';
import { DataTable } from '@/components/data-table';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { BreadcrumbItem } from '@/types';
import type { Semester } from '@/types/domain';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: '/admin' },
    { title: 'Semesters', href: '/admin/semesters' },
];

export default function SemestersIndex({
    semesters,
}: {
    semesters: Semester[];
}) {
    const [editing, setEditing] = useState<Semester | null>(null);
    const [creating, setCreating] = useState(false);

    const columns: ColumnDef<Semester>[] = [
        { accessorKey: 'name', header: 'Name' },
        { accessorKey: 'academic_year', header: 'Academic Year' },
        { accessorKey: 'start_date', header: 'Starts' },
        { accessorKey: 'end_date', header: 'Ends' },
        {
            accessorKey: 'is_active',
            header: 'Active',
            cell: ({ row }) =>
                row.original.is_active ? (
                    <Badge>Active</Badge>
                ) : (
                    <span className="text-muted-foreground">—</span>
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
                            if (
                                confirm(
                                    `Delete semester "${row.original.name}"?`,
                                )
                            ) {
                                router.delete(
                                    SemesterController.destroy(row.original.id)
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
            <Head title="Semesters" />
            <div className="space-y-6 px-4 py-6">
                <div className="flex items-end justify-between gap-4">
                    <Heading
                        title="Semesters"
                        description="Academic year semesters."
                    />
                    <Button onClick={() => setCreating(true)}>
                        <Plus className="size-4" /> New semester
                    </Button>
                </div>
                <DataTable
                    columns={columns}
                    data={semesters}
                    searchKey="name"
                />
                <SemesterDialog
                    open={creating}
                    onClose={() => setCreating(false)}
                    semester={null}
                />
                <SemesterDialog
                    open={editing !== null}
                    onClose={() => setEditing(null)}
                    semester={editing}
                />
            </div>
        </>
    );
}

SemestersIndex.layout = { breadcrumbs };

function SemesterDialog({
    open,
    onClose,
    semester,
}: {
    open: boolean;
    onClose: () => void;
    semester: Semester | null;
}) {
    const isEdit = semester !== null;
    const action = isEdit
        ? SemesterController.update.form(semester.id)
        : SemesterController.store.form();

    return (
        <Dialog open={open} onOpenChange={(o) => (o ? null : onClose())}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {isEdit ? 'Edit semester' : 'New semester'}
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
                                <Label htmlFor="name">Name</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    required
                                    defaultValue={semester?.name ?? ''}
                                    placeholder="Y1S1"
                                />
                                <InputError message={errors.name} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="academic_year">
                                    Academic Year
                                </Label>
                                <Input
                                    id="academic_year"
                                    name="academic_year"
                                    required
                                    defaultValue={semester?.academic_year ?? ''}
                                    placeholder="2024/2025"
                                />
                                <InputError message={errors.academic_year} />
                            </div>
                            <div className="grid grid-cols-2 gap-3">
                                <div className="grid gap-2">
                                    <Label htmlFor="start_date">Starts</Label>
                                    <Input
                                        id="start_date"
                                        name="start_date"
                                        type="date"
                                        required
                                        defaultValue={
                                            semester?.start_date?.slice(
                                                0,
                                                10,
                                            ) ?? ''
                                        }
                                    />
                                    <InputError message={errors.start_date} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="end_date">Ends</Label>
                                    <Input
                                        id="end_date"
                                        name="end_date"
                                        type="date"
                                        required
                                        defaultValue={
                                            semester?.end_date?.slice(0, 10) ??
                                            ''
                                        }
                                    />
                                    <InputError message={errors.end_date} />
                                </div>
                            </div>
                            <div className="flex items-center gap-2">
                                <Checkbox
                                    id="is_active"
                                    name="is_active"
                                    defaultChecked={
                                        semester?.is_active ?? false
                                    }
                                />
                                <Label htmlFor="is_active">Active</Label>
                            </div>
                            <InputError message={errors.is_active} />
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
