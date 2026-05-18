import {
    CartesianGrid,
    Legend,
    Line,
    LineChart,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';

export type GpaTrendRow = {
    semester: string;
    academic_year: string;
    programme_code: string;
    programme_name: string;
    gpa: number;
};

const PROGRAMME_COLORS: Record<string, string> = {
    DIT: '#2563eb',
    BSCC: '#7c3aed',
};

export function GpaTrendChart({ data }: { data: GpaTrendRow[] }) {
    if (data.length === 0) {
        return (
            <div className="flex h-64 items-center justify-center text-sm text-muted-foreground">
                Need at least one published semester to plot a trend.
            </div>
        );
    }

    // Pivot to one row per semester with one key per programme.
    const semesterMap = new Map<string, Record<string, number | string>>();

    for (const row of data) {
        const key = `${row.semester} (${row.academic_year})`;
        const existing = semesterMap.get(key) ?? { label: key };
        existing[row.programme_code] = row.gpa;
        semesterMap.set(key, existing);
    }

    const pivoted = Array.from(semesterMap.values());
    const programmes = Array.from(new Set(data.map((d) => d.programme_code)));

    return (
        <ResponsiveContainer width="100%" height={300}>
            <LineChart
                data={pivoted}
                margin={{ top: 8, right: 16, left: 0, bottom: 0 }}
            >
                <CartesianGrid strokeDasharray="3 3" className="stroke-muted" />
                <XAxis dataKey="label" />
                <YAxis domain={[0, 4]} tickCount={5} />
                <Tooltip contentStyle={{ borderRadius: 6, fontSize: 12 }} />
                <Legend />
                {programmes.map((code) => (
                    <Line
                        key={code}
                        type="monotone"
                        dataKey={code}
                        stroke={PROGRAMME_COLORS[code] ?? '#64748b'}
                        strokeWidth={2}
                        dot={{ r: 4 }}
                    />
                ))}
            </LineChart>
        </ResponsiveContainer>
    );
}
