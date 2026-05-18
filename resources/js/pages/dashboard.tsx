import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    BarChart3,
    Bell,
    BookOpen,
    ClipboardCheck,
    GraduationCap,
    MessageSquare,
    Shield,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import Heading from '@/components/heading';
import { Card, CardContent } from '@/components/ui/card';
import { dashboard } from '@/routes';
import type { BreadcrumbItem, SharedData } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: dashboard() },
];

type Quicklink = {
    title: string;
    href: string;
    icon: LucideIcon;
    description: string;
};

export default function Dashboard() {
    const { auth } = usePage<SharedData>().props;
    const roles = auth.user?.roles ?? [];

    return (
        <>
            <Head title="Dashboard" />
            <div className="space-y-6 px-4 py-6">
                <Heading
                    title={`Welcome${auth.user?.name ? `, ${auth.user.name}` : ''}`}
                    description="SCIT Results Management System — quick links for your role are below."
                />

                {roles.includes('admin') && (
                    <RoleSection
                        label="Administration"
                        narrative="Manage the academic data — programmes, units, semesters, users, offerings, enrollments. Watch outbound notifications and review the analytics dashboard."
                        links={[
                            {
                                title: 'Programmes',
                                href: '/admin/programmes',
                                icon: GraduationCap,
                                description:
                                    'DIT, BSCC and other academic programmes.',
                            },
                            {
                                title: 'Users',
                                href: '/admin/users',
                                icon: Shield,
                                description:
                                    'Create/disable lecturers, directors, students.',
                            },
                            {
                                title: 'Notifications',
                                href: '/admin/notifications',
                                icon: Bell,
                                description:
                                    'Audit every email + SMS dispatched.',
                            },
                            {
                                title: 'Reports',
                                href: '/reports',
                                icon: BarChart3,
                                description:
                                    'Pass-rate, grade distribution, GPA trend, Excel export.',
                            },
                        ]}
                    />
                )}

                {roles.includes('director') && (
                    <RoleSection
                        label="Director"
                        narrative="Review submitted offerings, approve and publish results, audit complaints, watch programme-level analytics."
                        links={[
                            {
                                title: 'Approvals queue',
                                href: '/approvals',
                                icon: ClipboardCheck,
                                description:
                                    'Submitted offerings awaiting your approval.',
                            },
                            {
                                title: 'Complaints audit',
                                href: '/approvals/complaints',
                                icon: MessageSquare,
                                description:
                                    'Read-only view of every complaint.',
                            },
                            {
                                title: 'Reports',
                                href: '/reports',
                                icon: BarChart3,
                                description:
                                    'Pass-rate, grade distribution, GPA trend.',
                            },
                        ]}
                    />
                )}

                {roles.includes('lecturer') && (
                    <RoleSection
                        label="Teaching"
                        narrative="Enter marks for your assigned offerings, optionally import from CSV/XLSX, submit for director approval, then respond to any student complaints."
                        links={[
                            {
                                title: 'My Teaching',
                                href: '/teaching',
                                icon: BookOpen,
                                description: 'Your assigned unit offerings.',
                            },
                            {
                                title: 'Complaints queue',
                                href: '/teaching/complaints',
                                icon: MessageSquare,
                                description:
                                    'Student concerns awaiting your response.',
                            },
                        ]}
                    />
                )}

                {roles.includes('student') && (
                    <RoleSection
                        label="Studies"
                        narrative="View your published results, download a branded PDF transcript per semester, and raise complaints if anything looks off."
                        links={[
                            {
                                title: 'My Results',
                                href: '/my/results',
                                icon: GraduationCap,
                                description:
                                    'Per-semester results + cumulative GPA + PDF download.',
                            },
                            {
                                title: 'My Complaints',
                                href: '/my/complaints',
                                icon: MessageSquare,
                                description: 'Open complaints + history.',
                            },
                        ]}
                    />
                )}

                {roles.length === 0 && (
                    <Card>
                        <CardContent className="px-6 py-8 text-sm text-muted-foreground">
                            Your account has no roles assigned yet. Ask an
                            administrator to assign you the appropriate role.
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}

Dashboard.layout = { breadcrumbs };

function RoleSection({
    label,
    narrative,
    links,
}: {
    label: string;
    narrative: string;
    links: Quicklink[];
}) {
    return (
        <section className="space-y-3">
            <div>
                <h2 className="text-sm tracking-wide text-muted-foreground uppercase">
                    {label}
                </h2>
                <p className="mt-1 max-w-3xl text-sm">{narrative}</p>
            </div>
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                {links.map((l) => (
                    <Link
                        key={l.href}
                        href={l.href}
                        className="group block rounded-lg border bg-card p-4 transition hover:border-foreground/30 hover:shadow-sm"
                    >
                        <div className="flex items-center justify-between">
                            <l.icon className="h-5 w-5 text-muted-foreground" />
                            <ArrowRight className="h-4 w-4 -translate-x-1 text-muted-foreground opacity-0 transition group-hover:translate-x-0 group-hover:opacity-100" />
                        </div>
                        <div className="mt-3 font-semibold">{l.title}</div>
                        <div className="mt-1 text-xs text-muted-foreground">
                            {l.description}
                        </div>
                    </Link>
                ))}
            </div>
        </section>
    );
}
