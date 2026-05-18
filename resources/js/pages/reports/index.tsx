import { Head, router } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { GpaTrendChart } from '@/components/charts/gpa-trend-chart';
import type { GpaTrendRow } from '@/components/charts/gpa-trend-chart';
import { GradeDistributionChart } from '@/components/charts/grade-distribution-chart';
import { PassRateChart } from '@/components/charts/pass-rate-chart';
import type { PassRateRow } from '@/components/charts/pass-rate-chart';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Reports', href: '/reports' }];

type SemesterRef = { id: number; name: string; academic_year: string };
type ProgrammeRef = { id: number; code: string; name: string };
type Filters = { semester: number | null; programme: number | null };
type Kpis = {
    total_students: number;
    total_results: number;
    pass_rate: number;
    top_unit: { unit_code: string; pass_rate: number } | null;
    bottom_unit: { unit_code: string; pass_rate: number } | null;
};

type Props = {
    filters: Filters;
    semesters: SemesterRef[];
    programmes: ProgrammeRef[];
    kpis: Kpis;
    pass_rate: PassRateRow[];
    grade_distribution: Record<string, number>;
    gpa_trend: GpaTrendRow[];
};

export default function ReportsIndex({
    filters,
    semesters,
    programmes,
    kpis,
    pass_rate,
    grade_distribution,
    gpa_trend,
}: Props) {
    function applyFilter(key: 'semester' | 'programme', value: string) {
        const next = {
            ...filters,
            [key]: value === 'all' ? null : Number(value),
        };
        const params: Record<string, number> = {};

        if (next.semester) {
            params.semester = next.semester;
        }

        if (next.programme) {
            params.programme = next.programme;
        }

        router.get('/reports', params, {
            preserveScroll: true,
            preserveState: false,
        });
    }

    const exportHref = (() => {
        const params = new URLSearchParams();

        if (filters.semester) {
            params.set('semester', String(filters.semester));
        }

        if (filters.programme) {
            params.set('programme', String(filters.programme));
        }

        const qs = params.toString();

        return `/reports/export${qs ? `?${qs}` : ''}`;
    })();

    return (
        <>
            <Head title="Reports" />
            <div className="space-y-6 px-4 py-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Reports & Analytics"
                        description="Pass rates, grade distribution and programme GPA trend across published results."
                    />
                    <Button asChild>
                        <a href={exportHref}>
                            <Download className="mr-2 h-4 w-4" /> Download Excel
                        </a>
                    </Button>
                </div>

                <div className="flex flex-wrap gap-3">
                    <FilterSelect
                        label="Semester"
                        value={filters.semester}
                        onChange={(v) => applyFilter('semester', v)}
                        options={[
                            { value: 'all', label: 'All semesters' },
                            ...semesters.map((s) => ({
                                value: String(s.id),
                                label: `${s.name} (${s.academic_year})`,
                            })),
                        ]}
                    />
                    <FilterSelect
                        label="Programme"
                        value={filters.programme}
                        onChange={(v) => applyFilter('programme', v)}
                        options={[
                            { value: 'all', label: 'All programmes' },
                            ...programmes.map((p) => ({
                                value: String(p.id),
                                label: `${p.code} — ${p.name}`,
                            })),
                        ]}
                    />
                </div>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <KpiTile
                        label="Students"
                        value={kpis.total_students.toString()}
                    />
                    <KpiTile
                        label="Result rows"
                        value={kpis.total_results.toString()}
                    />
                    <KpiTile
                        label="Overall pass rate"
                        value={`${kpis.pass_rate}%`}
                    />
                    <KpiTile
                        label="Top / bottom unit"
                        value={
                            kpis.top_unit && kpis.bottom_unit
                                ? `${kpis.top_unit.unit_code} • ${kpis.bottom_unit.unit_code}`
                                : '—'
                        }
                    />
                </div>

                <div className="grid gap-4 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Pass rate per unit</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <PassRateChart data={pass_rate} />
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle>Grade distribution</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <GradeDistributionChart data={grade_distribution} />
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Programme GPA trend</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <GpaTrendChart data={gpa_trend} />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

ReportsIndex.layout = { breadcrumbs };

function KpiTile({ label, value }: { label: string; value: string }) {
    return (
        <Card>
            <CardContent className="px-4 py-5">
                <div className="text-xs tracking-wide text-muted-foreground uppercase">
                    {label}
                </div>
                <div className="mt-2 text-2xl font-semibold">{value}</div>
            </CardContent>
        </Card>
    );
}

function FilterSelect({
    label,
    value,
    onChange,
    options,
}: {
    label: string;
    value: number | null;
    onChange: (v: string) => void;
    options: { value: string; label: string }[];
}) {
    return (
        <div className="flex flex-col gap-1">
            <span className="text-xs tracking-wide text-muted-foreground uppercase">
                {label}
            </span>
            <Select
                value={value ? String(value) : 'all'}
                onValueChange={onChange}
            >
                <SelectTrigger className="w-[220px]">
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
        </div>
    );
}
