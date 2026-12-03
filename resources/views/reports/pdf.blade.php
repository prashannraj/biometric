<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Attendance Report - {{ $label }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Noto Sans', 'Segoe UI', sans-serif; font-size: 11px; color: #1e293b; margin: 0; padding: 0; }
        .page { padding: 20px; width: 100%; }
        .header { border-bottom: 2px solid #1e293b; padding-bottom: 12px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
        .office-info h1 { font-size: 18px; margin: 0; color: #0f172a; }
        .office-info p { margin: 4px 0; color: #64748b; font-size: 10px; }
        .report-title { font-size: 14px; font-weight: bold; color: #0f172a; }
        .report-period { font-size: 10px; color: #64748b; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th { background: #f1f5f9; color: #475569; font-size: 9px; text-transform: uppercase; letter-spacing: 0.5px; padding: 6px 8px; border: 1px solid #cbd5e1; text-align: left; }
        th.text-center, td.text-center { text-align: center; }
        th.text-right, td.text-right { text-align: right; }
        td { font-size: 9px; padding: 5px 8px; border: 1px solid #cbd5e1; color: #334155; }
        tr:nth-child(even) td { background: #f8fafc; }

    <tbody>
        @forelse ($rows as $row)
            @php($emp = $row['employee'])
        <tr>
            <td class="px-3 py-2 text-xs font-mono">{{ $emp->sanket_number ?? '—' }}</td>
            <td class="px-3 py-2 text-xs font-mono font-medium">{{ $emp->emp_pin }}</td>
            <td class="px-3 py-2 text-xs font-medium">{{ $emp->full_name_en ?? $emp->full_name_ne ?? $emp->full_name ?? '—' }}</td>
            <td class="px-3 py-2 text-xs text-slate-600">{{ $emp->designation?->title ?? '—' }}</td>
            <td class="px-3 py-2 text-xs text-slate-600">{{ $emp->department?->name ?? '—' }}</td>
            <td class="px-3 py-2 text-xs text-center font-semibold text-emerald-700">{{ $row['present_days'] }}</td>
            <td class="px-3 py-2 text-xs text-center font-semibold text-amber-600">{{ $row['late_days'] }}</td>
            <td class="px-3 py-2 text-xs text-center font-semibold text-rose-600">{{ $row['absent_days'] }}</td>
            <td class="px-3 py-2 text-xs text-center font-semibold text-sky-600">{{ $row['leave_days'] }}</td>
            <td class="px-3 py-2 text-xs text-right font-medium text-slate-700">{{ $row['total_late_minutes'] }}</td>
            <td class="px-3 py-2 text-xs text-right font-medium text-slate-700">{{ $row['total_overtime_minutes'] }}</td>
            <td class="px-3 py-2 text-xs font-mono font-semibold">{{ $row['total_worked_hours'] }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="12" class="px-3 py-2 text-center text-slate-500">No attendance records found for the selected period.</td>
        </tr>
        @endforelse
    </tbody>
</table>