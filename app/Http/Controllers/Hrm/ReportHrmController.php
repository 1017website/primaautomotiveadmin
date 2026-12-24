<?php

namespace App\Http\Controllers\Hrm;

use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\AttendanceImport;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Exports\AttendanceExport;
use App\Models\Attendance;
use App\Models\Mechanic;
use App\Models\Note;

class ReportHRMController extends Controller
{
    public function index()
    {
        return view('hrm.report.attendance.index');
    }

    public function indexMonth()
    {
        return view('hrm.report.monthly-attendance.index');
    }

    public function indexWeek()
    {
        return view('hrm.report.weekly-attendance.index');
    }

    public function attendanceView()
    {
        $success = true;
        $message = '';
        $request = array_merge($_POST, $_GET);

        $date = $request['date'] ?? null;
        $location = $request['location'] ?? 'all';

        if (empty($date)) {
            return redirect()->back()->with('error', 'Date is required.');
        }

        try {
            $formattedDate = Carbon::createFromFormat('d-m-Y', $date)->format('Y-m-d');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Invalid date format.');
        }

        $attendanceQuery = Attendance::where('date', $formattedDate);

        if ($location !== 'all') {
            $attendanceQuery->where('location', $location);
        }

        $attendanceData = $attendanceQuery->get(['employee_id', 'date', 'time', 'status', 'type', 'location'])
            ->groupBy('employee_id');

        $attendanceRecords = [];
        foreach ($attendanceData as $employeeId => $records) {
            $employee = $records->first()->employee;

            if ($employee->status == 1) {
                $checkIn = $records->firstWhere('status', 'in')->time ?? '-';
                $checkOut = $records->firstWhere('status', 'out')->time ?? '-';

                $attendanceRecords[] = [
                    'employee' => $records->first()->employee,
                    'location' => $records->first()->location,
                    'check_in' => $checkIn,
                    'check_out' => $checkOut
                ];
            }
        }

        $data = [
            'success' => $success,
            'message' => $message,
            'filter' => $request,
            'html' => view('hrm.report.attendance.view', compact('attendanceRecords'))->render()
        ];

        return json_encode($data);
    }


    public function attendanceViewMonth(Request $request)
    {
        $success = true;
        $message = '';

        $month = $request->input('month');
        $location = $request->input('location', 'all');

        if (empty($month)) {
            return response()->json([
                'success' => false,
                'message' => 'Month is required.'
            ]);
        }

        try {
            $startDate = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
            $endDate = Carbon::createFromFormat('Y-m', $month)->endOfMonth();
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid month format.'
            ]);
        }

        $attendanceQuery = Attendance::whereBetween('date', [$startDate, $endDate])
            ->where('status', 'in');

        if ($location !== 'all') {
            $attendanceQuery->where('location', $location);
        }

        $attendanceData = $attendanceQuery
            ->get(['employee_id', 'date', 'location'])
            ->groupBy('employee_id');

        $mechanicIds = $attendanceData->keys();
        $mechanics = Mechanic::whereIn('id', $mechanicIds)->where('status', 1)->get();

        $attendanceRecords = [];
        $daysInMonth = Carbon::parse($startDate)->daysInMonth;

        foreach ($mechanics as $mechanic) {
            $attendance = [];
            $records = $attendanceData->get($mechanic->id, collect());

            for ($day = 1; $day <= $daysInMonth; $day++) {
                $dayDate = Carbon::createFromFormat('Y-m-d', $month . '-' . str_pad($day, 2, '0', STR_PAD_LEFT))->format('Y-m-d');
                $attendance[$day] = $records->contains('date', $dayDate) ? '✓' : '-';
            }

            $attendanceRecords[] = [
                'employee' => $mechanic,
                'attendance' => $attendance,
                'location' => $records->first()->location ?? '-'
            ];
        }

        $data = [
            'success' => $success,
            'message' => $message,
            'filter' => $request->all(),
            'html' => view('hrm.report.monthly-attendance.view', compact('attendanceRecords', 'daysInMonth', 'month', 'mechanics'))->render()
        ];

        return json_encode($data);
    }


    private function workTargets(Mechanic $mechanic): ?array
    {
        if ($mechanic->weekday_target === null || $mechanic->saturday_target === null) {
            return null;
        }

        return [
            'weekday' => $this->durationMinutes($mechanic->weekday_target),
            'saturday' => $this->durationMinutes($mechanic->saturday_target),
        ];
    }

    private function durationMinutes(string $duration): int
    {
        [$hours, $minutes] = explode(':', $duration);
        return (int) $hours * 60 + (int) $minutes;
    }

    private function formatMinutes(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    public function attendanceViewWeek(Request $request)
    {
        $success = true;
        $message = '';

        $week = $request->input('week');
        $location = $request->input('location', 'all');
        $belowTarget = $request->boolean('below_target');

        if (empty($week)) {
            return response()->json([
                'success' => false,
                'message' => 'Week is required.'
            ]);
        }

        try {
            $today = Carbon::today();
            $startDate = Carbon::parse($week)->startOfWeek(Carbon::MONDAY);
            $endDate = $startDate->copy()->addDays(6)->endOfDay();
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid week format.'
            ]);
        }

        $attendanceQuery = Attendance::whereBetween('date', [$startDate, $endDate]);

        if ($location !== 'all') {
            $attendanceQuery->where('location', $location);
        }

        $attendanceData = $attendanceQuery
            ->get(['employee_id', 'date', 'time', 'status', 'type', 'location'])
            ->groupBy(['employee_id', 'date']);

        $mechanicIds = $attendanceData->keys();
        $mechanics = Mechanic::whereIn('id', $mechanicIds)->where('status', 1)->get();

        $holidays = Note::where('color', 'red')
            ->whereBetween('date', [$startDate, $endDate])
            ->orderBy('title')
            ->get(['date', 'title'])
            ->groupBy(fn ($note) => $note->date->toDateString())
            ->map(fn ($events) => $events->pluck('title')->unique());

        $todayDate = $today->toDateString();
        $datesInWeek = [];
        for ($day = 0; $day < 7; $day++) {
            $datesInWeek[] = $startDate->copy()->addDays($day)->format('Y-m-d');
        }

        $attendanceRecords = [];

        foreach ($mechanics as $mechanic) {
            $attendance = [];

            $weeklyMinutes = 0;
            $totalAttendance = 0;
            $targets = $this->workTargets($mechanic);
            $weeklyTarget = $targets && $startDate->lte($today) ? 0 : null;

            foreach ($datesInWeek as $day => $date) {
                $records = $attendanceData->get($mechanic->id, collect())->get($date, collect());

                $checkIn = $records->where('status', 'in')->min('time');
                $checkOut = $records->where('status', 'out')->max('time');

                $formattedCheckIn = $checkIn ? Carbon::parse($checkIn)->format('H:i') : '-';
                $formattedCheckOut = $checkOut ? Carbon::parse($checkOut)->format('H:i') : '-';

                $target = null;
                if ($targets && $day !== 6 && !$holidays->has($date)) {
                    $target = $targets[$day === 5 ? 'saturday' : 'weekday'];
                }
                $complete = $checkIn && $checkOut && $checkOut >= $checkIn;
                if ($target === 0) {
                    $target = null;
                }
                if ($target !== null && ($date < $todayDate || ($date === $todayDate && $complete))) {
                    $weeklyTarget += $target;
                }
                $workHours = '-';
                $comparison = null;
                if ($complete) {
                    $minutes = (int) Carbon::parse($checkIn)->diffInMinutes(Carbon::parse($checkOut), false);
                    $weeklyMinutes += $minutes;
                    $totalAttendance++;
                    $workHours = $this->formatMinutes($minutes);
                    $comparison = $target === null ? null : ($minutes <=> $target);
                }

                $attendance[$date] = [
                    'checkIn' => $formattedCheckIn,
                    'checkOut' => $formattedCheckOut,
                    'workHours' => $workHours,
                    'comparison' => $comparison,
                    'target' => $target === null ? null : $this->formatMinutes($target),
                ];
            }

            $difference = $weeklyTarget === null ? null : $weeklyMinutes - $weeklyTarget;
            if ($belowTarget && ($difference === null || $difference >= 0)) {
                continue;
            }

            $attendanceRecords[] = [
                'employee' => $mechanic,
                'weeklyTarget' => $weeklyTarget === null ? null : $this->formatMinutes($weeklyTarget),
                'difference' => $difference,
                'differenceHours' => $difference === null ? '-' : ($difference < 0 ? '-' : ($difference > 0 ? '+' : '')) . $this->formatMinutes(abs($difference)),
                'totalAttendance' => $totalAttendance,
                'weeklyHours' => $this->formatMinutes($weeklyMinutes),
                'attendance' => $attendance,
                'location' => $records->first()->location ?? '-'
            ];
        }

        usort($attendanceRecords, static function ($a, $b) {
            return ($a['difference'] ?? PHP_INT_MAX) <=> ($b['difference'] ?? PHP_INT_MAX);
        });

        $data = [
            'success' => $success,
            'message' => $message,
            'filter' => $request->all(),
            'html' => view('hrm.report.weekly-attendance.view', compact('attendanceRecords', 'datesInWeek', 'week', 'startDate', 'endDate', 'holidays', 'belowTarget'))->render()
        ];

        return response()->json($data);
    }
}
