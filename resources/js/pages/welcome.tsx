import { Head, Link, usePage } from '@inertiajs/react';
import { BookText, GraduationCap, Shield } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { dashboard, login } from '@/routes';

const tiles = [
    {
        icon: GraduationCap,
        title: 'Students',
        body: 'View and download your semester results, raise complaints for missing marks, and track your academic progress.',
    },
    {
        icon: BookText,
        title: 'Lecturers',
        body: 'Upload marks via spreadsheet or inline entry, submit for approval, and respond to student complaints.',
    },
    {
        icon: Shield,
        title: 'Administration',
        body: 'Manage programmes, units, semesters, users and cohorts. Approve results and oversee the academic record.',
    },
];

export default function Welcome() {
    const { auth } = usePage<{ auth: { user: unknown | null } }>().props;
    const isAuthed = auth.user !== null;

    return (
        <>
            <Head title="SCIT RMS" />
            <div className="flex min-h-svh flex-col bg-background text-foreground">
                <header className="flex items-center justify-end px-6 py-4">
                    {isAuthed ? (
                        <Button asChild variant="outline">
                            <Link href={dashboard()}>Dashboard</Link>
                        </Button>
                    ) : (
                        <Button asChild>
                            <Link href={login()}>Sign in</Link>
                        </Button>
                    )}
                </header>

                <main className="mx-auto flex w-full max-w-5xl flex-1 flex-col items-center justify-center px-6 py-12 text-center">
                    <p className="mb-3 text-xs font-semibold tracking-[0.2em] text-muted-foreground uppercase">
                        Technical University of Kenya
                    </p>
                    <h1 className="mb-3 text-3xl font-semibold tracking-tight sm:text-4xl">
                        SCIT Results Management System
                    </h1>
                    <p className="mb-8 max-w-2xl text-muted-foreground">
                        A unified portal for the School of Computing &amp;
                        Information Technology &mdash; results, complaints,
                        approvals, and analytics in one place.
                    </p>
                    {!isAuthed && (
                        <Button asChild size="lg">
                            <Link href={login()}>Sign in to your account</Link>
                        </Button>
                    )}

                    <div className="mt-16 grid w-full gap-4 sm:grid-cols-3">
                        {tiles.map(({ icon: Icon, title, body }) => (
                            <Card key={title} className="text-left">
                                <CardHeader>
                                    <Icon className="mb-2 size-5 text-muted-foreground" />
                                    <CardTitle className="text-base">
                                        {title}
                                    </CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <CardDescription>{body}</CardDescription>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                </main>

                <footer className="border-t px-6 py-4 text-center text-xs text-muted-foreground">
                    SCIT RMS &middot; Technical University of Kenya
                </footer>
            </div>
        </>
    );
}
