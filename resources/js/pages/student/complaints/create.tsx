import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'My Complaints', href: '/my/complaints' },
    { title: 'Raise', href: '/my/complaints/create' },
];

type Enrollment = {
    id: number;
    unit_code: string;
    unit_name: string;
    semester: string;
};

export default function StudentComplaintsCreate({
    eligible_enrollments,
}: {
    eligible_enrollments: Enrollment[];
}) {
    const { data, setData, post, processing, errors } = useForm({
        enrollment_id: '',
        subject: '',
        description: '',
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/my/complaints');
    }

    return (
        <>
            <Head title="Raise Complaint" />
            <div className="max-w-2xl space-y-6 px-4 py-6">
                <Heading
                    title="Raise a Complaint"
                    description="Available for published unit results only. Your lecturer will receive this in their queue."
                />

                {eligible_enrollments.length === 0 ? (
                    <div className="rounded-md border border-dashed p-6 text-center text-sm text-muted-foreground">
                        You have no eligible units to complain about right now.
                        Either no results have been published, or you already
                        have an open complaint on each one.
                        <div className="mt-3">
                            <Button variant="outline" asChild>
                                <Link href="/my/complaints">
                                    <ArrowLeft className="mr-2 h-4 w-4" /> Back
                                </Link>
                            </Button>
                        </div>
                    </div>
                ) : (
                    <form onSubmit={submit} className="space-y-5">
                        <div className="space-y-2">
                            <Label htmlFor="enrollment_id">Unit</Label>
                            <Select
                                value={data.enrollment_id}
                                onValueChange={(v) =>
                                    setData('enrollment_id', v)
                                }
                            >
                                <SelectTrigger id="enrollment_id">
                                    <SelectValue placeholder="Pick the unit you're complaining about" />
                                </SelectTrigger>
                                <SelectContent>
                                    {eligible_enrollments.map((e) => (
                                        <SelectItem
                                            key={e.id}
                                            value={String(e.id)}
                                        >
                                            {e.unit_code} — {e.unit_name} (
                                            {e.semester})
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={errors.enrollment_id} />
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="subject">Subject</Label>
                            <Input
                                id="subject"
                                value={data.subject}
                                onChange={(e) =>
                                    setData('subject', e.target.value)
                                }
                                maxLength={150}
                                placeholder="Short description of the issue"
                            />
                            <InputError message={errors.subject} />
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="description">Description</Label>
                            <Textarea
                                id="description"
                                value={data.description}
                                onChange={(e) =>
                                    setData('description', e.target.value)
                                }
                                rows={6}
                                maxLength={2000}
                                placeholder="Describe what you believe is wrong with the result. Be specific so the lecturer can review accurately."
                            />
                            <InputError message={errors.description} />
                        </div>

                        <div className="flex items-center gap-3">
                            <Button type="submit" disabled={processing}>
                                Submit complaint
                            </Button>
                            <Button variant="outline" asChild>
                                <Link href="/my/complaints">Cancel</Link>
                            </Button>
                        </div>
                    </form>
                )}
            </div>
        </>
    );
}

StudentComplaintsCreate.layout = { breadcrumbs };
